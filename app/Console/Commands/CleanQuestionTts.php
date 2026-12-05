<?php

namespace App\Console\Commands;

use App\Models\Exam;
use App\Models\Question;
use App\Models\Translation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanQuestionTts extends Command
{
    protected $signature = 'tts:clean
                            {question_id? : Single question UUID to clean}
                            {--exam=      : Exam ID — clean only questions belonging to this exam}
                            {--locale=    : Clean only this locale (e.g. nl); omit to clean all locales}
                            {--force      : Skip confirmation prompt}';

    protected $description = 'Delete TTS audio files from storage and remove tts_url translation rows';

    public function handle(): int
    {
        $locale     = $this->option('locale') ?: null;
        $examId     = $this->option('exam') ?: null;
        $questionId = $this->argument('question_id') ?: null;
        $disk       = config('filesystems.default');

        // ── Single-question mode ──────────────────────────────────────────────
        if ($questionId) {
            $question = Question::withoutGlobalScopes()->find($questionId);

            if (! $question) {
                $this->error("Question not found: {$questionId}");
                return self::FAILURE;
            }

            $locales = $locale ? [$locale] : ['nl', 'en'];
            $removed = 0;

            foreach ($locales as $loc) {
                $path = "questions/tts/{$loc}/{$questionId}.mp3";
                if (Storage::disk($disk)->exists($path)) {
                    Storage::disk($disk)->delete($path);
                    $removed++;
                }
            }

            $deleted = Translation::where('translatable_type', Question::class)
                ->where('translatable_id', $questionId)
                ->where('field', 'tts_url')
                ->when($locale, fn ($q) => $q->where('locale', $locale))
                ->delete();

            $this->info("Removed {$removed} audio file(s) and {$deleted} translation row(s) for question {$questionId}.");
            return self::SUCCESS;
        }

        // ── Validate exam if provided ─────────────────────────────────────────
        $exam = null;
        if ($examId) {
            $exam = Exam::withoutGlobalScopes()->find($examId);

            if (! $exam) {
                $this->error("Exam not found: {$examId}");
                return self::FAILURE;
            }
        }

        // Exam-scoped clean: only deletes individual files, not whole folder.
        $isExamScoped = $examId !== null;

        $preview = collect([
            $exam   ? "exam [{$exam->id}] {$exam->name}" : null,
            $locale ? "locale [{$locale}]" : 'all locales',
        ])->filter()->implode(', ');

        $this->warn("This will permanently delete all TTS audio files and translation rows for {$preview}.");

        if (! $this->option('force') && ! $this->confirm('Are you sure you want to proceed?')) {
            $this->info('Aborted.');
            return self::SUCCESS;
        }

        // ── 1. Delete audio files ─────────────────────────────────────────────
        if ($isExamScoped) {
            // Delete per-file so we don't wipe unrelated questions in the same folder.
            $this->info('Removing audio files for exam questions…');

            $questionIds = Question::withoutGlobalScopes()
                ->where('exam_id', $examId)
                ->pluck('id');

            $locales = $locale ? [$locale] : ['nl', 'en'];
            $removed = 0;

            foreach ($locales as $loc) {
                foreach ($questionIds as $qid) {
                    $path = "questions/tts/{$loc}/{$qid}.mp3";
                    if (Storage::disk($disk)->exists($path)) {
                        Storage::disk($disk)->delete($path);
                        $removed++;
                    }
                }
            }

            $this->info("Removed {$removed} audio file(s) from storage.");
        } else {
            $folder = $locale ? "questions/tts/{$locale}" : 'questions/tts';
            $this->info("Deleting storage folder: {$folder}");

            if (Storage::disk($disk)->exists($folder)) {
                Storage::disk($disk)->deleteDirectory($folder);
                $this->info('Storage folder deleted.');
            } else {
                $this->line('Storage folder not found — nothing to delete on disk.');
            }
        }

        // ── 2. Delete translation rows ────────────────────────────────────────
        $this->info('Removing tts_url translation rows…');

        $query = Translation::where('translatable_type', Question::class)
            ->where('field', 'tts_url');

        if ($isExamScoped) {
            $questionIds = Question::withoutGlobalScopes()
                ->where('exam_id', $examId)
                ->pluck('id');
            $query->whereIn('translatable_id', $questionIds);
        }

        if ($locale) {
            $query->where('locale', $locale);
        }

        $deleted = $query->delete();

        $this->info("Removed {$deleted} translation row(s).");
        $this->info('Done.');

        return self::SUCCESS;
    }
}
