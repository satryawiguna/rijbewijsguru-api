<?php

namespace App\Console\Commands;

use App\Models\Exam;
use App\Models\Question;
use App\Models\Translation;
use App\Services\GoogleTtsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class GenerateQuestionTts extends Command
{
    protected $signature = 'tts:generate
                            {question_id? : UUID of a single question to (re)generate}
                            {--exam=      : Exam ID — generate only questions belonging to this exam}
                            {--locale=nl  : Locale to generate audio for (nl or en)}
                            {--voice=     : Override voice name}
                            {--force      : Overwrite existing audio}';

    protected $description = 'Generate TTS audio for questions and store on S3 (questions/tts/{locale}/{id}.mp3)';

    private string $keyFile = 'rijbewijsguru-9991fb899fff.json';

    public function handle(): int
    {
        $locale     = $this->option('locale');
        $voice      = $this->option('voice') ?: null;
        $force      = $this->option('force');
        $questionId = $this->argument('question_id');
        $examId     = $this->option('exam') ?: null;

        // ── 1. Boot TTS service ───────────────────────────────────────────────
        try {
            $tts = new GoogleTtsService(storage_path('app/' . $this->keyFile));
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        // ── 2. Resolve question set ───────────────────────────────────────────
        if ($questionId) {
            $question = Question::withoutGlobalScopes()->with('answers')->find($questionId);

            if (! $question) {
                $this->error("Question not found: {$questionId}");
                return self::FAILURE;
            }

            $result = $this->processQuestion($question, $tts, $locale, $voice, $force);
            $this->info($result);

            return self::SUCCESS;
        }

        // ── 3. Exam-scoped or all questions ───────────────────────────────────
        $query = Question::withoutGlobalScopes()->with('answers');

        if ($examId) {
            $exam = Exam::withoutGlobalScopes()->find($examId);

            if (! $exam) {
                $this->error("Exam not found: {$examId}");
                return self::FAILURE;
            }

            $query->where('exam_id', $examId);
            $this->info("Exam: [{$exam->id}] {$exam->name}");
        }

        $total = $query->count();
        $scope = $examId ? "exam [{$examId}]" : 'all questions';
        $this->info("Processing {$total} questions ({$scope}) for locale [{$locale}]…");

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $errors = 0;

        $query->chunkById(100, function ($questions) use ($tts, $locale, $voice, $force, $bar, &$errors) {
                foreach ($questions as $question) {
                    try {
                        $msg = $this->processQuestion($question, $tts, $locale, $voice, $force);
                        if (str_starts_with($msg, 'Skipped')) {
                            Log::debug("TTS skipped: {$question->id}");
                        }
                    } catch (\Throwable $e) {
                        $errors++;
                        Log::error("TTS generation failed for question {$question->id}: " . $e->getMessage());
                    }
                    $bar->advance();
                }
            });

        $bar->finish();
        $this->newLine();

        if ($errors > 0) {
            $this->warn("{$errors} question(s) failed — see laravel.log for details.");
        }

        $this->info('Done.');

        return $errors > 0 ? self::FAILURE : self::SUCCESS;
    }

    // ─────────────────────────────────────────────────────────────────────────

    private function processQuestion(
        Question $question,
        GoogleTtsService $tts,
        string $locale,
        ?string $voice,
        bool $force
    ): string {
        $s3Path = "questions/tts/{$locale}/{$question->id}.mp3";

        // Skip if translation already exists and --force not set.
        if (! $force) {
            $exists = Translation::where('translatable_type', Question::class)
                ->where('translatable_id', $question->id)
                ->where('field', 'tts_url')
                ->where('locale', $locale)
                ->exists();

            if ($exists) {
                return "Skipped (already exists): {$question->id}";
            }
        }

        try {
            $audioBytes = $tts->synthesizeQuestion($question, $locale, $voice);
        } catch (\RuntimeException $e) {
            // Gracefully skip when the locale's text does not exist.
            if (str_contains($e->getMessage(), 'No text available for question')) {
                return "Skipped (no text for locale [{$locale}]): {$question->id}";
            }
            throw $e;
        }

        Storage::disk(config('filesystems.default'))->put($s3Path, $audioBytes);

        $question->setTranslation('tts_url', $locale, $s3Path);

        return "Generated [{$locale}]: {$s3Path} (" . number_format(strlen($audioBytes) / 1024, 1) . ' KB)';
    }
}
