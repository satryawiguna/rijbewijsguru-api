<?php

namespace App\Console\Commands;

use App\Models\Question;
use App\Services\GoogleTtsService;
use Illuminate\Console\Command;

class CountQuestionTtsChars extends Command
{
    protected $signature = 'tts:count
                            {--locale=nl : Locale to count characters for (nl or en)}
                            {--ungrouped : Show per-question breakdown instead of summary}';

    protected $description = 'Count total characters of TTS speak text that would be generated for all questions';

    private string $keyFile = 'rijbewijsguru-9991fb899fff.json';

    public function handle(): int
    {
        $locale = $this->option('locale');
        $showDetail = $this->option('ungrouped');

        // GoogleTtsService is only used for buildSpeakText() — no API calls made here.
        try {
            $tts = new GoogleTtsService(storage_path('app/' . $this->keyFile));
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $total         = 0;
        $skipped       = 0;
        $questionCount = 0;
        $rows          = [];

        Question::withoutGlobalScopes()
            ->with('answers')
            ->chunkById(200, function ($questions) use ($tts, $locale, $showDetail, &$total, &$skipped, &$questionCount, &$rows) {
                foreach ($questions as $question) {
                    $questionCount++;

                    // Check if voice_url translation already exists.
                    $alreadyGenerated = $question->hasTranslation('tts_url', $locale);

                    try {
                        $text  = $tts->buildSpeakText($question, $locale);
                        $chars = mb_strlen($text);
                        $total += $chars;

                        if ($showDetail) {
                            $rows[] = [
                                substr($question->id, 0, 8) . '…',
                                $question->type,
                                $alreadyGenerated ? 'yes' : 'no',
                                $chars,
                                mb_substr($text, 0, 60) . (mb_strlen($text) > 60 ? '…' : ''),
                            ];
                        }
                    } catch (\Throwable $e) {
                        $skipped++;
                        $this->warn("  Skipped {$question->id}: {$e->getMessage()}");
                    }
                }
            });

        if ($showDetail && ! empty($rows)) {
            $this->table(
                ['ID (short)', 'Type', 'Generated?', 'Chars', 'Speak text preview'],
                $rows
            );
        }

        // ── Summary ───────────────────────────────────────────────────────────
        $this->newLine();
        $this->line("Locale           : <info>{$locale}</info>");
        $this->line("Total questions  : <info>{$questionCount}</info>");

        if ($skipped > 0) {
            $this->line("Skipped (errors) : <comment>{$skipped}</comment>");
        }

        $this->line("Total characters : <info>" . number_format($total) . "</info>");

        // Google Cloud TTS pricing: first 1M chars/month free; then $4 per 1M chars (Standard voices).
        // WaveNet / Neural2: $16 per 1M after free tier. This is an estimate only.
        $costStandard = max(0, $total - 1_000_000) / 1_000_000 * 4;
        $costNeural   = max(0, $total - 1_000_000) / 1_000_000 * 16;

        $this->newLine();
        $this->line('Estimated cost (Standard voices): $' . number_format($costStandard, 4));
        $this->line('Estimated cost (Neural2 voices) : $' . number_format($costNeural, 4));
        $this->line('<fg=gray>Note: first 1M chars/month are free. Prices as of 2025.</>');

        return self::SUCCESS;
    }
}
