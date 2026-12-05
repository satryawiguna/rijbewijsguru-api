<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAnswerRequest extends FormRequest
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
            'text' => 'nullable|string',
            'image_file' => 'nullable|file|mimes:jpeg,jpg,png,gif,webp|max:5120',
            'video_file' => 'nullable|file|mimes:mp4,avi,mov,wmv,flv|max:51200',
            'sequence' => 'nullable|integer|min:1',
            'is_correct' => 'sometimes|boolean',
            'x' => 'nullable|string',
            'y' => 'nullable|string',
            'drop_zone' => 'nullable|string',
            'is_dragable' => 'nullable|boolean',
        ];
    }
}
