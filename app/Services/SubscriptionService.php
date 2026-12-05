<?php

namespace App\Services;

use App\Http\Requests\B2BSubscribeWithoutPaymentRequest;
use App\Http\Requests\SubscribeRequest;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Repositories\Contracts\IPlanRepository;
use App\Repositories\Contracts\ISubscriptionRepository;
use App\Repositories\Contracts\IUserRepository;
use App\Repositories\Contracts\IProfileRepository;
use App\Repositories\Contracts\IInvoiceRepository;
use App\Services\Contracts\ISubscriptionService;
use App\Services\Contracts\IStripeService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SubscriptionService implements ISubscriptionService
{
    protected IPlanRepository $_planRepository;
    protected ISubscriptionRepository $_subscriptionRepository;
    protected IUserRepository $_userRepository;
    protected IProfileRepository $_profileRepository;
    protected IInvoiceRepository $_invoiceRepository;
    protected IStripeService $_stripeService;

    public function __construct(
        IPlanRepository $planRepository,
        ISubscriptionRepository $subscriptionRepository,
        IUserRepository $userRepository,
        IProfileRepository $profileRepository,
        IInvoiceRepository $invoiceRepository,
        IStripeService $stripeService
    ) {
        $this->_planRepository = $planRepository;
        $this->_subscriptionRepository = $subscriptionRepository;
        $this->_userRepository = $userRepository;
        $this->_profileRepository = $profileRepository;
        $this->_invoiceRepository = $invoiceRepository;
        $this->_stripeService = $stripeService;
    }

public function createSubscription(string $userId, string $planId): Subscription
{
    $plan = $this->_planRepository->findById($planId);        if (!$plan) {
            throw new \InvalidArgumentException('Plan not found');
        }

        $endDate = $this->calculateEndDate(now(), $plan->duration);

        return $this->_subscriptionRepository->create([
            'id' => Str::uuid(),
            'user_id' => $userId,
            'plan_id' => $plan->id,
            'total_slot' => $plan->slot,
            'status' => 'ACTIVE',
            'start_date' => now(),
            'end_date' => $endDate,
        ]);
    }

    public function getUserSubscriptions(string $userId)
    {
        return $this->_subscriptionRepository->findByUserId($userId);
    }

    public function subscribe(SubscribeRequest $request): array
    {
        return DB::transaction(function () use ($request) {
            // Get the plan
            $plan = $this->_planRepository->findById($request->plan_id);
            
            if (!$plan) {
                throw new \InvalidArgumentException('Plan not found.');
            }

            // Check if user exists, if not create one
            $user = $this->_userRepository->findByEmail($request->email);
            
            if (!$user) {
                $user = $this->createUser($request, $plan);
                $this->assignUserRole($user, $plan);
            }

            // Check for existing subscription
            $existingSubscription = $this->_subscriptionRepository->findByUserAndPlan($user->id, $plan->id);
            
            if ($existingSubscription) {
                // Only handle existing subscription if it's PENDING or ACTIVE
                if ($existingSubscription->status === 'PENDING') {
                    return $this->handleExistingSubscription($existingSubscription, $user, $plan);
                } elseif ($existingSubscription->status === 'ACTIVE') {
                    throw new \InvalidArgumentException('User already has an active subscription for this plan.');
                }
                // For other statuses (EXPIRED, CANCELLED, etc.), continue to create new subscription
            }

            // Create new subscription flow
            return $this->createNewSubscription($request, $user, $plan);
        });
    }

    private function createUser(SubscribeRequest $request, Plan $plan): User
    {
        $userData = [
            'id' => Str::uuid()->toString(),
            'email' => $request->email,
            'is_enable' => true,
            'email_verified_at' => null, // All users start unverified
        ];

        if ($plan->type === 'B2B') {
            // B2B: Create user with password, will be verified via email link
            $userData['password'] = Hash::make($request->password);
        } else {
            // B2C: Create user without password (students don't need password)
            // Email will be auto-verified on first successful OTP login
            $userData['password'] = null;
        }

        return $this->_userRepository->create($userData);
    }

    private function assignUserRole(User $user, Plan $plan): void
    {
        if ($plan->type === 'B2B') {
            $user->assignRole('partner');
        } else {
            $user->assignRole('student');
        }
    }

    private function handleExistingSubscription(Subscription $existingSubscription, User $user, Plan $plan): array
    {
        // This method is only called for PENDING subscriptions
        // Return existing subscription details
        $existingInvoice = $this->_invoiceRepository->findBySubscriptionId($existingSubscription->id);
        $profile = $this->_profileRepository->findByUserId($user->id);
        
        $hasStripeReference = $existingInvoice && (
            !empty($existingInvoice->stripe_payment_intent_id)
            || !empty($existingInvoice->payment_gateway_metadata['payment_intent_id'] ?? null)
            || !empty($existingInvoice->payment_gateway_metadata['setup_intent_id'] ?? null)
            || !empty($existingInvoice->payment_gateway_metadata['stripe_subscription_id'] ?? null)
        );

        // If invoice doesn't have Stripe payment metadata yet, create one
        if ($existingInvoice && !$existingInvoice->payment_url && !$hasStripeReference) {
            try {
                // Get payment method from request context
                $paymentMethod = request()->input('payment_method');
                $paymentMethodId = request()->input('payment_method_id');
                
                if (!$paymentMethod) {
                    throw new \InvalidArgumentException('Payment method is required');
                }
                
                if ($plan->type === 'B2B') {
                    $stripeSubscription = $this->_stripeService->createSubscription(
                        $user,
                        $plan,
                        $existingSubscription,
                        $paymentMethod,
                        $paymentMethodId
                    );

                    $this->_subscriptionRepository->update($existingSubscription->id, [
                        'stripe_subscription_id' => $stripeSubscription['stripe_subscription_id'],
                    ]);

                    $this->_invoiceRepository->update($existingInvoice->id, [
                        'stripe_payment_intent_id' => $stripeSubscription['payment_intent_id'] ?? null,
                        'payment_url' => null,
                        'payment_gateway_metadata' => [
                            'stripe_subscription_id' => $stripeSubscription['stripe_subscription_id'],
                            'payment_intent_id' => $stripeSubscription['payment_intent_id'] ?? null,
                            'setup_intent_id' => $stripeSubscription['setup_intent_id'] ?? null,
                            'client_secret' => $stripeSubscription['client_secret'] ?? null,
                            'payment_method' => $stripeSubscription['payment_method'] ?? $paymentMethod,
                            'status' => $stripeSubscription['status'],
                            'created_at' => now()->toDateTimeString(),
                        ],
                    ]);
                } else {
                    $paymentIntent = $this->_stripeService->createPaymentIntent(
                        $user,
                        $plan,
                        $existingSubscription,
                        $existingInvoice->id,
                        $paymentMethod,
                        $paymentMethodId
                    );

                    $this->_invoiceRepository->update($existingInvoice->id, [
                        'stripe_payment_intent_id' => $paymentIntent['payment_intent_id'],
                        'payment_url' => null,
                        'payment_gateway_metadata' => [
                            'payment_intent_id' => $paymentIntent['payment_intent_id'],
                            'client_secret' => $paymentIntent['client_secret'],
                            'payment_method' => $paymentIntent['payment_method'],
                            'status' => $paymentIntent['status'],
                            'created_at' => now()->toDateTimeString(),
                        ],
                    ]);
                }
                
                $existingInvoice = $this->_invoiceRepository->findById($existingInvoice->id);
            } catch (\Exception $e) {
                Log::error('Failed to create Stripe payment flow for existing subscription', [
                    'subscription_id' => $existingSubscription->id,
                    'error' => $e->getMessage()
                ]);
                throw $e;
            }
        }
        
        // For B2C (students), email will be auto-verified on OTP login
        // For B2B (partners), send verification email if not verified
        if (is_null($user->email_verified_at) && $plan->type === 'B2B') {
            event(new Registered($user));
        }
        
        return $this->formatResponse($user, $plan, $existingSubscription, $existingInvoice, $profile);
    }

    private function createNewSubscription(SubscribeRequest $request, User $user, Plan $plan): array
    {
        // Create or update profile
        $profile = $this->createOrUpdateProfile($request, $user, $plan);

        $isB2B = $plan->type === 'B2B';

        // Determine if this is a free trial subscription (B2B only)
        $isFreeTrial = $isB2B && $plan->hasFreeTrial() && !$this->userHasUsedFreeTrial($user->id, $plan->id);

        // Create subscription
        $subscriptionId = Str::uuid()->toString();
        
        $subscriptionData = [
            'id' => $subscriptionId,
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'total_slot' => $plan->slot,
            'price' => $plan->base_price,
            'start_date' => now(),
        ];

        if ($isB2B && $isFreeTrial) {
            // Free trial: activate immediately locally; Stripe keeps the subscription
            // in 'trialing' status on its side (via default_incomplete payment_behavior)
            // and auto-charges when the trial ends, transitioning Stripe to 'active'.
            $freeTrialEndDate = now()->addDays($plan->free_trial_duration);
            $endDate = $this->calculateEndDate($freeTrialEndDate, $plan->duration);

            $subscriptionData['status'] = 'ACTIVE';
            $subscriptionData['free_trial_end_date'] = $freeTrialEndDate;
            $subscriptionData['end_date'] = $endDate;
        } else {
            // Normal flow: PENDING until payment succeeds
            $endDate = $this->calculateEndDate(now(), $plan->duration);
            $subscriptionData['status'] = 'PENDING';
            $subscriptionData['end_date'] = $endDate;
        }

        $subscription = $this->_subscriptionRepository->create($subscriptionData);

        // Create invoice (for free trial it stays UNPAID until Stripe auto-charges after trial ends)
        $invoice = $this->createInvoice($subscriptionId, $plan, $isB2B && $isFreeTrial);

        if ($isB2B && $isFreeTrial) {
            // Free trial flow: create Stripe subscription with trial_period_days
            // Stripe handles billing automatically when the trial ends via webhooks
            try {
                $trialResult = $this->_stripeService->createTrialSubscription(
                    $user,
                    $plan,
                    $subscription,
                    $request->payment_method,
                    $request->payment_method_id
                );

                // Store Stripe subscription ID on our subscription
                $this->_subscriptionRepository->update($subscription->id, [
                    'stripe_subscription_id' => $trialResult['stripe_subscription_id'],
                ]);

                // Update invoice with trial subscription details
                $this->_invoiceRepository->update($invoice->id, [
                    'payment_url' => null,
                    'payment_gateway_metadata' => [
                        'stripe_subscription_id' => $trialResult['stripe_subscription_id'],
                        'setup_intent_id' => $trialResult['setup_intent_id'],
                        'client_secret' => $trialResult['client_secret'],
                        'payment_method' => $trialResult['payment_method'],
                        'status' => $trialResult['status'],
                        'free_trial' => true,
                        'free_trial_end_date' => $subscription->free_trial_end_date->toDateTimeString(),
                        'trial_end' => $trialResult['trial_end'],
                        'created_at' => now()->toDateTimeString(),
                    ],
                ]);

                // Reload invoice and subscription to get updated data
                $invoice = $this->_invoiceRepository->findById($invoice->id);
                $subscription = $this->_subscriptionRepository->findById($subscription->id);
            } catch (\Exception $e) {
                Log::error('Failed to create Stripe trial subscription', [
                    'subscription_id' => $subscriptionId,
                    'error' => $e->getMessage()
                ]);
                throw $e;
            }
        } elseif ($isB2B) {
            // B2B non-trial: always create Stripe recurring subscription
            try {
                $stripeSubscription = $this->_stripeService->createSubscription(
                    $user,
                    $plan,
                    $subscription,
                    $request->payment_method,
                    $request->payment_method_id
                );

                $this->_subscriptionRepository->update($subscription->id, [
                    'stripe_subscription_id' => $stripeSubscription['stripe_subscription_id'],
                ]);

                $this->_invoiceRepository->update($invoice->id, [
                    'stripe_payment_intent_id' => $stripeSubscription['payment_intent_id'] ?? null,
                    'payment_url' => null,
                    'payment_gateway_metadata' => [
                        'stripe_subscription_id' => $stripeSubscription['stripe_subscription_id'],
                        'payment_intent_id' => $stripeSubscription['payment_intent_id'] ?? null,
                        'setup_intent_id' => $stripeSubscription['setup_intent_id'] ?? null,
                        'client_secret' => $stripeSubscription['client_secret'] ?? null,
                        'payment_method' => $stripeSubscription['payment_method'] ?? $request->payment_method,
                        'status' => $stripeSubscription['status'],
                        'created_at' => now()->toDateTimeString(),
                    ],
                ]);

                $invoice = $this->_invoiceRepository->findById($invoice->id);
                $subscription = $this->_subscriptionRepository->findById($subscription->id);
            } catch (\Exception $e) {
                Log::error('Failed to create Stripe subscription for B2B plan', [
                    'subscription_id' => $subscriptionId,
                    'error' => $e->getMessage()
                ]);
                throw $e;
            }
        } else {
            // B2C flow: always create one-time Payment Intent
            try {
                $paymentIntent = $this->_stripeService->createPaymentIntent(
                    $user, 
                    $plan, 
                    $subscription, 
                    $invoice->id,
                    $request->payment_method,
                    $request->payment_method_id
                );
                
                // Update invoice with Stripe Payment Intent details
                $this->_invoiceRepository->update($invoice->id, [
                    'stripe_payment_intent_id' => $paymentIntent['payment_intent_id'],
                    'payment_url' => null,
                    'payment_gateway_metadata' => [
                        'payment_intent_id' => $paymentIntent['payment_intent_id'],
                        'client_secret' => $paymentIntent['client_secret'],
                        'payment_method' => $paymentIntent['payment_method'],
                        'status' => $paymentIntent['status'],
                        'created_at' => now()->toDateTimeString(),
                    ],
                ]);
                
                // Reload invoice to get updated data
                $invoice = $this->_invoiceRepository->findById($invoice->id);
            } catch (\Exception $e) {
                Log::error('Failed to create Stripe Payment Intent', [
                    'subscription_id' => $subscriptionId,
                    'error' => $e->getMessage()
                ]);
                throw $e;
            }
        }

        // For B2C (students), email will be auto-verified on OTP login
        // For B2B (partners), send verification email if not verified
        if (is_null($user->email_verified_at) && $plan->type === 'B2B') {
            event(new Registered($user));
        }

        return $this->formatResponse($user, $plan, $subscription, $invoice, $profile);
    }

    private function createOrUpdateProfile(\Illuminate\Foundation\Http\FormRequest $request, User $user, Plan $plan)
    {
        $profile = $this->_profileRepository->findByUserId($user->id);
        
        if ($plan->type === 'B2B') {
            $profileData = [
                'partner_name' => $request->partner_name,
                'kvk' => $request->kvk,
                'phone_number' => $request->phone_number,
            ];
        } else {
            $profileData = [
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
            ];
        }

        if (!$profile) {
            $profileData['user_id'] = $user->id;
            $profile = $this->_profileRepository->create($profileData);
        } else {
            $profile = $this->_profileRepository->update($user->id, $profileData);
        }

        return $profile;
    }

    private function createInvoice(string $subscriptionId, Plan $plan, bool $isFreeTrial = false)
    {
        if ($isFreeTrial) {
            $amount = 0;
        } elseif ($plan->type === 'B2C') {
            // B2C: use the authoritative unit_amount from Stripe (price is tax-included)
            $amount = $this->_stripeService->resolveB2cPriceAmount($plan) / 100;
        } else {
            // B2B: tax is handled by Stripe subscription tax_rates; store base price only
            $amount = $plan->base_price;
        }

        $tax = 0;
        $amountWithTax = $amount;

        return $this->_invoiceRepository->create([
            'id' => Str::uuid()->toString(),
            'subscription_id' => $subscriptionId,
            'noi' => 'INV-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6)),
            'amount' => $amount,
            'tax' => $tax,
            'amount_w_tax' => $amountWithTax,
            'due_date' => now()->addDays(7),
            'status' => 'UNPAID',
        ]);
    }

    /**
     * Activate subscription and update dates based on activation date
     * This is typically called when payment succeeds
     *
     * @param string $subscriptionId
     * @param \Illuminate\Support\Carbon|null $activationDate
     * @return Subscription|null
     */
    public function activateSubscription(string $subscriptionId, $activationDate = null): ?Subscription
    {
        $subscription = $this->_subscriptionRepository->findById($subscriptionId);
        
        if (!$subscription) {
            Log::warning('Subscription not found for activation', ['subscription_id' => $subscriptionId]);
            return null;
        }

        // Use current time if activation date not provided
        $activationDate = $activationDate ?? now();
        
        // Get the plan to calculate new end date
        $plan = $this->_planRepository->findById($subscription->plan_id);
        
        if (!$plan) {
            Log::warning('Plan not found for subscription activation', [
                'subscription_id' => $subscriptionId,
                'plan_id' => $subscription->plan_id
            ]);
            return null;
        }

        // Calculate new end date based on activation date
        $newEndDate = $this->calculateEndDate($activationDate, $plan->duration);
        
        // Update subscription with new dates and ACTIVE status
        $updatedSubscription = $this->_subscriptionRepository->update($subscriptionId, [
            'status' => 'ACTIVE',
            'start_date' => $activationDate,
            'end_date' => $newEndDate,
        ]);

        Log::info('Subscription activated with updated dates', [
            'subscription_id' => $subscriptionId,
            'start_date' => $activationDate->toDateTimeString(),
            'end_date' => $newEndDate->toDateTimeString(),
            'duration' => $plan->duration
        ]);

        return $updatedSubscription;
    }

    /**
     * Calculate subscription end date based on duration string.
     * Supports formats like: "30 days", "1 month", "1 year", "6 months", etc.
     *
     * @param \Illuminate\Support\Carbon $startDate
     * @param string|null $duration
     * @return \Illuminate\Support\Carbon
     */
    private function calculateEndDate($startDate, ?string $duration)
    {
        if (!$duration) {
            // Default to 1 month if duration is not specified
            return $startDate->copy()->addMonth();
        }

        // Normalize the duration string
        $duration = strtolower(trim($duration));
        
        // Parse the duration string (e.g., "30 days", "1 month", "1 year")
        if (preg_match('/(\d+)\s*(day|days|week|weeks|month|months|year|years)/i', $duration, $matches)) {
            $amount = (int) $matches[1];
            $unit = strtolower($matches[2]);
            
            switch ($unit) {
                case 'day':
                case 'days':
                    return $startDate->copy()->addDays($amount);
                case 'week':
                case 'weeks':
                    return $startDate->copy()->addWeeks($amount);
                case 'month':
                case 'months':
                    return $startDate->copy()->addMonths($amount);
                case 'year':
                case 'years':
                    return $startDate->copy()->addYears($amount);
                default:
                    // Default to months if unit is not recognized
                    return $startDate->copy()->addMonths($amount);
            }
        }
        
        // If parsing fails, default to 1 month
        Log::warning('Failed to parse plan duration, defaulting to 1 month', ['duration' => $duration]);
        return $startDate->copy()->addMonth();
    }

    /**
     * Check if a user has already used a free trial for a specific plan.
     * Enforces one free trial per user per plan.
     *     * Register a B2B partner and create a Stripe trial subscription without a payment method.
     * The customer can add a payment method later via the repay invoice endpoint.
     *
     * @param B2BSubscribeWithoutPaymentRequest $request
     * @return array
     */
    public function subscribePartnerWithoutPayment(B2BSubscribeWithoutPaymentRequest $request): array
    {
        return DB::transaction(function () use ($request) {
            $plan = $this->_planRepository->findById($request->plan_id);

            if (!$plan) {
                throw new \InvalidArgumentException('Plan not found.');
            }

            if ($plan->type !== 'B2B') {
                throw new \InvalidArgumentException('This endpoint is only available for B2B plans.');
            }

            // Check if user exists, if not create one
            $user = $this->_userRepository->findByEmail($request->email);

            if (!$user) {
                $user = $this->_userRepository->create([
                    'id'                 => Str::uuid()->toString(),
                    'email'              => $request->email,
                    'password'           => Hash::make($request->password),
                    'is_enable'          => true,
                    'email_verified_at'  => null,
                ]);
                $user->assignRole('partner');
            }

            // Check for existing subscription
            $existingSubscription = $this->_subscriptionRepository->findByUserAndPlan($user->id, $plan->id);

            if ($existingSubscription) {
                if ($existingSubscription->status === 'ACTIVE') {
                    throw new \InvalidArgumentException('User already has an active subscription for this plan.');
                }

                if ($existingSubscription->status === 'PENDING') {
                    $existingInvoice = $this->_invoiceRepository->findBySubscriptionId($existingSubscription->id);
                    $profile = $this->_profileRepository->findByUserId($user->id);

                    if (is_null($user->email_verified_at)) {
                        event(new Registered($user));
                    }

                    return $this->formatResponse($user, $plan, $existingSubscription, $existingInvoice, $profile);
                }
            }

            // Create or update B2B profile
            $profile = $this->createOrUpdateProfile($request, $user, $plan);

            // Calculate trial dates
            $freeTrialEndDate = $plan->free_trial_duration > 0
                ? now()->addDays($plan->free_trial_duration)
                : null;
            $endDate = $this->calculateEndDate(
                $freeTrialEndDate ?? now(),
                $plan->duration
            );

            $subscriptionId = Str::uuid()->toString();

            $subscription = $this->_subscriptionRepository->create([
                'id'                  => $subscriptionId,
                'user_id'             => $user->id,
                'plan_id'             => $plan->id,
                'total_slot'          => $plan->slot,
                'price'               => $plan->base_price,
                'status'              => 'ACTIVE',
                'free_trial_end_date' => $freeTrialEndDate,
                'start_date'          => now(),
                'end_date'            => $endDate,
            ]);

            // Create invoice with amount=0 (trial invoice, same as standard free-trial flow)
            $invoice = $this->createInvoice($subscriptionId, $plan, true);

            try {
                $trialResult = $this->_stripeService->createTrialSubscriptionWithoutPayment(
                    $user,
                    $plan,
                    $subscription
                );

                $this->_subscriptionRepository->update($subscription->id, [
                    'stripe_subscription_id' => $trialResult['stripe_subscription_id'],
                ]);

                $this->_invoiceRepository->update($invoice->id, [
                    'payment_url'              => null,
                    'payment_gateway_metadata' => [
                        'stripe_subscription_id' => $trialResult['stripe_subscription_id'],
                        'setup_intent_id'        => $trialResult['setup_intent_id'],
                        'client_secret'          => $trialResult['client_secret'],
                        'payment_method'         => null,
                        'status'                 => $trialResult['status'],
                        'free_trial'             => true,
                        'free_trial_end_date'    => $freeTrialEndDate?->toDateTimeString(),
                        'trial_end'              => $trialResult['trial_end'],
                        'no_payment_method'      => true,
                        'created_at'             => now()->toDateTimeString(),
                    ],
                ]);

                $invoice     = $this->_invoiceRepository->findById($invoice->id);
                $subscription = $this->_subscriptionRepository->findById($subscription->id);
            } catch (\Exception $e) {
                Log::error('Failed to create Stripe trial subscription without payment method', [
                    'subscription_id' => $subscriptionId,
                    'error'           => $e->getMessage(),
                ]);
                throw $e;
            }

            // Send verification email
            if (is_null($user->email_verified_at)) {
                event(new Registered($user));
            }

            return $this->formatResponse($user, $plan, $subscription, $invoice, $profile);
        });
    }

    /**     * @param string $userId
     * @param string $planId
     * @return bool
     */
    private function userHasUsedFreeTrial(string $userId, string $planId): bool
    {
        return Subscription::where('user_id', $userId)
            ->where('plan_id', $planId)
            ->whereNotNull('free_trial_end_date')
            ->exists();
    }

    private function formatResponse(User $user, Plan $plan, Subscription $subscription, $invoice, $profile): array
    {
        $callbackUrl = url('/api/stripe/payment/callback');

        $isFreeTrial = $subscription->free_trial_end_date !== null;

        // Get client secret and IDs from payment gateway metadata
        $clientSecret = null;
        $paymentIntentId = null;
        $setupIntentId = null;

        if ($invoice) {
            $setupIntentId = $invoice->payment_gateway_metadata['setup_intent_id'] ?? null;
            $paymentIntentId = $invoice->payment_gateway_metadata['payment_intent_id']
                ?? $invoice->stripe_payment_intent_id
                ?? null;
            $clientSecret = $invoice->payment_gateway_metadata['client_secret'] ?? null;
        }

        // Get billing details from user profile
        $billingName = '';
        if ($profile) {
            if ($plan->type === 'B2B' && isset($profile['kvk'])) {
                $billingName = $profile['kvk'];
            } elseif (isset($profile['first_name']) && isset($profile['last_name'])) {
                $billingName = $profile['first_name'] . ' ' . $profile['last_name'];
            }
        }

        $responseData = [
            'user' => [
                'email' => $user->email,
            ],
            'plan' => [
                'name' => $plan->name,
                'type' => $plan->type,
                'base_price' => $plan->base_price,
                'free_trial_duration' => $plan->free_trial_duration,
            ],
            'invoice' => [
                'noi' => $invoice->noi,
                'amount' => $invoice->amount,
                'tax' => $invoice->tax,
                'amount_w_tax' => $invoice->amount_w_tax,
            ],
            'payment' => [
                'payment_intent_id' => $paymentIntentId,
                'setup_intent_id' => $setupIntentId,
                'client_secret' => $clientSecret,
                'payment_method' => $invoice->payment_gateway_metadata['payment_method'] ?? null,
                'status' => $invoice->payment_gateway_metadata['status'] ?? null,
                'url' => $invoice->payment_url,
                'session_id' => $invoice->stripe_checkout_session_id, // Legacy support
                'currency' => 'EUR',
                'is_free_trial' => $isFreeTrial,
            ],
            'billing_details' => [
                'email' => $user->email,
                'name' => $billingName,
            ],
            'subscription' => [
                'id' => $subscription->id,
                'status' => $subscription->status,
                'start_date' => $subscription->start_date->toDateString(),
                'end_date' => $subscription->end_date->toDateString(),
                'is_free_trial' => $isFreeTrial,
                'free_trial_end_date' => $isFreeTrial ? $subscription->free_trial_end_date->toDateString() : null,
            ],
            'callback_url' => $callbackUrl,
        ];

        if ($plan->type === 'B2B') {
            $responseData['user']['profile'] = [
                'partner_name' => $profile->partner_name,
                'kvk' => $profile->kvk,
            ];
        } else {
            $responseData['user']['profile'] = [
                'first_name' => $profile->first_name,
                'last_name' => $profile->last_name,
            ];
        }

        return $responseData;
    }
}