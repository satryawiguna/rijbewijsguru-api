<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExamResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'source' => $this->source,
            'source_id' => $this->source_id,
            'name' => $this->getTranslation('name'),
            'description' => $this->getTranslation('description'),
            'image_url' => $this->image_url,
            'sequence' => $this->sequence,
            'passed_minimum_score' => $this->passed_minimum_score,
            'limit_time_duration' => $this->limit_time_duration,
            'category_id' => $this->category_id,
            'published' => $this->published,
            'category' => $this->when(
                $this->relationLoaded('category'),
                fn() => [
                    'id' => $this->category?->id,
                    'name' => $this->category?->getTranslation('name'),
                    'type' => $this->category?->type,
                ]
            ),
            'questions_count' => $this->when(
                $this->relationLoaded('questions'),
                fn() => $this->questions->count()
            ),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}