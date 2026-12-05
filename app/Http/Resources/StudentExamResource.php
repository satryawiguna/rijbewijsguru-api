<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentExamResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->getTranslation('name'),
            'description' => $this->getTranslation('description'),
            'image_url' => $this->image_url,
            'sequence' => $this->sequence,
            'passed_minimum_score' => $this->passed_minimum_score,
            'category_id' => $this->category_id,
            'published' => $this->published,
            'status' => $this->when(isset($this->student_status), fn() => $this->student_status),
            'category' => $this->category ? $this->when(
                $this->relationLoaded('category'),
                fn() => [
                    'id' => $this->category->id,
                    'name' => $this->category->getTranslation('name'),
                    'type' => $this->category->type,
                ]
            ) : NULL,
            'question_count' => $this->when(
                isset($this->questions_count),
                fn() => $this->questions_count
            ),
            'student_exams' => $this->when(
                $this->relationLoaded('studentExams'),
                fn() => $this->studentExams->map(function ($studentExam) {
                    return [
                        'id' => $studentExam->id,
                        'taken_start_date' => $studentExam->taken_start_date,
                        'taken_end_date' => $studentExam->taken_end_date,
                        'taken_time_duration' => $studentExam->taken_time_duration,
                        'correct_answer_count' => $studentExam->correct_answer_count ?? 0,
                        'incorrect_answer_count' => $studentExam->incorrect_answer_count ?? 0,
                        'score' => $studentExam->score,
                        'status' => $studentExam->status,
                    ];
                })->toArray()
            ),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
