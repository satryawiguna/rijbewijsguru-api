<?php

namespace App\Observers;

use App\Jobs\RegenerateQuestionTts;
use App\Models\Answer;

class AnswerObserver
{
    /**
     * Dispatch TTS regeneration for the parent question when an answer's
     * spoken content changes (answer_text holds JSON with a 'text' key).
     *
     * image_url / video_url changes inside the JSON do not affect the spoken
     * audio, but a full answer_text replacement (text change) does.
     */
    public function updated(Answer $answer): void
    {
        if (! $answer->isDirty('answer_text')) {
            return;
        }

        // Only re-generate if the 'text' portion actually changed.
        $old = json_decode($answer->getOriginal('answer_text'), true);
        $new = json_decode($answer->answer_text, true);

        $oldText = $old['text'] ?? null;
        $newText = $new['text'] ?? null;

        if ($oldText === $newText) {
            return;
        }

        RegenerateQuestionTts::dispatch($answer->question_id);
    }

    /**
     * Also regenerate when an answer is created or deleted (answer count / options change).
     */
    public function created(Answer $answer): void
    {
        RegenerateQuestionTts::dispatch($answer->question_id);
    }

    public function deleted(Answer $answer): void
    {
        RegenerateQuestionTts::dispatch($answer->question_id);
    }
}
