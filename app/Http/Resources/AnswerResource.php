<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnswerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'question_id' => $this->question_id,
            'answer_text' => (function () {
                $raw = $this->getTranslation('answer_text');
                if ($raw === null) {
                    return null;
                }
                $decoded = json_decode($raw, true);
                return $decoded ?? $raw;
            })(),
            'image_url' => $this->image_url,
            'sequence' => $this->sequence,
            'is_correct' => $this->is_correct,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
