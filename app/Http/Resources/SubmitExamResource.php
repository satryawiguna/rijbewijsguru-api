<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class SubmitExamResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'exam' => $this->exam ? $this->when(
                $this->relationLoaded('exam'),
                fn() => [
                    'id' => $this->exam?->id??NULL,
                    'name' => $this->exam?->getTranslation('name')??NULL,
                    'description' => $this->exam?->getTranslation('description')??NULL,
                    'image_url' => $this->exam?->image_url??NULL,
                    'sequence' => $this->exam?->sequence??NULL,
                    'category_id' => $this->exam?->category_id??NULL,
                    'passed_minimum_score' => $this->exam?->passed_minimum_score??NULL,
                ]
            ) : NULL,
            'taken_start_date' => $this->taken_start_date,
            'taken_end_date' => $this->taken_end_date,
            'taken_time_duration' => $this->taken_time_duration,
            'status' => $this->status,
            'score' => $this->score,
            'correct_answer_count' => $this->correct_answer_count,
            'incorrect_answer_count' => $this->incorrect_answer_count,
            'questions' => $this->when(
                $this->relationLoaded('studentAnswers'),
                fn() => $this->studentAnswers->map(function ($studentAnswer) {
                    return [
                        'student_answer_id' => $studentAnswer->id,
                        'question_id' => $studentAnswer->question_id,
                        'answer_text' => is_string($studentAnswer->answer_text) && (is_array(json_decode($studentAnswer->answer_text, true)) || is_object(json_decode($studentAnswer->answer_text, true)))
                            ? json_decode($studentAnswer->answer_text)
                            : $studentAnswer->answer_text,
                        'result' => $studentAnswer->result,
                        'question' => $this->when(
                            $studentAnswer->relationLoaded('question'),
                            fn() => [
                                'id' => $studentAnswer->question->id??NULL,
                                'source' => $studentAnswer->question->source??NULL,
                                'source_id' => $studentAnswer->question->source_id??NULL,
                                'question_text' => $studentAnswer->question->getTranslation('question_text')??NULL,
                                'explanation' => $studentAnswer->question->getTranslation('explanation')??NULL,
                                'type' => $studentAnswer->question->type??NULL,
                                'image_url' => $studentAnswer->question->image_url??NULL,
                                'video_url' => $studentAnswer->question->video_url??NULL,
                                'tts_url' => (function () use ($studentAnswer) {
                                    $currentLocale = app()->getLocale();
                                    $path = $studentAnswer->question?->getTranslation('tts_url', $currentLocale);
                                    if (!$path) {
                                        $fallback = $currentLocale === 'nl' ? 'en' : 'nl';
                                        $path = $studentAnswer->question?->getTranslation('tts_url', $fallback);
                                    }
                                    return $path ? Storage::url($path) : null;
                                })(),
                                'answers' => $this->when(
                                    $studentAnswer->question?->relationLoaded('answers'),
                                    fn() => $studentAnswer->question->answers->map(function ($answer) {
                                        $translated = $answer->getTranslation('answer_text');
                                        return [
                                            'id' => $answer->id,
                                            'answer_text' => $translated ? json_decode($translated) : json_decode($answer->answer_text),
                                            'is_correct' => $answer->is_correct,
                                        ];
                                    })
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