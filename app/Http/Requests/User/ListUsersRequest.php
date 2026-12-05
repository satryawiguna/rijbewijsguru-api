<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class ListUsersRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Authorization handled by middleware
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'page' => 'integer|min:1',
            'limit' => 'integer|min:1|max:100',
            'is_enable' => 'boolean',
            'email_verified' => 'boolean',
            'role' => 'string|max:255',
            'keyword' => 'string|max:255',
            'sortField' => 'string|in:id,email,is_enable,email_verified_at,last_login_at,created_at,updated_at,first_name,last_name',
            'sortOrder' => 'string|in:asc,desc'
        ];
    }

    /**
     * Get custom error messages.
     */
    public function messages(): array
    {
        return [
            'page.integer' => 'Page must be a valid integer.',
            'page.min' => 'Page must be at least 1.',
            'limit.integer' => 'Limit must be a valid integer.',
            'limit.min' => 'Limit must be at least 1.',
            'limit.max' => 'Limit cannot exceed 100.',
            'is_enable.boolean' => 'The enable status filter must be true or false.',
            'email_verified.boolean' => 'The email verified filter must be true or false.',
            'role.string' => 'Role must be a valid string.',
            'role.max' => 'Role cannot exceed 255 characters.',
            'keyword.string' => 'Keyword must be a valid string.',
            'keyword.max' => 'Keyword cannot exceed 255 characters.',
            'sortField.in' => 'Sort field must be one of: id, email, is_enable, email_verified_at, last_login_at, created_at, updated_at, first_name, last_name.',
            'sortOrder.in' => 'Sort order must be either asc or desc.',
        ];
    }
}