<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreQuestionRequest extends FormRequest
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
            'exam_id' => 'required|integer|exists:exams,id',
            'category_id' => 'required|integer|exists:categories,id',
            'question_text' => 'required|string',
            'type' => 'required|string|in:MULTIPLE_OPTION,MULTIPLE_SELECT,DRAG_AND_DROP,INPUT',
            'sequence' => 'nullable|integer|min:1',
            'explanation' => 'nullable|string',
            'source_type' => 'nullable|string',
            'source_id' => 'nullable|string',
            'image_file' => 'nullable|file|mimes:jpeg,jpg,png,gif,webp|max:5120',
            'video_file' => 'nullable|file|mimes:mp4,avi,mov,wmv,flv|max:51200',
            'answers' => 'required|array|min:1',
            'answers.*.text' => 'nullable|string',
            'answers.*.image_file' => 'nullable|file|mimes:jpeg,jpg,png,gif,webp|max:5120',
            'answers.*.video_file' => 'nullable|file|mimes:mp4,avi,mov,wmv,flv|max:51200',
            'answers.*.sequence' => 'nullable|integer',
            'answers.*.is_correct' => 'required|boolean',
            'answers.*.x' => 'nullable|string',
            'answers.*.y' => 'nullable|string',
            'answers.*.drop_zone' => 'nullable|string',
            'answers.*.is_dragable' => 'nullable|boolean',
        ];
    }
}
