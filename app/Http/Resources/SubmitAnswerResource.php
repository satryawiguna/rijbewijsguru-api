<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubmitAnswerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student_exam_id' => $this->student_exam_id,
            'question_id' => $this->question_id,
            'answer_text' => is_string($this->answer_text) && (is_array(json_decode($this->answer_text, true)) || is_object(json_decode($this->answer_text, true)))
                            ? json_decode($this->answer_text)
                            : $this->answer_text,
            'created_at' => $this->created_at,
            'question' => $this->when(
                $this->relationLoaded('question'),
                fn() => [
                    'id' => $this->question->id,
                    'question_text' => $this->question->getTranslation('question_text'),
                    'explanation' => $this->question->getTranslation('explanation'),
                    'type' => $this->question->type,
                    'image_url' => $this->question->image_url,
                    'video_url' => $this->question->video_url,
                ]
            ),
        ];
    }
}
