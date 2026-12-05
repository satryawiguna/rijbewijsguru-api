<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RenewPaymentRequest extends FormRequest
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
        
        return [
            'payment_method' => 'required|string|in:' . implode(',', $allowedPaymentMethods),
            'payment_method_id' => 'nullable|string', // Stripe payment method ID (required for card)
        ];
    }

    /**
     * Get allowed payment methods from configuration.
     */
    protected function getAllowedPaymentMethods(): array
    {
        $methods = config('services.stripe.payment_methods', 'card,sepa_debit,ideal');
        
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
            'payment_method.required' => 'Payment method is required.',
            'payment_method.in' => 'The selected payment method is not supported.',
        ];
    }
}
