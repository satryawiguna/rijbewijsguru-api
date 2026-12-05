<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Subscription;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\ApiErrorException;
use Stripe\PaymentIntent;
use Stripe\Stripe;

/**
 * Example Payment Service for Stripe Integration
 * 
 * This service demonstrates how to create Stripe payments
 * that will be automatically processed by the StripeWebhookController
 */
class StripePaymentService
{
    public function __construct()
    {
        Stripe::setApiKey(config('cashier.secret'));
    }

    /**
     * Create a payment intent for an invoice
     * 
     * @param Invoice $invoice
     * @param array $paymentMethodData
     * @return PaymentIntent
     * @throws ApiErrorException
     */
    public function createPaymentIntent(Invoice $invoice, array $paymentMethodData = []): PaymentIntent
    {
        try {
            // Get the subscription to find the user
            $subscription = $invoice->subscription;
            $user = $subscription->user;

            // Create or retrieve Stripe customer
            $stripeCustomerId = $this->getOrCreateStripeCustomer($user);

            // Convert amount to cents (Stripe uses smallest currency unit)
            $amountInCents = (int) ($invoice->amount_w_tax * 100);

            // Create payment intent with invoice metadata
            $paymentIntent = PaymentIntent::create([
                'amount' => $amountInCents,
                'currency' => 'eur', // Change to your currency
                'customer' => $stripeCustomerId,
                'description' => "Payment for Invoice {$invoice->noi}",
                'metadata' => [
                    'invoice_id' => $invoice->id, // CRITICAL: This links to our invoice
                    'subscription_id' => $subscription->id,
                    'user_id' => $user->id,
                ],
                // Optional: Add payment method if provided
                'payment_method' => $paymentMethodData['payment_method'] ?? null,
                'confirm' => $paymentMethodData['confirm'] ?? false,
                'automatic_payment_methods' => [
                    'enabled' => true,
                ],
            ]);

            Log::info('Payment intent created', [
                'payment_intent_id' => $paymentIntent->id,
                'invoice_id' => $invoice->id,
                'amount' => $amountInCents,
            ]);

            return $paymentIntent;
        } catch (ApiErrorException $e) {
            Log::error('Failed to create payment intent', [
                'error' => $e->getMessage(),
                'invoice_id' => $invoice->id,
            ]);
            
            throw $e;
        }
    }

    /**
     * Create a Stripe subscription for recurring payments
     * 
     * @param Subscription $subscription
     * @param string $stripePriceId
     * @return \Stripe\Subscription
     * @throws ApiErrorException
     */
    public function createStripeSubscription(Subscription $subscription, string $stripePriceId): \Stripe\Subscription
    {
        try {
            $user = $subscription->user;
            $stripeCustomerId = $this->getOrCreateStripeCustomer($user);

            // Create Stripe subscription
            $stripeSubscription = \Stripe\Subscription::create([
                'customer' => $stripeCustomerId,
                'items' => [
                    ['price' => $stripePriceId],
                ],
                'metadata' => [
                    'subscription_id' => $subscription->id, // CRITICAL: This links to our subscription
                    'user_id' => $user->id,
                    'plan_id' => $subscription->plan_id,
                ],
                // Optional: Trial period
                'trial_period_days' => 0,
                // Optional: Billing cycle anchor
                'billing_cycle_anchor' => $subscription->start_date->timestamp,
            ]);

            Log::info('Stripe subscription created', [
                'stripe_subscription_id' => $stripeSubscription->id,
                'subscription_id' => $subscription->id,
            ]);

            return $stripeSubscription;
        } catch (ApiErrorException $e) {
            Log::error('Failed to create Stripe subscription', [
                'error' => $e->getMessage(),
                'subscription_id' => $subscription->id,
            ]);
            
            throw $e;
        }
    }

