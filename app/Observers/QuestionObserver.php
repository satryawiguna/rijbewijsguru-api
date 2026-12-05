<?php

namespace App\Observers;

use App\Jobs\RegenerateQuestionTts;
use App\Models\Question;

class QuestionObserver
{
    /**
     * Dispatch TTS generation after question creation with a delay so that
     * answers can be inserted before the job runs. The delay is intentionally
     * generous (60 s) because answers are typically inserted in the same web
     * request but as separate DB operations after the question row is saved.
     * With QUEUE_CONNECTION=sync (local dev) the delay is ignored and the job
     * runs immediately; in production (redis/Horizon) the delay is respected.
     */
    public function created(Question $question): void
    {
        RegenerateQuestionTts::dispatch($question->id)
            ->delay(now()->addSeconds(60));
    }

    /**
     * Dispatch TTS regeneration when question_text, explanation, or type changes.
     * Skips when only non-spoken fields change (image_url, video_url, sequence, etc.).
     */
    public function updated(Question $question): void
    {
        $spokenFields = ['question_text', 'explanation', 'type'];

        $dirty = array_keys($question->getDirty());

        if (empty(array_intersect($dirty, $spokenFields))) {
            return;
        }

        RegenerateQuestionTts::dispatch($question->id);
    }
}
