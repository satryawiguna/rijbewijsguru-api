<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentGatewayCallback;
use App\Models\Subscription;
use App\Models\WebhookLog;
use App\Services\Contracts\ISubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Cashier\Http\Controllers\WebhookController as CashierWebhookController;
use Stripe\Customer as StripeCustomer;
use Stripe\Invoice as StripeApiInvoice;
use Stripe\PaymentMethod as StripePaymentMethod;
use Stripe\SetupIntent as StripeSetupIntent;
use Stripe\Subscription as StripeSubscription;

/**
 * @tags Webhooks
 */
class StripeWebhookController extends CashierWebhookController
{
    protected ISubscriptionService $_subscriptionService;

    public function __construct(ISubscriptionService $subscriptionService)
    {
        $this->_subscriptionService = $subscriptionService;
    }
    /**
     * Handle Stripe Webhook
     * @unauthenticated
     *
     */
    public function handleWebhook(Request $request)
    {
        // Log the incoming webhook
        $this->logWebhook($request);

        // Use parent handler to process the webhook
        return parent::handleWebhook($request);
    }

    /**
     * Handle payment intent succeeded event
     * This is triggered when a one-time payment is successful
     *
     * @param array $payload
     * @return \Symfony\Component\HttpFoundation\Response
     */
    protected function handlePaymentIntentSucceeded(array $payload)
    {
        try {
            $paymentIntent = $payload['data']['object'];

            Log::info('Stripe Payment Intent Succeeded', [
                'payment_intent_id' => $paymentIntent['id'],
                'amount' => $paymentIntent['amount'],
                'metadata' => $paymentIntent['metadata'] ?? [],
                'customer' => $paymentIntent['customer'] ?? null
            ]);

            // Get invoice_id from metadata if available
            $invoiceId = $paymentIntent['metadata']['invoice_id'] ?? null;

            // If no invoice_id in metadata, try to find it
            if (!$invoiceId) {
                // Strategy 1: Find by payment_intent_id stored in invoice
                $invoice = Invoice::where('stripe_payment_intent_id', $paymentIntent['id'])
                    ->where('status', 'UNPAID')
                    ->first();
                    
                if ($invoice) {
                    $invoiceId = $invoice->id;
                    Log::info('Found invoice by payment_intent_id', [
                        'invoice_id' => $invoiceId,
                        'payment_intent_id' => $paymentIntent['id']
                    ]);
                }
                
                // Strategy 2: Find by customer - most recent unpaid invoice (could be PENDING or ACTIVE subscription)
                if (!$invoiceId && !empty($paymentIntent['customer'])) {
                    $subscription = Subscription::where('stripe_customer_id', $paymentIntent['customer'])
                        ->whereIn('status', ['PENDING', 'ACTIVE','CANCELED'])
                        ->orderBy('created_at', 'desc')
                        ->first();
                    if ($subscription) {
                        $invoice = Invoice::where('subscription_id', $subscription->id)
                            ->where('status', 'UNPAID')
                            ->orderBy('created_at', 'desc')
                            ->first();
                        if ($invoice) {
                            $invoiceId = $invoice->id;
                            Log::info('Found invoice by customer lookup', [
                                'invoice_id' => $invoiceId,
                                'payment_intent_id' => $paymentIntent['id']
                            ]);
                        }
                    }
                }
            }

            if ($invoiceId) {
                $this->processPaymentSuccess($invoiceId, $paymentIntent);
            } else {
                Log::warning('Could not find invoice for payment intent', [
                    'payment_intent_id' => $paymentIntent['id'],
                    'customer' => $paymentIntent['customer'] ?? null
                ]);
            }

            return $this->successMethod();
        } catch (\Exception $e) {
            Log::error('Error processing payment intent succeeded', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->successMethod(); // Return success to avoid retries
        }
    }

    /**
     * Handle setup intent succeeded event
     * This is triggered when a Setup Intent is completed.
     * With Stripe native trial subscriptions, the setup intent is created automatically
     * as part of the subscription's pending_setup_intent. When the user confirms the
     * payment method on the frontend, this webhook fires to confirm collection.
     *
     * @param array $payload
     * @return \Symfony\Component\HttpFoundation\Response
     */
    protected function handleSetupIntentSucceeded(array $payload)
    {
        try {
            $setupIntent = $payload['data']['object'];

            Log::info('Stripe Setup Intent Succeeded', [
                'setup_intent_id' => $setupIntent['id'],
                'payment_method' => $setupIntent['payment_method'] ?? null,
                'metadata' => $setupIntent['metadata'] ?? [],
                'customer' => $setupIntent['customer'] ?? null,
            ]);

            $subscriptionId = $setupIntent['metadata']['subscription_id'] ?? null;
            $paymentMethodId = $setupIntent['payment_method'] ?? null;
            $customerId = $setupIntent['customer'] ?? null;

            if (!$paymentMethodId) {
                Log::warning('Setup Intent missing payment_method', [
                    'setup_intent_id' => $setupIntent['id'],
                ]);
                return $this->successMethod();
            }

            $reusablePaymentMethodId = $paymentMethodId;
            $initialPaymentMethodType = null;

            try {
                \Stripe\Stripe::setApiKey(config('services.stripe.secret'));
                $initialPaymentMethod = StripePaymentMethod::retrieve($paymentMethodId);
                $initialPaymentMethodType = $initialPaymentMethod->type ?? null;
            } catch (\Exception $paymentMethodTypeException) {
                Log::warning('Could not retrieve setup intent payment method type', [
                    'setup_intent_id' => $setupIntent['id'],
                    'payment_method_id' => $paymentMethodId,
                    'error' => $paymentMethodTypeException->getMessage(),
                ]);
            }

            try {
                \Stripe\Stripe::setApiKey(config('services.stripe.secret'));

                $expandedSetupIntent = StripeSetupIntent::retrieve($setupIntent['id'], [
                    'expand' => ['payment_method', 'latest_attempt'],
                ]);

                $setupPaymentMethod = $expandedSetupIntent->payment_method ?? null;
                $isIdealPaymentMethod = is_object($setupPaymentMethod)
                    ? (($setupPaymentMethod->type ?? null) === 'ideal')
                    : false;

                if ($isIdealPaymentMethod || $initialPaymentMethodType === 'ideal') {
                    $expandedSetupIntentArray = json_decode(json_encode($expandedSetupIntent), true);

                    $generatedSepaDebit = $expandedSetupIntentArray['latest_attempt']['payment_method_details']['ideal']['generated_sepa_debit']
                        ?? $expandedSetupIntentArray['latest_attempt']['payment_method_details']['ideal']['generated_sepa_debit_payment_method']
                        ?? null;

                    if (!$generatedSepaDebit && $customerId) {
                        $generatedSepaDebit = $this->resolveCustomerSepaPaymentMethod($customerId, $setupIntent['id']);
                    }

                    if ($generatedSepaDebit) {
                        $reusablePaymentMethodId = $generatedSepaDebit;

                        Log::info('Resolved generated SEPA payment method from iDEAL setup', [
                            'setup_intent_id' => $setupIntent['id'],
                            'ideal_payment_method_id' => $paymentMethodId,
                            'sepa_payment_method_id' => $reusablePaymentMethodId,
                        ]);
                    } else {
                        Log::warning('Could not resolve generated SEPA payment method from iDEAL setup', [
                            'setup_intent_id' => $setupIntent['id'],
                            'payment_method_id' => $paymentMethodId,
                            'customer_id' => $customerId,
                        ]);

                        $reusablePaymentMethodId = null;
                    }
                }
            } catch (\Exception $setupReadException) {
                Log::warning('Failed to inspect setup intent for reusable payment method', [
                    'setup_intent_id' => $setupIntent['id'],
                    'payment_method_id' => $paymentMethodId,
                    'error' => $setupReadException->getMessage(),
                ]);
            }

            if (!$reusablePaymentMethodId) {
                Log::warning('No reusable payment method available after setup intent success', [
                    'setup_intent_id' => $setupIntent['id'],
                    'payment_method_id' => $paymentMethodId,
                    'payment_method_type' => $initialPaymentMethodType,
                    'customer_id' => $customerId,
                ]);

                return $this->successMethod();
            }

            // Always set the payment method as default on the Stripe customer
            // This ensures the customer can be charged when the trial ends
            if ($customerId) {
                try {
                    \Stripe\Stripe::setApiKey(config('services.stripe.secret'));

                    try {
                        $stripePaymentMethod = StripePaymentMethod::retrieve($reusablePaymentMethodId);
                        $stripePaymentMethod->attach(['customer' => $customerId]);

                        Log::info('Attached payment method to Stripe customer', [
                            'customer_id' => $customerId,
                            'payment_method_id' => $reusablePaymentMethodId,
                        ]);
                    } catch (\Exception $attachException) {
                        Log::info('Payment method attach skipped/failed (may already be attached)', [
                            'customer_id' => $customerId,
                            'payment_method_id' => $reusablePaymentMethodId,
                            'error' => $attachException->getMessage(),
                        ]);
                    }

                    StripeCustomer::update($customerId, [
                        'invoice_settings' => [
                            'default_payment_method' => $reusablePaymentMethodId,
                        ],
                    ]);

                    Log::info('Set default payment method on Stripe customer', [
                        'customer_id' => $customerId,
                        'payment_method_id' => $reusablePaymentMethodId,
                    ]);
                } catch (\Exception $e) {
                    Log::error('Failed to set default payment method on customer', [
                        'customer_id' => $customerId,
                        'payment_method_id' => $reusablePaymentMethodId,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            // Find subscription - try by subscription_id metadata first, then stripe_customer_id and trial flag
            $subscription = null;
            if ($subscriptionId) {
                $subscription = Subscription::find($subscriptionId);
            }

            // If pending_setup_intent doesn't include metadata, fallback by customer + pending/existing free-trial subscription
            if (!$subscription && $customerId) {
                $subscription = Subscription::where('stripe_customer_id', $customerId)
                    ->where(function ($query) {
                        $query->whereNotNull('free_trial_end_date')
                              ->orWhere('status', 'PENDING')
                              ->orWhere('status', 'ACTIVE');
                    })
                    ->orderBy('created_at', 'desc')
                    ->first();
            }

            if (!$subscription) {
                Log::warning('Subscription not found for Setup Intent', [
                    'setup_intent_id' => $setupIntent['id'],
                    'subscription_id' => $subscriptionId,
                    'customer_id' => $customerId,
                ]);
                return $this->successMethod();
            }

            // Set the payment method as default on the Stripe subscription too
            if ($subscription->stripe_subscription_id) {
                try {
                    StripeSubscription::update($subscription->stripe_subscription_id, [
                        'default_payment_method' => $reusablePaymentMethodId,
                    ]);

                    Log::info('Set default payment method on Stripe subscription', [
                        'stripe_subscription_id' => $subscription->stripe_subscription_id,
                        'payment_method_id' => $reusablePaymentMethodId,
                    ]);

                    // Ensure trialing status is set for free-trial subscriptions when setup intent completes
                    try {
                        $stripeSub = StripeSubscription::retrieve($subscription->stripe_subscription_id);

                        if ($stripeSub && $stripeSub->status === 'incomplete') {
                            StripeSubscription::update($subscription->stripe_subscription_id, [
                                'default_payment_method' => $reusablePaymentMethodId,
                                'collection_method' => 'charge_automatically',
                            ]);

                            Log::info('Requested Stripe to transition subscription from incomplete after SetupIntent', [
                                'stripe_subscription_id' => $subscription->stripe_subscription_id,
                                'stripe_status_before' => 'incomplete',
                            ]);
                        }

                        // Local status should be ACTIVE during free trial even if Stripe says incomplete
                        if ($subscription->free_trial_end_date && $subscription->status !== 'ACTIVE') {
                            $subscription->update(['status' => 'ACTIVE']);
                            Log::info('Local subscription set to ACTIVE for free trial', [
                                'subscription_id' => $subscription->id,
                            ]);
                        }
                    } catch (\Exception $statusException) {
                        Log::warning('Could not enforce subscription status post SetupIntent', [
                            'stripe_subscription_id' => $subscription->stripe_subscription_id,
                            'error' => $statusException->getMessage(),
                        ]);
                    }
                } catch (\Exception $e) {
                    Log::error('Failed to set default payment method on subscription', [
                        'stripe_subscription_id' => $subscription->stripe_subscription_id,
                        'payment_method_id' => $reusablePaymentMethodId,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            // Save the payment method ID on the subscription metadata for reference
            $subscription->update([
                'stripe_metadata' => array_merge($subscription->stripe_metadata ?? [], [
                    'payment_method_id' => $reusablePaymentMethodId,
                    'setup_intent_id' => $setupIntent['id'],
                    'setup_completed_at' => now()->toDateTimeString(),
                ]),
            ]);

            Log::info('Payment method confirmed for subscription', [
                'subscription_id' => $subscription->id,
                'payment_method_id' => $reusablePaymentMethodId,
                'setup_intent_id' => $setupIntent['id'],
                'free_trial_end_date' => $subscription->free_trial_end_date,
            ]);

            // For a free trial subscription we may still need to force the Stripe status to remain trialing
            if (!is_null($subscription->free_trial_end_date)) {
                try {
                    \Stripe\Stripe::setApiKey(config('services.stripe.secret'));
                    $stripeSubscription = StripeSubscription::retrieve($subscription->stripe_subscription_id);

                    if ($stripeSubscription && $stripeSubscription->status === 'incomplete') {
                        // Update the subscription with the default payment method and re-affirm trial_end.
                        // This secures the PM for when the trial ends and Stripe needs to charge.
                        // Do NOT call $invoice->pay() here — paying the $0 trial invoice with a real
                        // payment method causes Stripe to skip 'trialing' and go directly to 'active'.
                        // Stripe will auto-finalize the $0 trial invoice after the setup intent succeeds.
                        StripeSubscription::update($subscription->stripe_subscription_id, [
                            'default_payment_method' => $reusablePaymentMethodId,
                            'trial_end'              => $subscription->free_trial_end_date->timestamp,
                            'collection_method'      => 'charge_automatically',
                        ]);

                        Log::info('Updated Stripe trial subscription with default PM and trial_end to enforce trialing', [
                            'stripe_subscription_id' => $subscription->stripe_subscription_id,
                            'status_before'          => 'incomplete',
                            'trial_end'              => $subscription->free_trial_end_date->toDateTimeString(),
                        ]);
                    }
                } catch (\Exception $e) {
                    Log::warning('Could not enforce Stripe subscription trialing after SetupIntent', [
                        'subscription_id' => $subscription->id,
                        'stripe_subscription_id' => $subscription->stripe_subscription_id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            // For non-trial subscriptions, attempt to pay current open invoice immediately
            if (is_null($subscription->free_trial_end_date)) {
                try {
                    $openInvoice = Invoice::where('subscription_id', $subscription->id)
                        ->where('status', 'UNPAID')
                        ->whereNotNull('stripe_invoice_id')
                        ->latest()
                        ->first();

                    if ($openInvoice) {
                        \Stripe\Stripe::setApiKey(config('services.stripe.secret'));

                        $stripeInvoice = StripeApiInvoice::retrieve($openInvoice->stripe_invoice_id);
                        $stripeInvoice->pay([
                            'payment_method' => $reusablePaymentMethodId,
                        ]);

                        Log::info('Triggered Stripe invoice payment after setup intent success', [
                            'subscription_id' => $subscription->id,
                            'invoice_id' => $openInvoice->id,
                            'stripe_invoice_id' => $openInvoice->stripe_invoice_id,
                            'payment_method_id' => $reusablePaymentMethodId,
                        ]);
                    }
                } catch (\Exception $e) {
                    Log::warning('Could not auto-pay invoice after setup intent success', [
                        'subscription_id' => $subscription->id,
                        'setup_intent_id' => $setupIntent['id'],
                        'payment_method_id' => $reusablePaymentMethodId,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            return $this->successMethod();
        } catch (\Exception $e) {
            Log::error('Error processing setup intent succeeded', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->successMethod();
        }
    }

    /**
     * Resolve a reusable SEPA debit payment method created from iDEAL setup.
     */
    private function resolveCustomerSepaPaymentMethod(string $customerId, string $setupIntentId): ?string
    {
        for ($attempt = 1; $attempt <= 4; $attempt++) {
            try {
                $paymentMethods = StripePaymentMethod::all([
                    'customer' => $customerId,
                    'type' => 'sepa_debit',
                    'limit' => 5,
                ]);

                if (!empty($paymentMethods->data)) {
                    $sepaPaymentMethodId = $paymentMethods->data[0]->id;

                    Log::info('Resolved SEPA debit payment method from customer', [
                        'setup_intent_id' => $setupIntentId,
                        'customer_id' => $customerId,
                        'sepa_payment_method_id' => $sepaPaymentMethodId,
                        'attempt' => $attempt,
                    ]);

                    return $sepaPaymentMethodId;
                }
            } catch (\Exception $e) {
                Log::warning('Failed to list customer SEPA payment methods', [
                    'setup_intent_id' => $setupIntentId,
                    'customer_id' => $customerId,
                    'attempt' => $attempt,
                    'error' => $e->getMessage(),
                ]);
            }

            usleep(500000);
        }

        return null;
    }

    /**
     * Handle checkout session completed event
     * This is triggered when a checkout session is successfully completed
     *
     * @param array $payload
     * @return \Symfony\Component\HttpFoundation\Response
     */
    protected function handleCheckoutSessionCompleted(array $payload)
    {
        try {
            $session = $payload['data']['object'];

            Log::info('Stripe Checkout Session Completed', [
                'session_id' => $session['id'],
                'subscription' => $session['subscription'] ?? null,
                'metadata' => $session['metadata'] ?? []
            ]);

            $subscriptionId = $session['metadata']['subscription_id'] ?? null;
            $invoiceId = $session['metadata']['invoice_id'] ?? null;
            $stripeSubscriptionId = $session['subscription'] ?? null;

            // Skip if subscription_id is '0' or invalid
            if ($subscriptionId === '0' || $subscriptionId === 0) {
                $subscriptionId = null;
            }

            DB::transaction(function () use ($session, $subscriptionId, $invoiceId, $stripeSubscriptionId) {
                // Find subscription by ID or by stripe_subscription_id
                $subscription = null;
                if ($subscriptionId) {
                    $subscription = Subscription::find($subscriptionId);
                } elseif ($stripeSubscriptionId) {
                    $subscription = Subscription::where('stripe_subscription_id', $stripeSubscriptionId)->first();
                }

                // If still not found, try to find by invoice's stripe_checkout_session_id
                if (!$subscription && $invoiceId) {
                    $invoice = Invoice::find($invoiceId);
                    if ($invoice && $invoice->subscription_id) {
                        $subscription = Subscription::find($invoice->subscription_id);
                    }
                }

                if ($subscription) {
                    $subscription->update([
                        'stripe_customer_id' => $session['customer'],
                        'stripe_subscription_id' => $stripeSubscriptionId,
                        'stripe_metadata' => [
                            'checkout_session_id' => $session['id'],
                            'payment_status' => $session['payment_status'],
                        ],
                    ]);

                    Log::info('Updated subscription with Stripe data', [
                        'subscription_id' => $subscription->id,
                        'stripe_subscription_id' => $stripeSubscriptionId
                    ]);
                }

                // Update invoice with payment intent
                if ($invoiceId) {
                    $invoice = Invoice::find($invoiceId);
                    if ($invoice) {
                        $invoice->update([
                            'stripe_payment_intent_id' => $session['payment_intent'] ?? null,
                        ]);
                    }
                }
            });

            return $this->successMethod();
        } catch (\Exception $e) {
            Log::error('Error processing checkout session completed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->successMethod();
        }
    }

    /**
     * Handle customer subscription created event
     *
     * @param array $payload
     * @return \Symfony\Component\HttpFoundation\Response
     */
    protected function handleCustomerSubscriptionCreated(array $payload)
    {
        try {
            $stripeSubscription = $payload['data']['object'];

            Log::info('Stripe Subscription Created', [
                'subscription_id' => $stripeSubscription['id'],
                'status' => $stripeSubscription['status'],
                'metadata' => $stripeSubscription['metadata'] ?? []
            ]);

            // Get subscription_id from metadata
            $subscriptionId = $stripeSubscription['metadata']['subscription_id'] ?? null;
            
            // Skip if subscription_id is '0' or invalid
            if ($subscriptionId === '0' || $subscriptionId === 0) {
                $subscriptionId = null;
            }

            // Try to find subscription
            $subscription = null;
            if ($subscriptionId) {
                $subscription = Subscription::find($subscriptionId);
            }
            
            // If not found by ID, try to find by stripe_customer_id and pending status
            if (!$subscription && isset($stripeSubscription['customer'])) {
                $subscription = Subscription::where('stripe_customer_id', $stripeSubscription['customer'])
                    ->where('status', 'PENDING')
                    ->whereNull('stripe_subscription_id')
                    ->first();
            }

            if ($subscription) {
                // Update subscription with stripe_subscription_id and customer_id
                $subscription->update([
                    'stripe_subscription_id' => $stripeSubscription['id'],
                    'stripe_customer_id' => $stripeSubscription['customer'] ?? $subscription->stripe_customer_id,
                ]);
                
                // Update status based on Stripe status
                $this->updateSubscriptionStatus($subscription->id, $stripeSubscription['status']);
                
                Log::info('Updated subscription from Stripe subscription created event', [
                    'subscription_id' => $subscription->id,
                    'stripe_subscription_id' => $stripeSubscription['id'],
                    'status' => $stripeSubscription['status']
                ]);
            } else {
                Log::warning('Could not find subscription for Stripe subscription created event', [
                    'stripe_subscription_id' => $stripeSubscription['id'],
                    'metadata_subscription_id' => $subscriptionId,
                    'customer' => $stripeSubscription['customer'] ?? null
                ]);
            }

            return $this->successMethod();
        } catch (\Exception $e) {
            Log::error('Error processing subscription created', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->successMethod();
        }
    }

    /**
     * Handle customer subscription updated event
     * This handles status changes including trial→active transition when Stripe
     * automatically charges after a trial period ends.
     *
     * @param array $payload
     * @return \Symfony\Component\HttpFoundation\Response
     */
    protected function handleCustomerSubscriptionUpdated(array $payload)
    {
        try {
            $stripeSubscription = $payload['data']['object'];
            $previousAttributes = $payload['data']['previous_attributes'] ?? [];

            Log::info('Stripe Subscription Updated', [
                'subscription_id' => $stripeSubscription['id'],
                'status' => $stripeSubscription['status'],
                'previous_status' => $previousAttributes['status'] ?? null,
                'metadata' => $stripeSubscription['metadata'] ?? []
            ]);

            // Get subscription_id from metadata
            $subscriptionId = $stripeSubscription['metadata']['subscription_id'] ?? null;
            
            // Skip if subscription_id is '0' or invalid
            if ($subscriptionId === '0' || $subscriptionId === 0) {
                $subscriptionId = null;
            }

            // Try to find by metadata ID first, then by stripe_subscription_id
            $subscription = null;
            if ($subscriptionId) {
                $subscription = Subscription::find($subscriptionId);
            }
            
            if (!$subscription) {
                $subscription = Subscription::where('stripe_subscription_id', $stripeSubscription['id'])->first();
            }

            if ($subscription) {
                // Detect trial → active transition (trial ended, Stripe charged successfully)
                $previousStatus = $previousAttributes['status'] ?? null;
                $newStatus = $stripeSubscription['status'];

                if ($previousStatus === 'trialing' && $newStatus === 'active') {
                    Log::info('Trial ended - subscription now active (Stripe charged automatically)', [
                        'subscription_id' => $subscription->id,
                        'stripe_subscription_id' => $stripeSubscription['id'],
                    ]);
                }

                $this->updateSubscriptionStatus($subscription->id, $stripeSubscription['status']);
            } else {
                Log::warning('Subscription not found for update', [
                    'stripe_subscription_id' => $stripeSubscription['id'],
                    'metadata_subscription_id' => $subscriptionId
                ]);
            }

            return $this->successMethod();
        } catch (\Exception $e) {
            Log::error('Error processing subscription updated', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->successMethod();
        }
    }

    /**
     * Handle invoice created event
     * This is triggered when a new invoice is created for a subscription billing period
     *
     * @param array $payload
     * @return \Symfony\Component\HttpFoundation\Response
     */
    protected function handleInvoiceCreated(array $payload)
    {
        try {
            $stripeInvoice = $payload['data']['object'];

            // Get subscription ID from parent structure or direct subscription field
            $stripeSubscriptionId = null;
            if (!empty($stripeInvoice['subscription'])) {
                $stripeSubscriptionId = $stripeInvoice['subscription'];
            } elseif (!empty($stripeInvoice['parent']['subscription_details']['subscription'])) {
                $stripeSubscriptionId = $stripeInvoice['parent']['subscription_details']['subscription'];
            }

            Log::info('Stripe Invoice Created', [
                'stripe_invoice_id' => $stripeInvoice['id'],
                'subscription' => $stripeSubscriptionId,
                'amount' => $stripeInvoice['amount_due'],
                'metadata' => $stripeInvoice['metadata'] ?? []
            ]);

            // Only process if this is a subscription invoice
            if (empty($stripeSubscriptionId)) {
                Log::info('Skipping non-subscription invoice', [
                    'stripe_invoice_id' => $stripeInvoice['id']
                ]);
                return $this->successMethod();
            }

            // Find the subscription with plan relationship
            $subscription = Subscription::with('plan')->where('stripe_subscription_id', $stripeSubscriptionId)->first();

            if (!$subscription) {
                Log::warning('Subscription not found for invoice created', [
                    'stripe_invoice_id' => $stripeInvoice['id'],
                    'stripe_subscription_id' => $stripeSubscriptionId
                ]);
                return $this->successMethod();
            }

            // Check if invoice already exists for this billing period
            $existingInvoice = Invoice::where('subscription_id', $subscription->id)
                // ->whereIn('stripe_invoice_id', [$stripeInvoice['id'],NULL])
                ->where(function($query) use ($stripeInvoice) {
                    $query->where('stripe_invoice_id', $stripeInvoice['id'])
                          ->orWhereNull('stripe_invoice_id');
                })
                ->first();

            if ($existingInvoice) {
                // Calculate amounts (Stripe amounts are in cents)
                $amount = $stripeInvoice['amount_due'] / 100;
                $tax = ($stripeInvoice['tax'] ?? 0) / 100;
                
                // If amount is 0, use the subscription plan price as fallback
                if ($amount == 0 && $subscription->plan && $subscription->plan->price) {
                    $amount = $subscription->plan->price;
                }
                
                $amountWithTax = $amount + $tax;
                
                // Update existing invoice with Stripe data
                $existingInvoice->update([
                    'stripe_invoice_id' => $stripeInvoice['id'],
                    'amount' => $amount,
                    'tax' => $tax,
                    'amount_w_tax' => $amountWithTax,
                    'due_date' => $stripeInvoice['due_date'] ? date('Y-m-d', $stripeInvoice['due_date']) : $existingInvoice->due_date,
                ]);
                
                Log::info('Invoice already exists - updated with Stripe data', [
                    'invoice_id' => $existingInvoice->id,
                    'stripe_invoice_id' => $stripeInvoice['id'],
                    'amount' => $amount,
                    'amount_w_tax' => $amountWithTax
                ]);
                return $this->successMethod();
            }

            // Calculate amounts (Stripe amounts are in cents)
            $amount = $stripeInvoice['amount_due'] / 100;
            $tax = ($stripeInvoice['tax'] ?? 0) / 100;
            
            // If amount is 0, use the subscription plan price as fallback
            if ($amount == 0) {
                if ($subscription->plan && $subscription->plan->price) {
                    $amount = $subscription->plan->price;
                    Log::info('Using plan price for zero-amount invoice', [
                        'stripe_invoice_id' => $stripeInvoice['id'],
                        'plan_price' => $amount
                    ]);
                } else {
                    // Default to 0 if no plan price available
                    $amount = 0;
                    Log::warning('No plan price available for zero-amount invoice', [
                        'stripe_invoice_id' => $stripeInvoice['id'],
                        'subscription_id' => $subscription->id
                    ]);
                }
            }
            
            $amountWithTax = $amount + $tax;

            // Create new invoice for this billing period
            $invoice = Invoice::create([
                'id' => Str::uuid()->toString(),
                'noi' => $this->generateInvoiceNumber(),
                'subscription_id' => $subscription->id,
                'amount' => $amount,
                'tax' => $tax,
                'amount_w_tax' => $amountWithTax,
                'status' => 'UNPAID',
                'issue_date' => now()->toDateString(),
                'due_date' => $stripeInvoice['due_date'] ? date('Y-m-d', $stripeInvoice['due_date']) : now()->addDays(7)->toDateString(),
                'stripe_invoice_id' => $stripeInvoice['id'],
            ]);

            Log::info('Created new invoice for billing period', [
                'invoice_id' => $invoice->id,
                'subscription_id' => $subscription->id,
                'stripe_invoice_id' => $stripeInvoice['id'],
                'amount' => $amount
            ]);

            return $this->successMethod();
        } catch (\Exception $e) {
            Log::error('Error processing invoice created', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->successMethod();
        }
    }

    /**
     * Handle invoice paid event
     * Alternative event to invoice.payment_succeeded
     *
     * @param array $payload
     * @return \Symfony\Component\HttpFoundation\Response
     */
    protected function handleInvoicePaid(array $payload)
    {
        // Use the same logic as handleInvoicePaymentSucceeded
        return $this->handleInvoicePaymentSucceeded($payload);
    }

    /**
     * Handle customer subscription deleted event
     *
     * @param array $payload
     * @return \Symfony\Component\HttpFoundation\Response
     */
    protected function handleCustomerSubscriptionDeleted(array $payload)
    {
        try {
            $stripeSubscription = $payload['data']['object'];
            
            Log::info('Stripe Subscription Deleted', [
                'stripe_subscription_id' => $stripeSubscription['id'],
                'status' => $stripeSubscription['status'],
                'canceled_at' => $stripeSubscription['canceled_at'] ?? null,
                'ended_at' => $stripeSubscription['ended_at'] ?? null,
                'cancellation_reason' => $stripeSubscription['cancellation_details']['reason'] ?? null,
                'metadata' => $stripeSubscription['metadata'] ?? []
            ]);

            // Find subscription by stripe_subscription_id
            $subscription = Subscription::where('stripe_subscription_id', $stripeSubscription['id'])
                ->with('plan')
                ->first();

            if (!$subscription) {
                Log::warning('Subscription not found for deletion', [
                    'stripe_subscription_id' => $stripeSubscription['id'],
                    'metadata' => $stripeSubscription['metadata'] ?? []
                ]);
                return $this->successMethod();
            }

            Log::info('Subscription found for deletion', [
                'subscription_id' => $subscription->id,
                'current_status' => $subscription->status
            ]);

            // Update subscription status to CANCELED
            $subscription->update(['status' => 'CANCELED']);
            
            Log::info('Subscription canceled', [
                'subscription_id' => $subscription->id,
                'stripe_subscription_id' => $stripeSubscription['id']
            ]);

            // Cancel any unpaid invoices for this subscription
            $unpaidInvoices = Invoice::where('subscription_id', $subscription->id)
                ->where('status', 'UNPAID')
                ->get();

            foreach ($unpaidInvoices as $invoice) {
                $invoice->update(['status' => 'CANCELED']);
                Log::info('Canceled unpaid invoice', [
                    'invoice_id' => $invoice->id,
                    'subscription_id' => $subscription->id
                ]);
            }

            return $this->successMethod();
        } catch (\Exception $e) {
            Log::error('Error processing subscription deleted', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->successMethod();
        }
    }

    /**
     * Handle invoice payment succeeded event
     * This is triggered when an invoice payment is successful
     *
     * @param array $payload
     * @return \Symfony\Component\HttpFoundation\Response
     */
    protected function handleInvoicePaymentSucceeded(array $payload)
    {
        try {
            $stripeInvoice = $payload['data']['object'];

            Log::info('Stripe Invoice Payment Succeeded', [
                'invoice_id' => $stripeInvoice['id'],
                'amount_paid' => $stripeInvoice['amount_paid'],
                'metadata' => $stripeInvoice['metadata'] ?? [],
                'subscription' => $stripeInvoice['subscription'] ?? null,
                'customer' => $stripeInvoice['customer'] ?? null,
                'payment_intent' => $stripeInvoice['payment_intent'] ?? null
            ]);

            // Get invoice_id from metadata
            $invoiceId = $stripeInvoice['metadata']['invoice_id'] ?? null;

            // Strategy 0: direct lookup by Stripe invoice id (most reliable)
            if (!$invoiceId && !empty($stripeInvoice['id'])) {
                $invoice = Invoice::where('stripe_invoice_id', $stripeInvoice['id'])->first();
                if ($invoice) {
                    $invoiceId = $invoice->id;
                    Log::info('Found invoice by stripe_invoice_id lookup', [
                        'invoice_id' => $invoiceId,
                        'stripe_invoice_id' => $stripeInvoice['id']
                    ]);
                }
            }

            // If no invoice_id in metadata, try multiple fallback strategies
            if (!$invoiceId) {
                // Strategy 1: Find by subscription
                if (!empty($stripeInvoice['subscription'])) {
                    $subscription = Subscription::where('stripe_subscription_id', $stripeInvoice['subscription'])->first();
                    if ($subscription) {
                        $invoice = Invoice::where('subscription_id', $subscription->id)
                            ->where('status', 'UNPAID')
                            ->first();
                        if ($invoice) {
                            $invoiceId = $invoice->id;
                            Log::info('Found invoice by subscription lookup', [
                                'invoice_id' => $invoiceId,
                                'stripe_invoice_id' => $stripeInvoice['id']
                            ]);
                        }
                    }
                }

                // Strategy 2: Find by payment_intent that was stored earlier
                if (!$invoiceId && !empty($stripeInvoice['payment_intent'])) {
                    $invoice = Invoice::where('stripe_payment_intent_id', $stripeInvoice['payment_intent'])
                        ->where('status', 'UNPAID')
                        ->first();
                    if ($invoice) {
                        $invoiceId = $invoice->id;
                        Log::info('Found invoice by payment_intent lookup', [
                            'invoice_id' => $invoiceId,
                            'stripe_invoice_id' => $stripeInvoice['id']
                        ]);
                    }
                }

                // Strategy 3: Find by customer - get the most recent unpaid invoice (could be PENDING or ACTIVE subscription)
                if (!$invoiceId && !empty($stripeInvoice['customer'])) {
                    $subscription = Subscription::where('stripe_customer_id', $stripeInvoice['customer'])
                        ->whereIn('status', ['PENDING', 'ACTIVE','CANCELED'])
                        ->orderBy('created_at', 'desc')
                        ->first();
                    if ($subscription) {
                        $invoice = Invoice::where('subscription_id', $subscription->id)
                            ->where('status', 'UNPAID')
                            ->orderBy('created_at', 'desc')
                            ->first();
                        if ($invoice) {
                            $invoiceId = $invoice->id;
                            Log::info('Found invoice by customer lookup', [
                                'invoice_id' => $invoiceId,
                                'stripe_invoice_id' => $stripeInvoice['id']
                            ]);
                        }
                    }
                }
            }

            if ($invoiceId) {
                $this->processInvoicePaymentSuccess($invoiceId, $stripeInvoice);
            } else {
                Log::warning('Could not find invoice after trying all strategies', [
                    'stripe_invoice_id' => $stripeInvoice['id'],
                    'stripe_subscription_id' => $stripeInvoice['subscription'] ?? null,
                    'stripe_customer_id' => $stripeInvoice['customer'] ?? null,
                    'payment_intent' => $stripeInvoice['payment_intent'] ?? null
                ]);
            }

            return $this->successMethod();
        } catch (\Exception $e) {
            Log::error('Error processing invoice payment succeeded', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->successMethod();
        }
    }

    /**
     * Handle invoice_payment.paid event
     * Stripe sends this as an invoice payment object that references invoice id.
     *
     * @param array $payload
     * @return \Symfony\Component\HttpFoundation\Response
     */
    protected function handleInvoicePaymentPaid(array $payload)
    {
        try {
            $invoicePayment = $payload['data']['object'];
            $stripeInvoiceId = $invoicePayment['invoice'] ?? null;

            Log::info('Stripe Invoice Payment Paid', [
                'invoice_payment_id' => $invoicePayment['id'] ?? null,
                'stripe_invoice_id' => $stripeInvoiceId,
                'amount_paid' => $invoicePayment['amount_paid'] ?? null,
                'payment' => $invoicePayment['payment'] ?? null,
            ]);

            if (!$stripeInvoiceId) {
                Log::warning('invoice_payment.paid missing invoice reference', [
                    'invoice_payment_id' => $invoicePayment['id'] ?? null,
                ]);
                return $this->successMethod();
            }

            $invoice = Invoice::where('stripe_invoice_id', $stripeInvoiceId)->first();

            if (!$invoice) {
                Log::warning('Could not find local invoice by stripe_invoice_id for invoice_payment.paid', [
                    'stripe_invoice_id' => $stripeInvoiceId,
                    'invoice_payment_id' => $invoicePayment['id'] ?? null,
                ]);
                return $this->successMethod();
            }

            $paymentData = [
                'id' => $invoicePayment['payment']['payment_intent']
                    ?? $invoicePayment['payment']['id']
                    ?? $invoicePayment['id']
                    ?? $stripeInvoiceId,
                'amount' => $invoicePayment['amount_paid'] ?? null,
                'currency' => $invoicePayment['currency'] ?? null,
                'status' => 'paid',
            ];

            $this->processPaymentSuccess($invoice->id, $paymentData);

            return $this->successMethod();
        } catch (\Exception $e) {
            Log::error('Error processing invoice_payment.paid', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->successMethod();
        }
    }

    /**
     * Handle invoice payment failed event
     *
     * @param array $payload
     * @return \Symfony\Component\HttpFoundation\Response
     */
    protected function handleInvoicePaymentFailed(array $payload)
    {
        try {
            $stripeInvoice = $payload['data']['object'];

            Log::warning('Stripe Invoice Payment Failed', [
                'invoice_id' => $stripeInvoice['id'],
                'metadata' => $stripeInvoice['metadata'] ?? []
            ]);

            // Get invoice_id from metadata
            $invoiceId = $stripeInvoice['metadata']['invoice_id'] ?? null;

            if ($invoiceId) {
                $invoice = Invoice::find($invoiceId);

                if ($invoice) {
                    // Optionally update status or log the failure
                    Log::error('Invoice payment failed', [
                        'invoice_id' => $invoiceId,
                        'stripe_invoice_id' => $stripeInvoice['id']
                    ]);
                    $subscription = $invoice->subscription;
                    if ($subscription) {
                        if($subscription->status == 'ACTIVE'){
                            // Downgrade to PENDING on payment failure
                            $subscription->update(['status' => 'EXPIRED']);
                            Log::info('Subscription set to EXPIRED due to payment failure', [
                                'subscription_id' => $subscription->id,
                                'invoice_id' => $invoiceId
                            ]);
                            $invoice->update(['status' => 'UNPAID']);
                        }
                    }
                    // You might want to send notification to user here
                }
            }

            return $this->successMethod();
        } catch (\Exception $e) {
            Log::error('Error processing invoice payment failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->successMethod();
        }
    }

    /**
     * Process successful payment and create payment record
     *
     * @param string $invoiceId
     * @param array $paymentData
     * @return void
     */
    protected function processPaymentSuccess(string $invoiceId, array $paymentData): void
    {
        DB::transaction(function () use ($invoiceId, $paymentData) {
            $invoice = Invoice::find($invoiceId);

            if (!$invoice) {
                Log::warning('Invoice not found', ['invoice_id' => $invoiceId]);
                return;
            }

            // Check if payment already exists
            $existingPayment = Payment::where('invoice_id', $invoiceId)
                ->whereDate('payment_date', now()->toDateString())
                ->first();

            if ($existingPayment) {
                Log::info('Payment already recorded', ['invoice_id' => $invoiceId]);
                return;
            }

            // Create payment record
            $payment = Payment::create([
                'id' => Str::uuid()->toString(),
                'nop' => $this->generatePaymentNumber(),
                'invoice_id' => $invoiceId,
                'amount' => $invoice->amount,
                'tax' => $invoice->tax ?? 0,
                'amount_w_tax' => $invoice->amount_w_tax,
                'method' => 'STRIPE',
                'payment_date' => now()->toDateString(),
            ]);

            // Update invoice status to PAID
            $invoice->update(['status' => 'PAID']);

            // Update subscription status to ACTIVE if PENDING and recalculate dates
            if ($invoice->subscription && $invoice->subscription->status === 'PENDING') {
                $newSubscription = $invoice->subscription;
                
                // Activate subscription and update dates based on payment date
                $this->_subscriptionService->activateSubscription($newSubscription->id, now());
                
                // Reload subscription to get updated data
                $newSubscription = $newSubscription->fresh();
                
                // Cancel all other active/pending subscriptions for this user
                $this->cancelPreviousSubscriptions($newSubscription);
            }

            // Log payment gateway callback
            PaymentGatewayCallback::create([
                'payment_id' => $payment->id,
                'gateway_name' => 'stripe',
                'gateway_transaction_id' => $paymentData['id'] ?? null,
                'raw_data' => $paymentData,
                'status_code' => 200,
                'is_proceed' => true,
                'proceed_at' => now(),
                'created_at' => now(),
            ]);

            Log::info('Payment processed successfully', [
                'payment_id' => $payment->id,
                'invoice_id' => $invoiceId
            ]);
        });
    }

    /**
     * Process successful invoice payment from Stripe
     *
     * @param string $invoiceId
     * @param array $stripeInvoice
     * @return void
     */
    protected function processInvoicePaymentSuccess(string $invoiceId, array $stripeInvoice): void
    {
        $paymentData = [
            'id' => $stripeInvoice['payment_intent'] ?? $stripeInvoice['charge'] ?? $stripeInvoice['id'],
            'amount' => $stripeInvoice['amount_paid'],
            'currency' => $stripeInvoice['currency'],
            'status' => $stripeInvoice['status'],
        ];

        $this->processPaymentSuccess($invoiceId, $paymentData);
    }

    /**
     * Update subscription status based on Stripe subscription status
     *
     * @param string $subscriptionId
     * @param string $stripeStatus
     * @return void
     */
    protected function updateSubscriptionStatus(string $subscriptionId, string $stripeStatus): void
    {
        $subscription = Subscription::find($subscriptionId);

        if (!$subscription) {
            Log::warning('Subscription not found', ['subscription_id' => $subscriptionId]);
            return;
        }

        // Map Stripe status to our status
        $statusMap = [
            'active' => 'ACTIVE',
            'trialing' => 'ACTIVE',
            'past_due' => 'ACTIVE', // Keep active but might need attention
            'canceled' => 'CANCELED',
            'unpaid' => 'PENDING',
            'incomplete' => 'PENDING',
            'incomplete_expired' => 'EXPIRED',
        ];

        $newStatus = $statusMap[$stripeStatus] ?? null;

        // If the subscription has an active free trial and Stripe reports incomplete,
        // promote it locally to ACTIVE while the setup intent is still being confirmed.
        if ($stripeStatus === 'incomplete' && $subscription->free_trial_end_date && now()->lt($subscription->free_trial_end_date)) {
            $newStatus = 'ACTIVE';
        }

        if ($newStatus && $subscription->status !== $newStatus) {
            $subscription->update(['status' => $newStatus]);

            Log::info('Subscription status updated', [
                'subscription_id' => $subscriptionId,
                'old_status' => $subscription->status,
                'new_status' => $newStatus,
                'stripe_status' => $stripeStatus
            ]);
        }
    }

    /**
     * Cancel all previous active/pending subscriptions for the user
     *
     * @param Subscription $newSubscription
     * @return void
     */
    protected function cancelPreviousSubscriptions(Subscription $newSubscription): void
    {
        try {
            // Find all other ACTIVE or PENDING subscriptions for this user
            $previousSubscriptions = Subscription::where('user_id', $newSubscription->user_id)
                ->where('id', '!=', $newSubscription->id)
                ->whereIn('status', ['ACTIVE', 'PENDING'])
                ->get();

            if ($previousSubscriptions->isEmpty()) {
                return;
            }

            Log::info('Found previous subscriptions to cancel', [
                'user_id' => $newSubscription->user_id,
                'new_subscription_id' => $newSubscription->id,
                'previous_count' => $previousSubscriptions->count()
            ]);

            foreach ($previousSubscriptions as $oldSubscription) {
                // Cancel on Stripe if it has a Stripe subscription ID
                if ($oldSubscription->stripe_subscription_id) {
                    try {
                        \Stripe\Stripe::setApiKey(config('services.stripe.secret'));
                        $stripeSubscription = \Stripe\Subscription::retrieve($oldSubscription->stripe_subscription_id);
                        $stripeSubscription->cancel();
                        
                        Log::info('Cancelled subscription on Stripe', [
                            'subscription_id' => $oldSubscription->id,
                            'stripe_subscription_id' => $oldSubscription->stripe_subscription_id
                        ]);
                    } catch (\Exception $e) {
                        Log::warning('Failed to cancel subscription on Stripe', [
                            'subscription_id' => $oldSubscription->id,
                            'stripe_subscription_id' => $oldSubscription->stripe_subscription_id,
                            'error' => $e->getMessage()
                        ]);
                        // Continue to cancel locally even if Stripe cancellation fails
                    }
                }

                // Update local subscription status to CANCELED
                $oldSubscription->update(['status' => 'CANCELED']);
                
                // Cancel associated invoices
                Invoice::where('subscription_id', $oldSubscription->id)
                    ->whereIn('status', ['UNPAID', 'PAID'])
                    ->update(['status' => 'CANCELED']);
                
                Log::info('Previous subscription cancelled', [
                    'old_subscription_id' => $oldSubscription->id,
                    'old_plan_id' => $oldSubscription->plan_id,
                    'new_subscription_id' => $newSubscription->id,
                    'new_plan_id' => $newSubscription->plan_id,
                    'user_id' => $newSubscription->user_id
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Error cancelling previous subscriptions', [
                'new_subscription_id' => $newSubscription->id,
                'user_id' => $newSubscription->user_id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Generate unique payment number
     *
     * @return string
     */
    protected function generatePaymentNumber(): string
    {
        $prefix = 'PAY';
        $date = now()->format('Ymd');
        $random = strtoupper(Str::random(6));

        return "{$prefix}-{$date}-{$random}";
    }

    /**
     * Generate unique invoice number
     *
     * @return string
     */
    protected function generateInvoiceNumber(): string
    {
        $prefix = 'INV';
        $date = now()->format('Ymd');
        $random = strtoupper(Str::random(6));

        return "{$prefix}-{$date}-{$random}";
    }

    /**
     * Log webhook to database
     *
     * @param Request $request
     * @return void
     */
    protected function logWebhook(Request $request): void
    {
        try {
            WebhookLog::create([
                'id' => Str::uuid()->toString(),
                'gateway_name' => 'stripe',
                'endpoint' => $request->path(),
                'request_header' => json_encode($request->headers->all()),
                'request_body' => $request->getContent(),
                'response_status' => 200,
                'response_body' => null,
                'created_at' => now(),
            ]);
        } catch (\Exception $e) {
            Log::error('Error logging webhook', [
                'error' => $e->getMessage()
            ]);
        }
    }
}
