<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentAnswerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'student_answer_id' => $this->id,
            'student_exam_id' => $this->student_exam_id,
            'question_id' => $this->question_id,
            'answer_text' => json_decode($this->answer_text),
            'result' => $this->result,
            'created_at' => $this->created_at,
            'student_exam' => $this->when(
                $this->relationLoaded('studentExam'),
                fn() => [
                    'id' => $this->studentExam->id,
                    'status' => $this->studentExam->status,
                    'score' => $this->studentExam->score,
                    'taken_start_date' => $this->studentExam->taken_start_date,
                    'taken_end_date' => $this->studentExam->taken_end_date,
                    'taken_time_duration' => $this->studentExam->taken_time_duration,
                    'correct_answer_count' => $this->studentExam->correct_answer_count,
                    'incorrect_answer_count' => $this->studentExam->incorrect_answer_count,
                    'exam' => $this->when(
                        $this->studentExam->relationLoaded('exam'),
                        fn() => [
                            'id' => $this->studentExam->exam->id,
                            'name' => $this->studentExam->exam->getTranslation('name'),
                            'description' => $this->studentExam->exam->getTranslation('description'),
                            'image_url' => $this->studentExam->exam->image_url,
                            'sequence' => $this->studentExam->exam->sequence,
                            'category_id' => $this->studentExam->exam->category_id,
                            'passed_minimum_score' => $this->studentExam->exam->passed_minimum_score,
                        ]
                    ),
                ]
            ),
            'question' => $this->when(
                $this->relationLoaded('question'),
                fn() => [
                    'id' => $this->question->id,
                    'source' => $this->question->source,
                    'source_id' => $this->question->source_id,
                    'question_text' => $this->question->getTranslation('question_text'),
                    'explanation' => $this->question->getTranslation('explanation'),
                    'type' => $this->question->type,
                    'image_url' => $this->question->image_url,
                    'video_url' => $this->question->video_url,
                    'answers' => $this->when(
                        $this->question->relationLoaded('answers'),
                        fn() => $this->question->answers->map(function ($answer) {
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
    }
}
