<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProgressNotificationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() && $this->user()->hasRole('partner');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'student_progress_update_period' => 'required|string|in:NEVER,WEEKLY,MONTHLY',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'student_progress_update_period.required' => 'Progress update period is required.',
            'student_progress_update_period.in' => 'Progress update period must be one of: NEVER, WEEKLY, MONTHLY.',
        ];
    }

    /**
     * Get custom authorization error message.
     */
    protected function failedAuthorization()
    {
        throw new \Illuminate\Auth\Access\AuthorizationException(
            'Only partners can update progress notification settings.'
        );
    }
}
