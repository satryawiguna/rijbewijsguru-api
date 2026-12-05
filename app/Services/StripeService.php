<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Contracts\IStripeService;
use Illuminate\Support\Facades\Log;
use Stripe\Stripe;
use Stripe\Customer;
use Stripe\Checkout\Session;
use Stripe\Subscription as StripeSubscription;
use Stripe\Price;
use Stripe\Product;
use Stripe\PaymentIntent;
use Stripe\PaymentMethod;
use Stripe\SetupIntent;
use Stripe\TaxRate;
use Stripe\Invoice as StripeInvoice;

class StripeService implements IStripeService
{
    public function __construct()
    {
        Stripe::setApiKey(config('services.stripe.secret'));
    }

    /**
     * Get configured payment methods from config
     *
     * @return array
     */
    protected function getPaymentMethods(): array
    {
        $methods = config('services.stripe.payment_methods', 'sepa_debit,ideal');
        
        // If it's already an array, return it
        if (is_array($methods)) {
            return $methods;
        }
        
        // Convert comma-separated string to array and trim whitespace
        return array_map('trim', explode(',', $methods));
    }

    /**
     * Create or retrieve Stripe customer
     *
     * @param User $user
     * @param array $metadata
     * @return string Stripe customer ID
     */
    public function createOrGetCustomer(User $user, array $metadata = []): string
    {
        try {
            // Prepare customer data with billing details from database
            $customerData = [
                'email' => $user->email,
                'metadata' => array_merge([
                    'user_id' => $user->id,
                ], $metadata),
            ];

            // Add name from profile if available
            if ($user->profile) {
                if (isset($user->profile->first_name) && isset($user->profile->last_name)) {
                    $customerData['name'] = $user->profile->first_name . ' ' . $user->profile->last_name;
                } elseif (isset($user->profile->kvk)) {
                    $customerData['name'] = $user->profile->kvk;
                }
            }

            // Check if user already has existing subscriptions with Stripe customer ID
            $existingSubscription = Subscription::where('user_id', $user->id)
                ->whereNotNull('stripe_customer_id')
                ->first();

            if ($existingSubscription && $existingSubscription->stripe_customer_id) {
                // Update existing Stripe customer with latest billing details
                try {
                    $customer = Customer::update(
                        $existingSubscription->stripe_customer_id,
                        $customerData
                    );
                    
                    Log::info('Updated existing Stripe customer with latest billing details', [
                        'user_id' => $user->id,
                        'stripe_customer_id' => $existingSubscription->stripe_customer_id,
                        'email' => $customerData['email'],
                        'name' => $customerData['name'] ?? null,
                    ]);
                } catch (\Exception $updateError) {
                    // If update fails, log but continue - the customer still exists
                    Log::warning('Failed to update Stripe customer, continuing with existing', [
                        'user_id' => $user->id,
                        'stripe_customer_id' => $existingSubscription->stripe_customer_id,
                        'error' => $updateError->getMessage()
                    ]);
                }
                
                return $existingSubscription->stripe_customer_id;
            }

            // Create new Stripe customer
            $customer = Customer::create($customerData);

            Log::info('Created new Stripe customer', [
                'user_id' => $user->id,
                'stripe_customer_id' => $customer->id,
                'email' => $customerData['email'],
                'name' => $customerData['name'] ?? null,
            ]);

            return $customer->id;
        } catch (\Exception $e) {
            Log::error('Error creating Stripe customer', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            throw new \RuntimeException('Failed to create Stripe customer: ' . $e->getMessage());
        }
    }

    /**
     * Build dynamic payment redirect URL based on plan type and locale
     *
     * @param string $pathTemplate Template path with {locale} and {scope} placeholders
     * @param Plan $plan The plan to determine scope (member for B2C, partner for B2B)
     * @return string Complete URL with locale and scope replaced
     */
    private function buildPaymentRedirectUrl(string $pathTemplate, Plan $plan): string
    {
        $locale = app()->getLocale();
        $scope = $plan->type === 'B2B' ? 'partner' : 'member';
        
        $path = str_replace(
            ['{locale}', '{scope}'],
            [$locale, $scope],
            $pathTemplate
        );
        
        return config('app.frontend_url') . $path;
    }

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
    public function createCheckoutSession(User $user, Plan $plan, Subscription $subscription, string $invoiceId, ?string $paymentMethod = null): array
    {
        try {
            // Create or get Stripe customer
            $customerId = $this->createOrGetCustomer($user, [
                'plan_id' => $plan->id,
                'plan_name' => $plan->name,
            ]);

            // Create or get Stripe Price for recurring subscription
            $priceId = $this->createOrGetPrice($plan);

            // Build dynamic redirect URLs based on plan type and locale
            $successUrl = $this->buildPaymentRedirectUrl(
                config('app.frontend_payment_success_path'),
                $plan
            ) . '?session_id={CHECKOUT_SESSION_ID}';
            
            $cancelUrl = $this->buildPaymentRedirectUrl(
                config('app.frontend_payment_cancel_path'),
                $plan
            );
            
            // Determine payment methods to use
            $paymentMethods = $paymentMethod ? [$paymentMethod] : $this->getPaymentMethods();
            
            // Prepare checkout session parameters
            $sessionParams = [
                'customer' => $customerId,
                'payment_method_types' => $paymentMethods,
                
                'mode' => 'subscription',
                'line_items' => [[
                    'price' => $priceId,
                    'quantity' => 1,
                ]],
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
                'metadata' => [
                    'subscription_id' => $subscription->id,
                    'invoice_id' => $invoiceId,
                    'user_id' => $user->id,
                    'plan_id' => $plan->id,
                ],
                'subscription_data' => [
                    'metadata' => [
                        'subscription_id' => $subscription->id,
                        'user_id' => $user->id,
                        'plan_id' => $plan->id,
                    ],
                ],
                'customer_update' => [
                    'name' => 'auto',
                    'address' => 'auto',
                ],
                'payment_method_options' => [
                    'sepa_debit' => [
                        'mandate_options' => [],
                    ],
                    'card' => [
                        'setup_future_usage' => null, // Disables saving cards
                    ],
                ],
            ];

            $session = Session::create($sessionParams);

            Log::info('Created Stripe checkout session', [
                'session_id' => $session->id,
                'subscription_id' => $subscription->id,
                'invoice_id' => $invoiceId,
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
                'plan_type' => $plan->type,
                'locale' => app()->getLocale(),
            ]);

            return [
                'session_id' => $session->id,
                'checkout_url' => $session->url,
            ];
        } catch (\Exception $e) {
            Log::error('Error creating Stripe checkout session', [
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw new \RuntimeException('Failed to create Stripe checkout session: ' . $e->getMessage());
        }
    }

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
    public function createPaymentIntent(User $user, Plan $plan, Subscription $subscription, string $invoiceId, string $paymentMethod, ?string $paymentMethodId = null): array
    {
        try {
            // Create or get Stripe customer
            $customerId = $this->createOrGetCustomer($user, [
                'plan_id' => $plan->id,
                'plan_name' => $plan->name,
            ]);

            // Configure payment method based on type
            // B2C plans: one-time payment (no setup_future_usage)
            // B2B plans: recurring payment (with setup_future_usage for mandate)
            $isB2B = $plan->type === 'B2B';

            // Calculate amount in cents
            // For B2B: Use existing Stripe Price to ensure consistent pricing
            // For B2C: Use base price with exclusive tax
            if ($isB2B) {
                // B2B: Retrieve amount from existing Stripe Price
                $priceId = $this->createOrGetPrice($plan);
                $priceObject = Price::retrieve($priceId);
                $amount = $priceObject->unit_amount;

                Log::info('Using Stripe Price for B2B payment intent', [
                    'price_id' => $priceId,
                    'amount' => $amount,
                    'plan_id' => $plan->id,
                ]);
            } else {
                // B2C: resolve the authoritative price from the Stripe product/price stored in plan->stripe_price_id
                $resolvedPrice = $this->resolvePrice($plan, preferRecurring: false);
                $amount = (int) $resolvedPrice->unit_amount;

                Log::info('Using B2C Stripe price for payment intent', [
                    'stripe_price_id'    => $plan->stripe_price_id,
                    'resolved_price_id'  => $resolvedPrice->id,
                    'amount_cents'       => $amount,
                    'plan_id'            => $plan->id,
                ]);
            }

            // Prepare Payment Intent parameters
            $paymentIntentParams = [
                'amount' => $amount,
                'currency' => 'eur',
                'customer' => $customerId,
                'metadata' => [
                    'subscription_id' => $subscription->id,
                    'invoice_id' => $invoiceId,
                    'user_id' => $user->id,
                    'plan_id' => $plan->id,
                    'plan_name' => $plan->name,
                ],
                'description' => "Subscription payment for {$plan->name}",
            ];
            
            switch ($paymentMethod) {
                case 'card':
                    // For card payments, payment method must be provided
                    if (!$paymentMethodId) {
                        throw new \InvalidArgumentException('Payment method ID is required for card payments');
                    }
                    $paymentIntentParams['payment_method'] = $paymentMethodId;
                    $paymentIntentParams['payment_method_types'] = ['card'];
                    $paymentIntentParams['confirm'] = false; // Frontend will confirm with Stripe.js
                    // Only setup future usage for B2B recurring payments
                    if ($isB2B) {
                        $paymentIntentParams['setup_future_usage'] = 'off_session';
                    }
                    break;

                case 'sepa_debit':
                    // SEPA requires mandate collection (provided during confirmation on frontend)
                    $paymentIntentParams['payment_method_types'] = ['sepa_debit'];
                    if ($paymentMethodId) {
                        $paymentIntentParams['payment_method'] = $paymentMethodId;
                    }
                    // Note: mandate_data will be provided when frontend confirms the payment
                    // with confirmSepaDebitPayment()
                    // Only setup future usage for B2B recurring payments
                    if ($isB2B) {
                        $paymentIntentParams['setup_future_usage'] = 'off_session';
                    }
                    break;

                case 'ideal':
                    // iDEAL payment - return_url will be provided during confirmation on frontend
                    $paymentIntentParams['payment_method_types'] = ['ideal'];
                    if ($paymentMethodId) {
                        $paymentIntentParams['payment_method'] = $paymentMethodId;
                    }
                    // Note: return_url will be provided when frontend confirms the payment
                    // with confirmIdealPayment()
                    // Only setup future usage for B2B recurring payments
                    if ($isB2B) {
                        $paymentIntentParams['setup_future_usage'] = 'off_session';
                    }
                    break;

                default:
                    throw new \InvalidArgumentException("Unsupported payment method: {$paymentMethod}");
            }

            // Create the Payment Intent
            $paymentIntent = PaymentIntent::create($paymentIntentParams);

            Log::info('Created Stripe Payment Intent', [
                'payment_intent_id' => $paymentIntent->id,
                'subscription_id' => $subscription->id,
                'invoice_id' => $invoiceId,
                'payment_method' => $paymentMethod,
                'amount' => $amount,
                'status' => $paymentIntent->status,
            ]);

            return [
                'payment_intent_id' => $paymentIntent->id,
                'client_secret' => $paymentIntent->client_secret,
                'status' => $paymentIntent->status,
                'payment_method' => $paymentMethod,
            ];
        } catch (\Exception $e) {
            Log::error('Error creating Stripe Payment Intent', [
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'payment_method' => $paymentMethod,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw new \RuntimeException('Failed to create Stripe Payment Intent: ' . $e->getMessage());
        }
    }

    /**
     * Create Stripe subscription with a free trial period using native trial_period_days.
     * Stripe creates a subscription in 'trialing' status and automatically charges when the trial ends.
     * Returns a pending_setup_intent client_secret for frontend to confirm payment method collection.
     *
     * @param User $user
     * @param Plan $plan
     * @param Subscription $subscription
     * @param string $paymentMethod Payment method type (card, sepa_debit, ideal)
     * @param string|null $paymentMethodId Pre-created payment method ID (required for card)
     * @return array ['stripe_subscription_id' => string, 'client_secret' => string, 'status' => string]
     */
    public function createTrialSubscription(User $user, Plan $plan, Subscription $subscription, string $paymentMethod, ?string $paymentMethodId = null): array
    {
        try {
            // Create or get Stripe customer
            $customerId = $this->createOrGetCustomer($user, [
                'plan_id' => $plan->id,
                'plan_name' => $plan->name,
            ]);

            // Store customer ID on subscription
            $subscription->update(['stripe_customer_id' => $customerId]);

            // Create or get Stripe Price for recurring subscription
            $priceId = $this->createOrGetPrice($plan);

            // NOTE: Do NOT pre-attach the payment method to the customer or set it as
            // default_payment_method on the subscription before creation.
            // When a PM is already available on the customer + subscription, Stripe processes
            // the $0 trial invoice immediately and can skip to 'active', bypassing 'trialing'.
            // Instead, we let Stripe create a pending_setup_intent. The frontend confirms it
            // using the client_secret we return, and Stripe then transitions to 'trialing'.
            // The handleSetupIntentSucceeded webhook then attaches the PM for future billing.

            // Determine payment method types for the subscription.
            // iDEAL cannot be used in subscription payment_settings (charge_automatically).
            // For iDEAL users, set 'sepa_debit' on the subscription — after iDEAL authorization,
            // Stripe creates a sepa_debit mandate for recurring charges.
            // We'll update the pending_setup_intent after creation to also accept 'ideal'.
            $isIdeal = $paymentMethod === 'ideal';
            $subscriptionPaymentMethods = $isIdeal ? ['sepa_debit'] : [$paymentMethod];

            // Build subscription params with native trial
            // Use default_incomplete so Stripe keeps the subscription in 'trialing' status
            // until the trial period ends, then charges and transitions to 'active'.
            // 'allow_incomplete' can cause Stripe to skip trialing and go directly to 'active'
            // when a payment method is already attached.
            Log::info('Trial subscription plan debug', [
                'plan_id' => $plan->id,
                'plan_name' => $plan->name,
                'free_trial_duration' => $plan->free_trial_duration,
                'has_free_trial' => $plan->free_trial_duration > 0,
                'trial_end_timestamp' => $plan->free_trial_duration > 0 ? now()->addDays($plan->free_trial_duration)->timestamp : null,
                'trial_end_date' => $plan->free_trial_duration > 0 ? now()->addDays($plan->free_trial_duration)->toDateTimeString() : null,
            ]);

            $subscriptionParams = [
                'customer' => $customerId,
                'items' => [
                    ['price' => $priceId],
                ],
                'trial_end' => $plan->free_trial_duration > 0 ? now()->addDays($plan->free_trial_duration)->timestamp : null,
                'payment_behavior' => 'default_incomplete',
                'collection_method' => 'charge_automatically',
                'payment_settings' => [
                    'payment_method_types' => $subscriptionPaymentMethods,
                    'save_default_payment_method' => 'on_subscription',
                ],
                'metadata' => [
                    'subscription_id' => $subscription->id,
                    'user_id' => $user->id,
                    'plan_id' => $plan->id,
                    'plan_name' => $plan->name,
                    'free_trial' => 'true',
                ],
                'expand' => ['pending_setup_intent', 'latest_invoice'],
            ];

            $taxRateId = $this->createOrGetTaxRateId();
            if ($taxRateId) {
                $subscriptionParams['default_tax_rates'] = [$taxRateId];
            }

            // Do NOT set default_payment_method here — it would cause Stripe to
            // immediately collect payment and potentially skip 'trialing'.
            // The PM will be set by handleSetupIntentSucceeded after the user
            // confirms the pending_setup_intent on the frontend.

            $stripeSubscription = StripeSubscription::create($subscriptionParams);

            // For iDEAL: the subscription was created with sepa_debit only, but the
            // pending_setup_intent needs to accept 'ideal' so the frontend can call
            // confirmIdealSetup(). Update the setup intent's payment_method_types.
            if ($isIdeal && $stripeSubscription->pending_setup_intent) {
                try {
                    SetupIntent::update($stripeSubscription->pending_setup_intent->id, [
                        'payment_method_types' => ['ideal', 'sepa_debit'],
                    ]);

                    // Re-retrieve to get updated client_secret
                    $updatedSetupIntent = SetupIntent::retrieve($stripeSubscription->pending_setup_intent->id);
                    $stripeSubscription->pending_setup_intent = $updatedSetupIntent;

                    Log::info('Updated pending setup intent to accept iDEAL', [
                        'setup_intent_id' => $updatedSetupIntent->id,
                        'payment_method_types' => ['ideal', 'sepa_debit'],
                    ]);
                } catch (\Exception $e) {
                    Log::warning('Could not update setup intent for iDEAL', [
                        'setup_intent_id' => $stripeSubscription->pending_setup_intent->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            // Get the pending setup intent client secret for frontend confirmation
            $clientSecret = null;
            $setupIntentId = null;

            if ($stripeSubscription->pending_setup_intent) {
                $clientSecret = $stripeSubscription->pending_setup_intent->client_secret;
                $setupIntentId = $stripeSubscription->pending_setup_intent->id;

                // If a paymentMethodId was already created by the frontend, pre-fill it
                // on the setup intent so the frontend can confirm without re-entering details.
                // We do NOT confirm it server-side — the frontend must confirm to ensure
                // Stripe goes through the proper incomplete → trialing flow.
                if ($paymentMethodId && !$isIdeal) {
                    try {
                        SetupIntent::update($setupIntentId, [
                            'payment_method' => $paymentMethodId,
                        ]);
                        Log::info('Pre-filled payment method on pending setup intent', [
                            'setup_intent_id' => $setupIntentId,
                            'payment_method_id' => $paymentMethodId,
                        ]);
                    } catch (\Exception $e) {
                        Log::warning('Could not pre-fill payment method on setup intent', [
                            'setup_intent_id' => $setupIntentId,
                            'payment_method_id' => $paymentMethodId,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            }

            Log::info('Created Stripe trial subscription', [
                'stripe_subscription_id' => $stripeSubscription->id,
                'subscription_id' => $subscription->id,
                'status' => $stripeSubscription->status,
                'trial_end' => $stripeSubscription->trial_end,
                'setup_intent_id' => $setupIntentId,
                'payment_method' => $paymentMethod,
                'trial_days' => $plan->free_trial_duration,
            ]);

            return [
                'stripe_subscription_id' => $stripeSubscription->id,
                'client_secret' => $clientSecret,
                'setup_intent_id' => $setupIntentId,
                'status' => $stripeSubscription->status,
                'payment_method' => $paymentMethod,
                'trial_end' => $stripeSubscription->trial_end,
            ];
        } catch (\Exception $e) {
            Log::error('Error creating Stripe trial subscription', [
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'payment_method' => $paymentMethod,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw new \RuntimeException('Failed to create Stripe trial subscription: ' . $e->getMessage());
        }
    }

    /**
     * Create Stripe trial subscription without a payment method.
     * Stripe creates a pending_setup_intent so the customer can add a payment method later
     * (e.g. via the repay invoice endpoint).
     *
     * @param User $user
     * @param Plan $plan
     * @param Subscription $subscription
     * @return array ['stripe_subscription_id' => string, 'client_secret' => string|null, 'setup_intent_id' => string|null, 'status' => string, 'trial_end' => int|null]
     */
    public function createTrialSubscriptionWithoutPayment(User $user, Plan $plan, Subscription $subscription): array
    {
        try {
            // Create or get Stripe customer
            $customerId = $this->createOrGetCustomer($user, [
                'plan_id' => $plan->id,
                'plan_name' => $plan->name,
            ]);

            // Store customer ID on subscription
            $subscription->update(['stripe_customer_id' => $customerId]);

            // Resolve the Stripe Price for recurring billing
            $priceId = $this->createOrGetPrice($plan);

            // Use all configured payment methods so the setup intent can accept any PM type
            $configuredMethods = $this->getPaymentMethods();
            // Filter out 'ideal' at subscription level — ideal converts to sepa_debit after setup
            $subscriptionPaymentMethods = array_values(
                array_filter($configuredMethods, fn ($m) => $m !== 'ideal')
            );
            // Ensure sepa_debit is present (needed for iDEAL → SEPA conversion)
            if (!in_array('sepa_debit', $subscriptionPaymentMethods)) {
                $subscriptionPaymentMethods[] = 'sepa_debit';
            }

            Log::info('Creating trial subscription without payment method', [
                'plan_id' => $plan->id,
                'plan_name' => $plan->name,
                'free_trial_duration' => $plan->free_trial_duration,
                'trial_end' => $plan->free_trial_duration > 0 ? now()->addDays($plan->free_trial_duration)->toDateTimeString() : null,
            ]);

            $subscriptionParams = [
                'customer' => $customerId,
                'items' => [
                    ['price' => $priceId],
                ],
                'trial_end' => $plan->free_trial_duration > 0 ? now()->addDays($plan->free_trial_duration)->timestamp : null,
                'payment_behavior' => 'default_incomplete',
                'collection_method' => 'charge_automatically',
                'payment_settings' => [
                    'payment_method_types' => $subscriptionPaymentMethods,
                    'save_default_payment_method' => 'on_subscription',
                ],
                'metadata' => [
                    'subscription_id' => $subscription->id,
                    'user_id' => $user->id,
                    'plan_id' => $plan->id,
                    'plan_name' => $plan->name,
                    'free_trial' => 'true',
                    'no_payment_method' => 'true',
                ],
                'expand' => ['pending_setup_intent', 'latest_invoice'],
            ];

            $taxRateId = $this->createOrGetTaxRateId();
            if ($taxRateId) {
                $subscriptionParams['default_tax_rates'] = [$taxRateId];
            }

            // No default_payment_method — customer will add one later via repay endpoint
            $stripeSubscription = StripeSubscription::create($subscriptionParams);

            // Update pending_setup_intent to accept all payment method types (card, sepa_debit, ideal)
            // so the customer can confirm any PM type later
            if ($stripeSubscription->pending_setup_intent) {
                try {
                    $allPaymentMethods = array_unique(array_merge($subscriptionPaymentMethods, ['ideal']));
                    SetupIntent::update($stripeSubscription->pending_setup_intent->id, [
                        'payment_method_types' => array_values($allPaymentMethods),
                    ]);

                    $updatedSetupIntent = SetupIntent::retrieve($stripeSubscription->pending_setup_intent->id);
                    $stripeSubscription->pending_setup_intent = $updatedSetupIntent;

                    Log::info('Updated pending setup intent to accept all payment methods', [
                        'setup_intent_id' => $updatedSetupIntent->id,
                        'payment_method_types' => array_values($allPaymentMethods),
                    ]);
                } catch (\Exception $e) {
                    Log::warning('Could not update setup intent payment method types', [
                        'setup_intent_id' => $stripeSubscription->pending_setup_intent->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            $clientSecret = null;
            $setupIntentId = null;

            if ($stripeSubscription->pending_setup_intent) {
                $clientSecret = $stripeSubscription->pending_setup_intent->client_secret;
                $setupIntentId = $stripeSubscription->pending_setup_intent->id;
            }

            Log::info('Created Stripe trial subscription without payment method', [
                'stripe_subscription_id' => $stripeSubscription->id,
                'subscription_id' => $subscription->id,
                'status' => $stripeSubscription->status,
                'trial_end' => $stripeSubscription->trial_end,
                'setup_intent_id' => $setupIntentId,
            ]);

            return [
                'stripe_subscription_id' => $stripeSubscription->id,
                'client_secret' => $clientSecret,
                'setup_intent_id' => $setupIntentId,
                'status' => $stripeSubscription->status,
                'trial_end' => $stripeSubscription->trial_end,
            ];
        } catch (\Exception $e) {
            Log::error('Error creating Stripe trial subscription without payment method', [
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw new \RuntimeException('Failed to create Stripe trial subscription without payment method: ' . $e->getMessage());
        }
    }

    /**
     * Resolve a Stripe Price from either a Price ID (price_...) or a Product ID (prod_...)
     * stored in plan->stripe_price_id.
     *
     * For product IDs, lists active EUR prices for the product and selects the best candidate:
     *   - preferRecurring=true  (B2B): prefers recurring prices, falls back to one-time
     *   - preferRecurring=false (B2C): prefers one-time prices, falls back to recurring
     * When multiple candidates exist, the one whose unit_amount is closest to plan->base_price is chosen.
     *
     * @param Plan $plan
     * @param bool $preferRecurring
     * @return \Stripe\Price
     */
    protected function resolvePrice(Plan $plan, bool $preferRecurring): \Stripe\Price
    {
        $stripeId = $plan->stripe_price_id;

        if (empty($stripeId)) {
            throw new \InvalidArgumentException(
                "plan [{$plan->id}] is missing stripe_price_id. Please configure a Stripe Price ID (price_...) or Product ID (prod_...)."
            );
        }

        // Direct Price ID
        if (str_starts_with($stripeId, 'price_')) {
            $price = Price::retrieve($stripeId);
            if (!$price || empty($price->id)) {
                throw new \RuntimeException("Stripe price [{$stripeId}] could not be retrieved.");
            }
            return $price;
        }

        // Product ID — list active EUR prices for this product
        if (str_starts_with($stripeId, 'prod_')) {
            $prices = Price::all([
                'product'  => $stripeId,
                'active'   => true,
                'currency' => 'eur',
                'limit'    => 100,
            ]);

            if (empty($prices->data)) {
                throw new \RuntimeException(
                    "No active EUR prices found for Stripe product [{$stripeId}]. Please create a Price for this product in the Stripe dashboard."
                );
            }

            $recurring = array_values(array_filter($prices->data, fn ($p) => !empty($p->recurring)));
            $oneTime   = array_values(array_filter($prices->data, fn ($p) => empty($p->recurring)));

            // Choose candidate pool based on preference
            $candidates = $preferRecurring
                ? ($recurring ?: $oneTime)   // B2B: recurring first, fall back to one-time
                : ($oneTime   ?: $recurring); // B2C: one-time first, fall back to recurring

            if (empty($candidates)) {
                throw new \RuntimeException(
                    "No suitable EUR prices found for Stripe product [{$stripeId}] (preferRecurring=" . ($preferRecurring ? 'true' : 'false') . ")."
                );
            }

            // When multiple candidates, pick the one closest to plan->base_price
            if (count($candidates) > 1) {
                $expectedCents = (int) round($plan->base_price * 100);
                usort($candidates, fn ($a, $b) => abs($a->unit_amount - $expectedCents) <=> abs($b->unit_amount - $expectedCents));
            }

            $selected = $candidates[0];

            // Warn when the resolved amount materially differs from plan base_price
            $expectedCents = (int) round($plan->base_price * 100);
            if (abs($selected->unit_amount - $expectedCents) > 1) {
                Log::warning('Resolved Stripe price unit_amount differs from plan base_price', [
                    'plan_id'         => $plan->id,
                    'product_id'      => $stripeId,
                    'selected_price'  => $selected->id,
                    'unit_amount'     => $selected->unit_amount,
                    'plan_base_price' => $plan->base_price,
                    'expected_cents'  => $expectedCents,
                ]);
            }

            return $selected;
        }

        throw new \InvalidArgumentException(
            "stripe_price_id [{$stripeId}] on plan [{$plan->id}] must start with 'price_' or 'prod_'."
        );
    }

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
    public function resolveB2cPriceAmount(Plan $plan): int
    {
        try {
            $price = $this->resolvePrice($plan, preferRecurring: false);

            Log::info('Resolved B2C Stripe price', [
                'plan_id'          => $plan->id,
                'stripe_price_id'  => $plan->stripe_price_id,
                'resolved_price_id' => $price->id,
                'unit_amount'      => $price->unit_amount,
                'currency'         => $price->currency,
            ]);

            return (int) $price->unit_amount;
        } catch (\Exception $e) {
            Log::error('Failed to resolve B2C Stripe price amount', [
                'plan_id'         => $plan->id,
                'stripe_price_id' => $plan->stripe_price_id,
                'error'           => $e->getMessage(),
            ]);
            throw new \RuntimeException('Failed to resolve B2C Stripe price amount: ' . $e->getMessage());
        }
    }

    /**
     * Create or get Stripe Price for recurring subscription
     *
     * @param Plan $plan
     * @return string Stripe Price ID
     */
    protected function createOrGetPrice(Plan $plan): string
    {
        try {
            if (empty($plan->stripe_price_id)) {
                throw new \InvalidArgumentException('Missing stripe_price_id on plan. Please configure an existing Stripe Price ID (price_...) or Product ID (prod_...).');
            }

            $price = $this->resolvePrice($plan, preferRecurring: true);

            return $price->id;
        } catch (\Exception $e) {
            Log::error('Error resolving Stripe price', [
                'plan_id'         => $plan->id,
                'stripe_price_id' => $plan->stripe_price_id,
                'error'           => $e->getMessage(),
            ]);
            throw new \RuntimeException('Failed to resolve Stripe price: ' . $e->getMessage());
        }
    }

    /**
     * Resolve Stripe TaxRate ID based on configured STRIPE_TAX_RATE.
     * Uses exclusive tax and creates the tax rate if it does not exist.
     */
    protected function createOrGetTaxRateId(): ?string
    {
        $configuredTaxRate = config('services.stripe.tax_rate');

        if ($configuredTaxRate === null || $configuredTaxRate === '') {
            return null;
        }

        $percentage = $this->normalizeTaxRatePercentage($configuredTaxRate);

        try {
            $taxRates = TaxRate::all(['active' => true, 'limit' => 100]);

            foreach ($taxRates->data as $taxRate) {
                if (
                    (float) $taxRate->percentage === (float) $percentage
                    && (bool) $taxRate->inclusive === false
                    && ($taxRate->jurisdiction ?? null) === 'NL'
                ) {
                    return $taxRate->id;
                }
            }

            $taxRate = TaxRate::create([
                'display_name' => 'VAT',
                'description' => 'Configured via STRIPE_TAX_RATE',
                'percentage' => $percentage,
                'inclusive' => false,
                'jurisdiction' => 'NL',
            ]);

            Log::info('Created Stripe tax rate', [
                'tax_rate_id' => $taxRate->id,
                'percentage' => $percentage,
                'inclusive' => false,
            ]);

            return $taxRate->id;
        } catch (\Exception $e) {
            Log::error('Error resolving Stripe tax rate', [
                'configured_tax_rate' => $configuredTaxRate,
                'normalized_percentage' => $percentage,
                'error' => $e->getMessage(),
            ]);

            throw new \RuntimeException('Failed to resolve Stripe tax rate: ' . $e->getMessage());
        }
    }

    /**
     * Normalize env tax rate value into Stripe percentage format.
     * Example: 0.21 -> 21, 21 -> 21
     */
    protected function normalizeTaxRatePercentage($configuredTaxRate): float
    {
        if (!is_numeric($configuredTaxRate)) {
            throw new \InvalidArgumentException('STRIPE_TAX_RATE must be numeric.');
        }

        $value = (float) $configuredTaxRate;

        if ($value < 0) {
            throw new \InvalidArgumentException('STRIPE_TAX_RATE must be zero or positive.');
        }

        if ($value > 0 && $value < 1) {
            $value *= 100;
        }

        return round($value, 4);
    }

    /**
     * Create or get Stripe Product
     *
     * @param Plan $plan
     * @return string Stripe Product ID
     */
    protected function createOrGetProduct(Plan $plan): string
    {
        try {
            // Try to find existing product by metadata
            $products = Product::all(['limit' => 100]);
            
            foreach ($products->data as $product) {
                if (isset($product->metadata['plan_id']) && $product->metadata['plan_id'] == $plan->id) {
                    return $product->id;
                }
            }

            // Create new product if not found
            $productData = [
                'name' => $plan->name,
                'description' => $plan->description ?? 'Subscription plan',
                'metadata' => [
                    'plan_id' => $plan->id,
                    'plan_type' => $plan->type,
                    'slot' => $plan->slot,
                ],
            ];

            $product = Product::create($productData);

            Log::info('Created Stripe product', [
                'product_id' => $product->id,
                'plan_id' => $plan->id
            ]);

            return $product->id;
        } catch (\Exception $e) {
            Log::error('Error creating Stripe product', [
                'plan_id' => $plan->id,
                'error' => $e->getMessage()
            ]);
            throw new \RuntimeException('Failed to create Stripe product: ' . $e->getMessage());
        }
    }

    /**
     * Get billing interval from plan duration
     *
     * @param Plan $plan
     * @return array ['interval' => string, 'interval_count' => int]
     */
    protected function getPlanInterval(Plan $plan): array
    {
        $duration = $plan->duration ?? '1 month';
        
        // Normalize the duration string
        $duration = strtolower(trim($duration));
        
        // Parse the duration string (e.g., "30 days", "1 month", "1 year", "7 days")
        if (preg_match('/(\d+)\s*(day|days|week|weeks|month|months|year|years)/i', $duration, $matches)) {
            $amount = (int) $matches[1];
            $unit = strtolower($matches[2]);
            
            // Normalize unit to singular form for Stripe
            $stripeUnit = rtrim($unit, 's'); // Remove trailing 's' if present
            
            // Stripe supports: day, week, month, year
            switch ($stripeUnit) {
                case 'day':
                case 'week':
                case 'month':
                case 'year':
                    return [
                        'interval' => $stripeUnit,
                        'interval_count' => $amount
                    ];
                default:
                    // Default to month if unit is not recognized
                    return ['interval' => 'month', 'interval_count' => 1];
            }
        }
        
        // Default to 1 month if parsing fails
        Log::warning('Failed to parse plan duration for Stripe, defaulting to 1 month', ['duration' => $duration]);
        return ['interval' => 'month', 'interval_count' => 1];
    }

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
    public function createSubscription(User $user, Plan $plan, Subscription $subscription, string $paymentMethod, ?string $paymentMethodId = null): array
    {
        try {
            $customerId = $this->createOrGetCustomer($user, [
                'plan_id' => $plan->id,
                'plan_name' => $plan->name,
            ]);

            $subscription->update(['stripe_customer_id' => $customerId]);

            $priceId = $this->createOrGetPrice($plan);

            $isIdeal = $paymentMethod === 'ideal';
            $subscriptionPaymentMethods = $isIdeal ? ['sepa_debit'] : [$paymentMethod];

            $subscriptionData = [
                'customer' => $customerId,
                'items' => [
                    ['price' => $priceId],
                ],
                'payment_behavior' => 'default_incomplete',
                'payment_settings' => [
                    'payment_method_types' => $subscriptionPaymentMethods,
                    'save_default_payment_method' => 'on_subscription',
                ],
                'metadata' => [
                    'subscription_id' => $subscription->id,
                    'user_id' => $subscription->user_id,
                    'plan_id' => $plan->id,
                ],
                'expand' => ['latest_invoice.payment_intent', 'pending_setup_intent'],
            ];

            $taxRateId = $this->createOrGetTaxRateId();
            if ($taxRateId) {
                $subscriptionData['default_tax_rates'] = [$taxRateId];
            }

            if ($paymentMethodId) {
                $subscriptionData['default_payment_method'] = $paymentMethodId;
            }

            $stripeSubscription = StripeSubscription::create($subscriptionData);

            if ($isIdeal && $stripeSubscription->pending_setup_intent) {
                try {
                    SetupIntent::update($stripeSubscription->pending_setup_intent->id, [
                        'payment_method_types' => ['ideal', 'sepa_debit'],
                    ]);

                    $updatedSetupIntent = SetupIntent::retrieve($stripeSubscription->pending_setup_intent->id);
                    $stripeSubscription->pending_setup_intent = $updatedSetupIntent;
                } catch (\Exception $e) {
                    Log::warning('Could not update setup intent for iDEAL on recurring subscription', [
                        'setup_intent_id' => $stripeSubscription->pending_setup_intent->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            $latestInvoice = $stripeSubscription->latest_invoice;

            if (is_string($latestInvoice) && !empty($latestInvoice)) {
                $latestInvoice = StripeInvoice::retrieve($latestInvoice, ['expand' => ['payment_intent', 'confirmation_secret']]);
            } elseif (is_object($latestInvoice) && isset($latestInvoice->id)) {
                $latestInvoice = StripeInvoice::retrieve($latestInvoice->id, ['expand' => ['payment_intent', 'confirmation_secret']]);
            }

            $paymentIntent = is_object($latestInvoice) ? ($latestInvoice->payment_intent ?? null) : null;
            if (is_string($paymentIntent) && !empty($paymentIntent)) {
                $paymentIntent = PaymentIntent::retrieve($paymentIntent);
            }

            $setupIntent = $stripeSubscription->pending_setup_intent ?? null;
            if (is_string($setupIntent) && !empty($setupIntent)) {
                $setupIntent = SetupIntent::retrieve($setupIntent);
            }

            if (!$paymentIntent && !$setupIntent) {
                $reloadedSubscription = StripeSubscription::retrieve($stripeSubscription->id, [
                    'expand' => ['latest_invoice.payment_intent', 'pending_setup_intent'],
                ]);

                $latestInvoice = $reloadedSubscription->latest_invoice ?? $latestInvoice;
                if (is_string($latestInvoice) && !empty($latestInvoice)) {
                    $latestInvoice = StripeInvoice::retrieve($latestInvoice, ['expand' => ['payment_intent', 'confirmation_secret']]);
                }

                $paymentIntent = is_object($latestInvoice) ? ($latestInvoice->payment_intent ?? null) : null;
                if (is_string($paymentIntent) && !empty($paymentIntent)) {
                    $paymentIntent = PaymentIntent::retrieve($paymentIntent);
                }

                $setupIntent = $reloadedSubscription->pending_setup_intent ?? null;
                if (is_string($setupIntent) && !empty($setupIntent)) {
                    $setupIntent = SetupIntent::retrieve($setupIntent);
                }
            }

            if (!$paymentIntent && !$setupIntent && $paymentMethod === 'ideal') {
                $setupIntent = SetupIntent::create([
                    'customer' => $customerId,
                    'usage' => 'off_session',
                    'payment_method_types' => ['ideal', 'sepa_debit'],
                    'metadata' => [
                        'subscription_id' => $subscription->id,
                        'user_id' => $user->id,
                        'plan_id' => $plan->id,
                        'fallback' => 'b2b_non_trial_subscription',
                    ],
                ]);

                Log::info('Created fallback setup intent for non-trial iDEAL subscription', [
                    'stripe_subscription_id' => $stripeSubscription->id,
                    'setup_intent_id' => $setupIntent->id,
                    'subscription_id' => $subscription->id,
                ]);
            }

            $invoiceConfirmationSecret = is_object($latestInvoice)
                ? ($latestInvoice->confirmation_secret->client_secret ?? null)
                : null;

            $resolvedClientSecret = $paymentIntent->client_secret
                ?? $setupIntent->client_secret
                ?? $invoiceConfirmationSecret;

            if (!$resolvedClientSecret) {
                Log::warning('Stripe subscription created without resolvable client secret', [
                    'stripe_subscription_id' => $stripeSubscription->id,
                    'latest_invoice_id' => is_object($latestInvoice) ? ($latestInvoice->id ?? null) : $latestInvoice,
                    'payment_intent_id' => $paymentIntent->id ?? null,
                    'setup_intent_id' => $setupIntent->id ?? null,
                    'invoice_confirmation_secret_present' => !empty($invoiceConfirmationSecret),
                    'plan_id' => $plan->id,
                    'user_id' => $user->id,
                    'payment_method' => $paymentMethod,
                ]);
            }

            Log::info('Created Stripe subscription', [
                'stripe_subscription_id' => $stripeSubscription->id,
                'subscription_id' => $subscription->id,
                'payment_intent_id' => $paymentIntent->id ?? null,
                'setup_intent_id' => $setupIntent->id ?? null,
            ]);

            return [
                'stripe_subscription_id' => $stripeSubscription->id,
                'status' => $stripeSubscription->status,
                'current_period_start' => $stripeSubscription->current_period_start,
                'current_period_end' => $stripeSubscription->current_period_end,
                'latest_invoice' => $stripeSubscription->latest_invoice,
                'payment_intent_id' => $paymentIntent->id ?? null,
                'client_secret' => $resolvedClientSecret,
                'setup_intent_id' => $setupIntent->id ?? null,
                'payment_method' => $paymentMethod,
            ];
        } catch (\Exception $e) {
            Log::error('Error creating Stripe subscription', [
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'error' => $e->getMessage()
            ]);
            throw new \RuntimeException('Failed to create Stripe subscription: ' . $e->getMessage());
        }
    }

    /**
     * Cancel Stripe subscription
     *
     * @param string $stripeSubscriptionId
     * @return bool
     */
    public function cancelSubscription(string $stripeSubscriptionId): bool
    {
        try {
            $subscription = StripeSubscription::retrieve($stripeSubscriptionId);
            $subscription->cancel();

            Log::info('Canceled Stripe subscription', [
                'stripe_subscription_id' => $stripeSubscriptionId
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Error canceling Stripe subscription', [
                'stripe_subscription_id' => $stripeSubscriptionId,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Retrieve Stripe subscription
     *
     * @param string $stripeSubscriptionId
     * @return array|null
     */
    public function retrieveSubscription(string $stripeSubscriptionId): ?array
    {
        try {
            $subscription = StripeSubscription::retrieve($stripeSubscriptionId);

            return [
                'id' => $subscription->id,
                'status' => $subscription->status,
                'current_period_start' => $subscription->current_period_start,
                'current_period_end' => $subscription->current_period_end,
                'cancel_at_period_end' => $subscription->cancel_at_period_end,
            ];
        } catch (\Exception $e) {
            Log::error('Error retrieving Stripe subscription', [
                'stripe_subscription_id' => $stripeSubscriptionId,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }
}
