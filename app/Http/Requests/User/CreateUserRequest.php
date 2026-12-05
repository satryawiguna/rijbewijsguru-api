<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateUserRequest extends FormRequest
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
            'email' => ['required', 'email', 'unique:users,email', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
            'is_enable' => ['sometimes', 'boolean'],
            'role' => ['sometimes', 'string', 'exists:roles,name'],
            
            // Profile fields
            'profile' => ['sometimes', 'array'],
            'profile.first_name' => ['nullable', 'string', 'max:255'],
            'profile.last_name' => ['nullable', 'string', 'max:255'],
            'profile.partner_name' => ['nullable', 'string', 'max:255'],
            'profile.birth_date' => ['nullable', 'date'],
            'profile.exam_date' => ['nullable', 'date'],
            'profile.kvk' => ['nullable', 'string', 'max:255'],
            'profile.address_one' => ['nullable', 'string', 'max:255'],
            'profile.address_two' => ['nullable', 'string', 'max:255'],
            'profile.city' => ['nullable', 'string', 'max:255'],
            'profile.country' => ['nullable', 'string', 'max:255'],
            'profile.contact_name' => ['nullable', 'string', 'max:255'],
            'profile.contact_email' => ['nullable', 'email', 'max:255'],
            'profile.contact_phone' => ['nullable', 'string', 'max:255'],
            'profile.mobile' => ['nullable', 'string', 'max:255'],
            'profile.avatar_url' => ['nullable', 'string', 'max:255'],
            'profile.logo_url' => ['nullable', 'string', 'max:255'],
            'profile.student_progress_update_period' => ['nullable', Rule::in(['DAILY', 'WEEKLY', 'BIWEEKLY', 'MONTHLY'])],
            'profile.locale' => ['nullable', 'string', 'max:10'],
        ];
    }
}