    /**
     * Create a Stripe invoice for a subscription
     * 
     * @param Invoice $invoice
     * @return \Stripe\Invoice
     * @throws ApiErrorException
     */
    public function createStripeInvoice(Invoice $invoice): \Stripe\Invoice
    {
        try {
            $subscription = $invoice->subscription;
            $user = $subscription->user;
            $stripeCustomerId = $this->getOrCreateStripeCustomer($user);

            // Convert amount to cents
            $amountInCents = (int) ($invoice->amount_w_tax * 100);

            // Create invoice item
            \Stripe\InvoiceItem::create([
                'customer' => $stripeCustomerId,
                'amount' => $amountInCents,
                'currency' => 'eur',
                'description' => "Invoice {$invoice->noi}",
            ]);

            // Create and finalize invoice
            $stripeInvoice = \Stripe\Invoice::create([
                'customer' => $stripeCustomerId,
                'auto_advance' => true, // Auto-finalize
                'metadata' => [
                    'invoice_id' => $invoice->id, // CRITICAL: This links to our invoice
                    'subscription_id' => $subscription->id,
                ],
            ]);

            // Finalize the invoice
            $stripeInvoice->finalizeInvoice();

            Log::info('Stripe invoice created', [
                'stripe_invoice_id' => $stripeInvoice->id,
                'invoice_id' => $invoice->id,
            ]);

            return $stripeInvoice;
        } catch (ApiErrorException $e) {
            Log::error('Failed to create Stripe invoice', [
                'error' => $e->getMessage(),
                'invoice_id' => $invoice->id,
            ]);
            
            throw $e;
        }
    }

    /**
     * Get or create a Stripe customer for the user
     * 
     * @param \App\Models\User $user
     * @return string Stripe customer ID
     */
    private function getOrCreateStripeCustomer(\App\Models\User $user): string
    {
        // Check if user already has a Stripe customer ID
        // You might want to add a 'stripe_customer_id' field to your users table
        if (isset($user->stripe_customer_id) && !empty($user->stripe_customer_id)) {
            return $user->stripe_customer_id;
        }

        // Create new Stripe customer
        try {
            $customer = \Stripe\Customer::create([
                'email' => $user->email,
                'metadata' => [
                    'user_id' => $user->id,
                ],
                'name' => $user->profile->name ?? $user->email,
            ]);

            // Save customer ID to user (you need to add this field to your users table)
            // $user->update(['stripe_customer_id' => $customer->id]);

            Log::info('Stripe customer created', [
                'customer_id' => $customer->id,
                'user_id' => $user->id,
            ]);

            return $customer->id;
        } catch (ApiErrorException $e) {
            Log::error('Failed to create Stripe customer', [
                'error' => $e->getMessage(),
                'user_id' => $user->id,
            ]);
            
            throw $e;
        }
    }

    /**
     * Cancel a Stripe subscription
     * 
     * @param string $stripeSubscriptionId
     * @return \Stripe\Subscription
     * @throws ApiErrorException
     */
    public function cancelStripeSubscription(string $stripeSubscriptionId): \Stripe\Subscription
    {
        try {
            $subscription = \Stripe\Subscription::retrieve($stripeSubscriptionId);
            $subscription->cancel();

            Log::info('Stripe subscription canceled', [
                'stripe_subscription_id' => $stripeSubscriptionId,
            ]);

            return $subscription;
        } catch (ApiErrorException $e) {
            Log::error('Failed to cancel Stripe subscription', [
                'error' => $e->getMessage(),
                'stripe_subscription_id' => $stripeSubscriptionId,
            ]);
            
            throw $e;
        }
    }

    /**
     * Retrieve payment intent
     * 
     * @param string $paymentIntentId
     * @return PaymentIntent
     * @throws ApiErrorException
     */
    public function retrievePaymentIntent(string $paymentIntentId): PaymentIntent
    {
        return PaymentIntent::retrieve($paymentIntentId);
    }

    /**
     * Get the client secret for a payment intent
     * This is needed for frontend payment processing
     * 
     * @param Invoice $invoice
     * @return array
     */
    public function getPaymentIntentClientSecret(Invoice $invoice): array
    {
        $paymentIntent = $this->createPaymentIntent($invoice);

        return [
            'client_secret' => $paymentIntent->client_secret,
            'payment_intent_id' => $paymentIntent->id,
            'amount' => $paymentIntent->amount,
            'currency' => $paymentIntent->currency,
        ];
    }
}
