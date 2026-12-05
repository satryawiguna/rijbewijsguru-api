<?php

namespace App\Console\Commands;

use App\Models\Question;
use App\Services\GoogleTtsService;
use Illuminate\Console\Command;

class TestGoogleTts extends Command
{
    protected $signature = 'tts:test
                            {--locale=nl : Locale to test (nl or en)}
                            {--voice=    : Override voice name}
                            {--out=tts-test.mp3 : Output filename inside storage/app/}';

    protected $description = 'Fetch a random question from the DB and synthesize it via Google Cloud TTS, saving an MP3 file';

    private string $keyFile = 'rijbewijsguru-9991fb899fff.json';

    public function handle(): int
    {
        $locale  = $this->option('locale');
        $voice   = $this->option('voice') ?: null;
        $outFile = $this->option('out');

        // ── 1. Instantiate service ────────────────────────────────────────────
        try {
            $tts = new GoogleTtsService(storage_path('app/' . $this->keyFile));
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        // ── 2. Fetch a random question ────────────────────────────────────────
        $question = Question::with('answers')->inRandomOrder()->first();

        if (! $question) {
            $this->error('No questions found in the database.');
            return self::FAILURE;
        }

        $this->info("Question ID   : {$question->id}");
        $this->info("Type          : {$question->type}");

        // ── 3. Build speak text and synthesize ────────────────────────────────
        try {
            $speakText = $tts->buildSpeakText($question, $locale);
            $this->line("Speak text    : {$speakText}");

            $this->info('Synthesizing…');
            $audioBytes = $tts->synthesizeQuestion($question, $locale, $voice);
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        // ── 4. Save MP3 ───────────────────────────────────────────────────────
        $outputPath = storage_path('app/' . $outFile);
        file_put_contents($outputPath, $audioBytes);

        $size = number_format(strlen($audioBytes) / 1024, 1);
        $this->info("Audio saved to : {$outputPath} ({$size} KB)");

        return self::SUCCESS;
    }
}
