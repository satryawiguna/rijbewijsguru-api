<?php

namespace App\Services\Contracts;

use App\Models\Subscription;
use App\Models\User;
use App\Models\Plan;

interface IStripeService
{
    /**
     * Create or retrieve Stripe customer
     *
     * @param User $user
     * @param array $metadata
     * @return string Stripe customer ID
     */
    public function createOrGetCustomer(User $user, array $metadata = []): string;

    /**
     * Create Stripe checkout session for SEPA Direct Debit recurring subscription
     *
     * @param User $user
     * @param Plan $plan
     * @param Subscription $subscription
     * @param string $invoiceId
     * @param string|null $paymentMethod
     * @return array ['session_id' => string, 'checkout_url' => string]
     */
    public function createCheckoutSession(User $user, Plan $plan, Subscription $subscription, string $invoiceId, ?string $paymentMethod = null): array;

    /**
     * Create Stripe Payment Intent for direct payment processing
     *
     * @param User $user
     * @param Plan $plan
     * @param Subscription $subscription
     * @param string $invoiceId
     * @param string $paymentMethod Payment method type (card, sepa_debit, ideal)
     * @param string|null $paymentMethodId Pre-created payment method ID (required for card)
     * @return array ['payment_intent_id' => string, 'client_secret' => string, 'status' => string]
     */
    public function createPaymentIntent(User $user, Plan $plan, Subscription $subscription, string $invoiceId, string $paymentMethod, ?string $paymentMethodId = null): array;

    /**
     * Create Stripe recurring subscription
     *
     * @param User $user
     * @param Plan $plan
     * @param Subscription $subscription
     * @param string $paymentMethod Payment method type (card, sepa_debit, ideal)
     * @param string|null $paymentMethodId Pre-created payment method ID (required for card)
     * @return array Stripe subscription data
     */
    public function createSubscription(User $user, Plan $plan, Subscription $subscription, string $paymentMethod, ?string $paymentMethodId = null): array;

    /**
     * Create Stripe subscription with a free trial period using native trial_period_days.
     * Stripe handles billing automatically when the trial ends via webhooks.
     *
     * @param User $user
     * @param Plan $plan
     * @param Subscription $subscription
     * @param string $paymentMethod Payment method type (card, sepa_debit, ideal)
     * @param string|null $paymentMethodId Pre-created payment method ID (required for card)
     * @return array ['stripe_subscription_id' => string, 'client_secret' => string, 'status' => string]
     */
    public function createTrialSubscription(User $user, Plan $plan, Subscription $subscription, string $paymentMethod, ?string $paymentMethodId = null): array;

    /**
     * Create Stripe trial subscription without a payment method.
     * Stripe creates a pending_setup_intent so the customer can add a payment method later.
     *
     * @param User $user
     * @param Plan $plan
     * @param Subscription $subscription
     * @return array ['stripe_subscription_id' => string, 'client_secret' => string|null, 'setup_intent_id' => string|null, 'status' => string, 'trial_end' => int|null]
     */
    public function createTrialSubscriptionWithoutPayment(User $user, Plan $plan, Subscription $subscription): array;

    /**
     * Cancel Stripe subscription
     *
     * @param string $stripeSubscriptionId
     * @return bool
     */
    public function cancelSubscription(string $stripeSubscriptionId): bool;

    /**
     * Retrieve Stripe subscription
     *
     * @param string $stripeSubscriptionId
     * @return array|null
     */
    public function retrieveSubscription(string $stripeSubscriptionId): ?array;

    /**
     * Resolve the authoritative Stripe Price unit_amount (in cents) for a B2C plan.
     *
     * plan->stripe_price_id may be a Price ID (price_...) or a Product ID (prod_...).
     * For product IDs the first active one-time EUR price is selected.
     * Throws if stripe_price_id is missing or no suitable price is found.
     *
     * @param Plan $plan
     * @return int Amount in cents
     */
    public function resolveB2cPriceAmount(Plan $plan): int;
}
