<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class StartExamResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'exam' => $this->when(
                $this->relationLoaded('exam') && $this->exam !== null,
                fn() => [
                    'id' => $this->exam->id,
                    'name' => $this->exam->getTranslation('name'),
                    'description' => $this->exam->getTranslation('description'),
                    'image_url' => $this->exam->image_url,
                    'sequence' => $this->exam->sequence,
                    'category_id' => $this->exam->category_id,
                    'limit_time_duration' => $this->exam->limit_time_duration,
                ]
            ),
            'taken_start_date' => $this->taken_start_date,
            'status' => $this->status,
            'questions' => $this->when(
                $this->relationLoaded('studentAnswers'),
                fn() => $this->studentAnswers->sortBy(fn($sa) => $sa->question?->sequence)->values()->map(function ($studentAnswer) {
                    return [
                    'student_answer_id'=> $studentAnswer->id,
                    'question_id' => $studentAnswer->question_id,
                    'answer_text' => is_string($studentAnswer->answer_text) && (is_array(json_decode($studentAnswer->answer_text, true)) || is_object(json_decode($studentAnswer->answer_text, true)))
                            ? json_decode($studentAnswer->answer_text)
                            : $studentAnswer->answer_text,
                    'question' => $this->when(
                        $studentAnswer->relationLoaded('question'),
                        fn() => [
                            'id' => $studentAnswer->question?->id,
                            'source' => $studentAnswer->question?->source,
                            'source_id' => $studentAnswer->question?->source_id,
                            'question_text' => $studentAnswer->question?->getTranslation('question_text'),
                            'explanation' => $studentAnswer->question?->getTranslation('explanation'),
                            'type' => $studentAnswer->question?->type,
                            'image_url' => $studentAnswer->question?->image_url,
                            'video_url' => $studentAnswer->question?->video_url,
                            'tts_url' => (function () use ($studentAnswer) {
                                $currentLocale = app()->getLocale();
                                $path = $studentAnswer->question?->getTranslation('tts_url', $currentLocale);
                                if (!$path) {
                                    $fallback = $currentLocale === 'nl' ? 'en' : 'nl';
                                    $path = $studentAnswer->question?->getTranslation('tts_url', $fallback);
                                }
                                return $path ? Storage::url($path) : null;
                            })(),
                            'dragables' => $studentAnswer->question?->answers->filter(function ($answer) {
                                    $decoded = json_decode($answer->answer_text, true);
                                    return isset($decoded['is_dragable']) && $decoded['is_dragable'];
                                })->map(function ($answer) {
                                    $decoded = json_decode($answer->answer_text, true);
                                    return $decoded['drop_zone'];
                                })->values()->toArray(),
                            'answers' => $this->when(
                                $studentAnswer->question?->relationLoaded('answers'),
                                function () use ($studentAnswer) {
                                    $answers = $studentAnswer->question?->answers;
                                    $type = $studentAnswer->question?->type;
                                    if (
                                        in_array($type, ['MULTIPLE_OPTION', 'MULTIPLE_SELECT']) &&
                                        $answers->count() > 2
                                    ) {
                                        $answers = $answers->shuffle();
                                    }
                                    return $answers->map(fn($answer) => [
                                        'id' => $answer->id,
                                        'answer_text' => (function () use ($answer) {
                                            $translated = $answer->getTranslation('answer_text');
                                            $decoded = $translated ? json_decode($translated, true) : json_decode($answer->answer_text, true);
                                            unset($decoded['is_dragable']);
                                            return $decoded;
                                        })(),
                                    ])->values();
                                }
                            ),
                        ]
                    ),
                ];
            })->values()
            ),
            'questions_count' => $this->when(
                $this->relationLoaded('studentAnswers'),
                fn() => $this->studentAnswers->count()
            ),
        ];
    }
}
