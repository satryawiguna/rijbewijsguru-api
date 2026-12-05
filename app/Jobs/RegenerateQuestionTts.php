<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class RegenerateQuestionTts implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Number of times to attempt the job before failing.
     */
    public int $tries = 3;

    /**
     * Seconds to wait before retrying after a failure.
     */
    public int $backoff = 10;

    public function __construct(
        private readonly string $questionId
    ) {}

    /**
     * Regenerate TTS for all configured locales by delegating to the
     * existing tts:generate Artisan command — no logic is duplicated.
     */
    public function handle(): void
    {
        $locales = ['nl', 'en'];

        foreach ($locales as $locale) {
            try {
                Artisan::call('tts:generate', [
                    'question_id' => $this->questionId,
                    '--locale'    => $locale,
                    '--force'     => true,
                ]);

                Log::info("TTS regenerated [{$locale}] for question {$this->questionId}");
            } catch (\Throwable $e) {
                Log::error("TTS regeneration failed [{$locale}] for question {$this->questionId}: " . $e->getMessage());
                throw $e; // let the queue retry
            }
        }
    }
}
