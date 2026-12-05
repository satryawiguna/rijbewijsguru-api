<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBadgeRequest extends FormRequest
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
            'name' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
            'sequence_threshold' => 'sometimes|required|integer|min:1',
            'badge_image_file' => 'nullable|image|mimes:jpeg,jpg,png,gif,svg|max:2048',
            'required_to_pass' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'threshold_type' => 'nullable|string|in:exam_count,sequence',
        ];
    }

    /**
     * Get custom validation messages.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Badge name is required.',
            'name.max' => 'Badge name cannot exceed 255 characters.',
            'description.required' => 'Badge description is required.',
            'sequence_threshold.required' => 'Sequence threshold is required.',
            'sequence_threshold.integer' => 'Sequence threshold must be an integer.',
            'sequence_threshold.min' => 'Sequence threshold must be at least 1.',
            'threshold_type.in' => 'Threshold type must be either "exam_count" or "sequence".',
            'badge_image_file.image' => 'The badge image must be an image file.',
            'badge_image_file.mimes' => 'The badge image must be a file of type: jpeg, jpg, png, gif, svg.',
            'badge_image_file.max' => 'The badge image must not be larger than 2MB.',
        ];
    }
}
