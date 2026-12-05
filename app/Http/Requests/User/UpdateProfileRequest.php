<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Allow user to update their own profile
        return $this->user() && $this->user()->id === $this->route('id');
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation()
    {
        // Convert empty strings to null for all fields
        $data = $this->all();
        
        foreach ($data as $key => $value) {
            if ($value === '' && !$this->hasFile($key)) {
                $data[$key] = null;
            }
        }
        
        $this->replace($data);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => 'nullable|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date|before:today',
            'exam_date' => 'nullable|date',
            'address_one' => 'nullable|string|max:500',
            'address_two' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'mobile' => 'nullable|string|max:20',
            'student_progress_update_period' => 'nullable|string|in:NEVER,WEEKLY,MONTHLY',
            //comment for testing
            'avatar_file' => 'nullable|image|mimes:jpeg,jpg,png,gif|max:2048', // 2MB max
            'logo_file' => 'nullable|image|mimes:jpeg,jpg,png,gif,svg|max:2048', // 2MB max
            //uncomment for testing
            // 'avatar_file' => 'file|image|mimes:jpeg,jpg,png,gif|max:2048', // 2MB max
            // 'logo_file' => 'file|image|mimes:jpeg,jpg,png,gif,svg|max:2048', // 2MB max
        ];
    }

    /**
     * Get custom validation messages.
     */
    public function messages(): array
    {
        return [
            'first_name.required' => 'First name is required.',
            'first_name.max' => 'First name cannot exceed 255 characters.',
            'last_name.required' => 'Last name is required.',
            'last_name.max' => 'Last name cannot exceed 255 characters.',
            'birth_date.date' => 'Birth date must be a valid date.',
            'birth_date.before' => 'Birth date must be before today.',
            'exam_date.date' => 'Exam date must be a valid date.',
            'address_one.max' => 'Address cannot exceed 500 characters.',
            'address_two.max' => 'Address line 2 cannot exceed 500 characters.',
            'city.max' => 'City cannot exceed 255 characters.',
            'country.max' => 'Country cannot exceed 255 characters.',
            'mobile.max' => 'Phone number cannot exceed 20 characters.',
            'student_progress_update_period.in' => 'Student progress update period must be one of: NEVER, WEEKLY, MONTHLY.',
            'avatar_file.image' => 'Avatar must be an image file.',
            'avatar_file.mimes' => 'Avatar must be a file of type: jpeg, jpg, png, gif.',
            'avatar_file.max' => 'Avatar size cannot exceed 2MB.',
            'logo_file.image' => 'Logo must be an image file.',
            'logo_file.mimes' => 'Logo must be a file of type: jpeg, jpg, png, gif, svg.',
            'logo_file.max' => 'Logo size cannot exceed 2MB.',
        ];
    }

    /**
     * Get custom authorization error message.
     */
    protected function failedAuthorization()
    {
        throw new \Illuminate\Auth\Access\AuthorizationException(
            'You are not authorized to update this profile.'
        );
    }
}
