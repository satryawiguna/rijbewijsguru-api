<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubscribeRequest extends FormRequest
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
        // Get allowed payment methods from config
        $allowedPaymentMethods = $this->getAllowedPaymentMethods();
        
        $rules = [
            'plan_id' => 'required|string|exists:plans,id',
            'email' => 'required|email|max:255',
            'first_name' => 'sometimes|required|string|max:255',
            'last_name' => 'sometimes|required|string|max:255',
            'partner_name' => 'sometimes|required|string|max:255',
            'kvk' => 'sometimes|required|string|max:20',
            'phone_number' => 'sometimes|required|string|max:50',
            'password' => 'sometimes|required|string|min:8|confirmed',
            'payment_method' => 'required|string|in:' . implode(',', $allowedPaymentMethods),
            'payment_method_id' => 'nullable|string', // Stripe payment method ID (required for card)
        ];

        // Get plan to determine validation rules
        $planId = $this->input('plan_id');
        if ($planId) {
            $plan = \App\Models\Plan::find($planId);
            
            if ($plan && $plan->type === 'B2B') {
                // B2B specific validation
                $rules['partner_name'] = 'required|string|max:255';
                $rules['kvk'] = 'required|string|max:20';
                $rules['password'] = 'required|string|min:8|confirmed';
                $rules['phone_number'] = 'required|string|max:50';
            } else {
                // B2C specific validation
                $rules['first_name'] = 'required|string|max:255';
                $rules['last_name'] = 'required|string|max:255';
            }
        }

        return $rules;
    }

    /**
     * Get allowed payment methods from configuration.
     */
    protected function getAllowedPaymentMethods(): array
    {
        $methods = config('services.stripe.payment_methods', 'card');
        
        // If it's already an array, return it
        if (is_array($methods)) {
            return $methods;
        }
        
        // Convert comma-separated string to array and trim whitespace
        return array_map('trim', explode(',', $methods));
    }

    /**
     * Get custom validation messages.
     */
    public function messages(): array
    {
        return [
            'plan_id.required' => 'Plan is required.',
            'plan_id.exists' => 'The selected plan is invalid.',
            'email.required' => 'Email is required.',
            'email.email' => 'Please provide a valid email address.',
            'first_name.required' => 'First name is required.',
            'last_name.required' => 'Last name is required.',
            'partner_name.required' => 'Partner name is required.',
            'kvk.required' => 'KVK number is required.',
            'password.required' => 'Password is required.',
            'password.min' => 'Password must be at least 8 characters.',
            'password.confirmed' => 'Password confirmation does not match.',
            'payment_method.required' => 'Payment method is required.',
            'payment_method.in' => 'The selected payment method is not supported.',
            'phone_number.required' => 'Phone number is required.',
        ];
    }
}