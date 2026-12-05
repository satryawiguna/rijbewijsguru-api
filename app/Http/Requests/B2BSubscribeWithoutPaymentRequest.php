<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class B2BSubscribeWithoutPaymentRequest extends FormRequest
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
            'plan_id'               => 'required|string|exists:plans,id',
            'email'                 => 'required|email|max:255',
            'partner_name'          => 'required|string|max:255',
            'kvk'                   => 'required|string|max:20',
            'phone_number'          => 'required|string|max:50',
            'password'              => 'required|string|min:8|confirmed',
            'password_confirmation' => 'required|string',
        ];
    }

    /**
     * Get custom validation messages.
     */
    public function messages(): array
    {
        return [
            'plan_id.required'              => 'Plan is required.',
            'plan_id.exists'                => 'The selected plan does not exist.',
            'email.required'                => 'Email address is required.',
            'email.email'                   => 'Please provide a valid email address.',
            'partner_name.required'         => 'Partner name is required.',
            'kvk.required'                  => 'KVK number is required.',
            'phone_number.required'         => 'Phone number is required.',
            'password.required'             => 'Password is required.',
            'password.min'                  => 'Password must be at least 8 characters.',
            'password.confirmed'            => 'Password confirmation does not match.',
            'password_confirmation.required' => 'Password confirmation is required.',
        ];
    }
}
