<?php

namespace App\Services;

use App\Models\Question;
use Illuminate\Support\Facades\Log;

class GoogleTtsService
{
    private array $credentials;

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const TTS_URL   = 'https://texttospeech.googleapis.com/v1/text:synthesize';

    private const VOICE_DEFAULTS = [
        'nl' => ['lang' => 'nl-NL', 'voice' => 'nl-NL-Standard-B'],
        'en' => ['lang' => 'en-US', 'voice' => 'en-US-Standard-A'],
    ];

    /** Types whose text-only answers should be appended to the spoken text. */
    private const APPEND_ANSWER_TYPES = ['MULTIPLE_OPTION', 'MULTIPLE_SELECT'];

    public function __construct(string $keyFilePath)
    {
        if (! file_exists($keyFilePath)) {
            throw new \RuntimeException("Service account key not found at: {$keyFilePath}");
        }

        $credentials = json_decode(file_get_contents($keyFilePath), true);

        if (! isset($credentials['private_key'], $credentials['client_email'])) {
            throw new \RuntimeException('Invalid service account JSON.');
        }

        $this->credentials = $credentials;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Public API
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Synthesize a question to MP3 bytes.
     * Answers are appended for text-only MULTIPLE_OPTION / MULTIPLE_SELECT questions.
     *
     * @param  Question  $question  Must have `answers` relation loaded.
     * @param  string    $locale    e.g. "nl" or "en"
     * @param  string|null $voice   Override voice name; falls back to locale default.
     * @return string               Raw MP3 bytes.
     *
     * @throws \RuntimeException on auth, API failure, or missing translation for locale.
     */
    public function synthesizeQuestion(Question $question, string $locale, ?string $voice = null): string
    {
        $config = self::VOICE_DEFAULTS[$locale] ?? self::VOICE_DEFAULTS['en'];
        $lang   = $config['lang'];
        $voice  = $voice ?? $config['voice'];
        $text   = $this->buildSpeakText($question, $locale);

        if ($text === null) {
            throw new \RuntimeException(
                "No text available for question [{$question->id}] in locale [{$locale}]. Skipping TTS generation."
            );
        }

        return $this->synthesize($text, $lang, $voice);
    }

    /**
     * Build the text string that will be spoken for a question.
     *
     * Returns null when the question text does not exist in the requested locale,
     * to prevent generating TTS with wrong-language content.
     *
     * For MULTIPLE_OPTION / MULTIPLE_SELECT questions where every answer
     * has no image (text-only), the answer texts are appended so the student
     * can hear the full question + options.
     *
     * @param  Question  $question  Must have `answers` relation loaded.
     * @param  string    $locale
     * @return string|null           Null when the locale's text does not exist.
     */
    public function buildSpeakText(Question $question, string $locale): ?string
    {
        // Only use text that actually exists in the requested locale — never fall back.
        $text = $question->getTranslation('question_text', $locale);

        if ($text === null) {
            return null;
        }

        if (! in_array($question->type, self::APPEND_ANSWER_TYPES, true)) {
            return $text;
        }

        // Eager-load answers if not already loaded.
        if (! $question->relationLoaded('answers')) {
            $question->load('answers');
        }

        $answers = $question->answers;

        if ($answers->isEmpty()) {
            return $text;
        }

        // Only append when ALL answers are text-only (no image in JSON payload).
        foreach ($answers as $answer) {
            $raw     = $answer->getRawOriginal('answer_text');
            $decoded = json_decode($raw, true);
            $hasImage = is_array($decoded)
                ? ! empty($decoded['image_url'])
                : false;

            if ($hasImage) {
                return $text; // At least one answer has an image — skip appending.
            }
        }

        // Append each answer text — only use translations that exist in the requested locale.
        $answerTexts = $answers
            ->sortBy('sequence')
            ->map(function ($answer) use ($locale) {
                $translated = $answer->getTranslation('answer_text', $locale);
                if ($translated === null) {
                    return null; // Skip this answer if no text for this locale.
                }

                $decoded = json_decode($translated, true);

                return is_array($decoded) && isset($decoded['text'])
                    ? $decoded['text']
                    : (is_string($translated) ? $translated : null);
            })
            ->filter()
            ->values();

        if ($answerTexts->isNotEmpty()) {
            $text .= '. ' . $answerTexts->implode('. ');
        }

        return $text;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Internal helpers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Call the TTS API and return raw MP3 bytes.
     */
    private function synthesize(string $text, string $lang, string $voice): string
    {
        $token = $this->getAccessToken();

        $body = json_encode([
            'input'       => ['text' => $text],
            'voice'       => ['languageCode' => $lang, 'name' => $voice],
            'audioConfig' => ['audioEncoding' => 'MP3'],
        ]);

        $headers = [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json',
        ];

        $response = $this->httpPost(self::TTS_URL, $body, $headers);

        $data = json_decode($response, true);

        if (! isset($data['audioContent'])) {
            throw new \RuntimeException('TTS response missing audioContent: ' . $response);
        }

        return base64_decode($data['audioContent']);
    }

    /**
     * Build a signed JWT and exchange it for a Google OAuth2 access token.
     */
    private function getAccessToken(): string
    {
        $now    = time();
        $scope  = 'https://www.googleapis.com/auth/cloud-platform';

        $header  = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $payload = $this->base64UrlEncode(json_encode([
            'iss'   => $this->credentials['client_email'],
            'scope' => $scope,
            'aud'   => self::TOKEN_URL,
            'iat'   => $now,
            'exp'   => $now + 3600,
        ]));

        $signingInput = "{$header}.{$payload}";
        $privateKey   = openssl_pkey_get_private($this->credentials['private_key']);

        if (! $privateKey) {
            throw new \RuntimeException('Could not load private key: ' . openssl_error_string());
        }

        openssl_sign($signingInput, $signature, $privateKey, 'SHA256');

        $jwt = $signingInput . '.' . $this->base64UrlEncode($signature);

        $response = $this->httpPost(self::TOKEN_URL, http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion'  => $jwt,
        ]), ['Content-Type: application/x-www-form-urlencoded']);

        $data = json_decode($response, true);

        if (! isset($data['access_token'])) {
            throw new \RuntimeException('Token response: ' . $response);
        }

        return $data['access_token'];
    }

    /**
     * Simple cURL POST. Throws on network or HTTP error.
     */
    private function httpPost(string $url, string $body, array $headers = []): string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new \RuntimeException("cURL error: {$error}");
        }

        if ($httpCode >= 400) {
            throw new \RuntimeException("HTTP {$httpCode}: {$response}");
        }

        return $response;
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
