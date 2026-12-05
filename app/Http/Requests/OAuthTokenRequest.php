<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OAuthTokenRequest extends FormRequest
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
            'grant_type' => 'required|string|in:client_credentials',
            'client_id' => 'required|string',
            'client_secret' => 'required|string',
            'scope' => 'required|string|in:client-access',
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
            'grant_type.required' => 'The grant type is required.',
            'grant_type.in' => 'The grant type must be "client_credentials".',
            'client_id.required' => 'The client ID is required.',
            'client_secret.required' => 'The client secret is required.',
            'scope.required' => 'The scope is required.',
            'scope.in' => 'The scope must be "client-access".',
        ];
    }
}
