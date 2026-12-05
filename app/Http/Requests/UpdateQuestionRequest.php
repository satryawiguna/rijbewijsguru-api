<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateQuestionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'exam_id' => 'sometimes|integer|exists:exams,id',
            'category_id' => 'sometimes|integer|exists:categories,id',
            'type' => 'sometimes|string|in:MULTIPLE_OPTION,MULTIPLE_SELECT,DRAG_AND_DROP,INPUT',
            'source_type' => 'sometimes|string',
            'question_text' => 'sometimes|string',
            'explanation' => 'nullable|string',
            'image_file' => 'nullable|file|mimes:jpeg,jpg,png,gif,webp|max:5120',
            'video_file' => 'nullable|file|mimes:mp4,avi,mov,wmv,flv|max:51200',
            'sequence' => 'sometimes|integer|min:1',
            'answers' => 'sometimes|array',
            'answers.*.id' => 'nullable|string|exists:answers,id',
            'answers.*.text' => 'nullable|string',
            'answers.*.image_file' => 'nullable|file|mimes:jpeg,jpg,png,gif,webp|max:5120',
            'answers.*.video_file' => 'nullable|file|mimes:mp4,avi,mov,wmv,flv|max:51200',
            'answers.*.sequence' => 'nullable|integer|min:1',
            'answers.*.is_correct' => 'sometimes|boolean',
            'answers.*.x' => 'nullable|string',
            'answers.*.y' => 'nullable|string',
            'answers.*.drop_zone' => 'nullable|string',
            'answers.*.is_dragable' => 'nullable|boolean',
        ];
    }
}
