<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class QuestionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'exam_id' => $this->exam_id,
            'category_id' => $this->category_id,
            'source_type' => $this->source_type,
            'source_id' => $this->source_id,
            'question_text' => $this->getTranslation('question_text'),
            'explanation' => $this->getTranslation('explanation'),
            'type' => $this->type,
            'image_url' => $this->image_url,
            'video_url' => $this->video_url,
            'tts_url' => (function () {
                $path = $this->getTranslation('tts_url');
                return $path ? Storage::url($path) : null;
            })(),
            'sequence' => $this->sequence,
            'exam' => $this->when(
                $this->relationLoaded('exam'),
                fn() => [
                    'id' => $this->exam?->id,
                    'name' => $this->exam?->name,
                ]
            ),
            'category' => $this->when(
                $this->relationLoaded('category'),
                fn() => [
                    'id' => $this->category?->id,
                    'name' => $this->category?->getTranslation('name'),
                    'type' => $this->category?->type,
                ]
            ),
            'answers' => $this->when(
                $this->relationLoaded('answers'),
                fn() => AnswerResource::collection($this->answers)
            ),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
