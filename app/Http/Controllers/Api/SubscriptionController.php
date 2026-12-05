<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RenewPaymentRequest;
use App\Repositories\Contracts\ISubscriptionRepository;
use App\Repositories\Contracts\IInvoiceRepository;
use App\Services\Contracts\IStripeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Subscription Controller
 * 
 * Handles subscription and invoice management endpoints
 * Primary focus: Subscription listing with nested invoices
 */
class SubscriptionController extends Controller
{
    protected ISubscriptionRepository $_subscriptionRepository;
    protected IInvoiceRepository $_invoiceRepository;
    protected IStripeService $_stripeService;

    public function __construct(
        ISubscriptionRepository $subscriptionRepository,
        IInvoiceRepository $invoiceRepository,
        IStripeService $stripeService
    ) {
        $this->_subscriptionRepository = $subscriptionRepository;
        $this->_invoiceRepository = $invoiceRepository;
        $this->_stripeService = $stripeService;
    }

    /**
     * List user subscriptions with their invoices
     * 
     * GET /api/subscriptions
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $userId = auth()->id();

            // Prepare filters
            $filters = [];
            if ($request->has('keyword')) {
                $filters['keyword'] = $request->input('keyword');
            }

            // Get all subscriptions for the authenticated user with filters
            $subscriptions = $this->_subscriptionRepository->findByUserIdWithFilters($userId, $filters);

            // Load relationships
            $subscriptions->load(['plan', 'invoices']);

            // Check for overdue invoices and update status
            $now = now();
            foreach ($subscriptions as $subscription) {
                foreach ($subscription->invoices as $invoice) {
                    if ($invoice->status === 'UNPAID' && $invoice->updated_at) {
                        $hoursSinceUpdate = $now->diffInHours($invoice->updated_at, false);
                        if ($hoursSinceUpdate < -23) {
                            $invoice->status = 'OVERDUE';
                            $this->_invoiceRepository->update($invoice->id, ['status' => 'OVERDUE']);
                            
                            // Cancel the subscription
                            // $this->_subscriptionRepository->update($subscription->id, ['status' => 'CANCELED']);
                            // $subscription->status = 'CANCELED';
                        }
                    }
                }
            }

            // Order by created_at descending
            $subscriptions = $subscriptions->sortByDesc('created_at')->values();

            return response()->json([
                'success' => true,
                'result' => $subscriptions->map(function ($subscription) {
                    return [
                        'id' => $subscription->id,
                        'status' => $subscription->status,
                        'start_date' => $subscription->start_date,
                        'end_date' => $subscription->end_date,
                        'is_free_trial' => $subscription->free_trial_end_date !== null,
                        'free_trial_end_date' => $subscription->free_trial_end_date,
                        'is_on_free_trial' => $subscription->isOnFreeTrial(),
                        'free_trial_days_remaining' => $this->freeTrialDaysRemaining($subscription),
                        'total_slot' => $subscription->total_slot,
                        'price' => $subscription->price,
                        'stripe_subscription_id' => $subscription->stripe_subscription_id,
                        'created_at' => $subscription->created_at,
                        'plan' => [
                            'id' => $subscription->plan->id,
                            'name' => $subscription->plan->name,
                            'slug' => $subscription->plan->slug,
                            'base_price' => $subscription->plan->base_price,
                            'duration_in_months' => $subscription->plan->duration_in_months,
                            'free_trial_duration' => $subscription->plan->free_trial_duration,
                        ],
                        'invoices' => $subscription->invoices->map(function ($invoice) {
                            return [
                                'id' => $invoice->id,
                                'noi' => $invoice->noi,
                                'amount' => $invoice->amount,
                                'tax' => $invoice->tax,
                                'amount_w_tax' => $invoice->amount_w_tax,
                                'due_date' => $invoice->due_date,
                                'status' => $invoice->status,
                                'payment_url' => $invoice->payment_url,
                                'stripe_checkout_session_id' => $invoice->stripe_checkout_session_id,
                                'created_at' => $invoice->created_at,
                            ];
                        }),
                    ];
                }),
                'message' => __('messages.subscription.subscriptions_retrieved'),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to retrieve subscriptions', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => __('messages.subscription.failed_to_retrieve_subscriptions'),
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get a single subscription with its invoices
     * 
     * GET /api/subscriptions/{id}
     * 
     * @param string $id
     * @return JsonResponse
     */
    public function show(string $id): JsonResponse
    {
        try {
            $subscription = $this->_subscriptionRepository->findById($id);

            if (!$subscription) {
                return response()->json([
                    'success' => false,
                    'message' => 'Subscription not found',
                ], 404);
            }

            // Check authorization
            if ($subscription->user_id !== auth()->id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized',
                ], 403);
            }

            // Load relationships
            $subscription->load(['plan', 'invoices']);

            // Check for overdue invoices and update status
            $now = now();
            foreach ($subscription->invoices as $invoice) {
                if ($invoice->status === 'UNPAID' && $invoice->updated_at) {
                    $hoursSinceUpdate = $now->diffInHours($invoice->updated_at, false);
                    if ($hoursSinceUpdate < -23) {
                        $invoice->status = 'OVERDUE';
                        $this->_invoiceRepository->update($invoice->id, ['status' => 'OVERDUE']);
                        
                        // Cancel the subscription
                        $this->_subscriptionRepository->update($subscription->id, ['status' => 'CANCELED']);
                        $subscription->status = 'CANCELED';
                    }
                }
            }

            return response()->json([
                'success' => true,
                'result' => [
                    'id' => $subscription->id,
                    'status' => $subscription->status,
                    'start_date' => $subscription->start_date,
                    'end_date' => $subscription->end_date,
                    'is_free_trial' => $subscription->free_trial_end_date !== null,
                    'free_trial_end_date' => $subscription->free_trial_end_date,
                    'is_on_free_trial' => $subscription->isOnFreeTrial(),
                    'free_trial_days_remaining' => $this->freeTrialDaysRemaining($subscription),
                    'total_slot' => $subscription->total_slot,
                    'price' => $subscription->price,
                    'stripe_subscription_id' => $subscription->stripe_subscription_id,
                    'created_at' => $subscription->created_at,
                    'plan' => [
                        'id' => $subscription->plan->id,
                        'name' => $subscription->plan->name,
                        'slug' => $subscription->plan->slug,
                        'base_price' => $subscription->plan->base_price,
                        'duration_in_months' => $subscription->plan->duration_in_months,
                        'free_trial_duration' => $subscription->plan->free_trial_duration,
                    ],
                    'invoices' => $subscription->invoices->map(function ($invoice) {
                        return [
                            'id' => $invoice->id,
                            'noi' => $invoice->noi,
                            'amount' => $invoice->amount,
                            'tax' => $invoice->tax,
                            'amount_w_tax' => $invoice->amount_w_tax,
                            'due_date' => $invoice->due_date,
                            'status' => $invoice->status,
                            'payment_url' => $invoice->payment_url,
                            'stripe_checkout_session_id' => $invoice->stripe_checkout_session_id,
                            'created_at' => $invoice->created_at,
                        ];
                    }),
                ],
                'message' => 'Subscription retrieved successfully',
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to retrieve subscription', [
                'subscription_id' => $id,
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => __('messages.subscription.failed_to_retrieve'),
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Calculate the number of days remaining in the free trial.
     * Returns null if there is no active free trial.
     * Returns 0 if the trial ends today.
     */
    private function freeTrialDaysRemaining(\App\Models\Subscription $subscription): ?int
    {
        $endDate = $subscription->free_trial_end_date;
        if (!$endDate || now()->gte($endDate)) {
            return null;
        }
        return (int) now()->startOfDay()->diffInDays($endDate->copy()->startOfDay());
    }

    /**
     * Repay an unpaid invoice using direct payment (no checkout page)
     * 
     * POST /api/invoices/{invoice_id}/repay
     * 
     * Creates a Payment Intent and returns client_secret for confirmation on client side.
     * - B2C Plans: One-time payment (no mandate saved)
     * - B2B Plans: Recurring payment (SEPA mandate saved for auto-renewal)
     * 
     * Request body:
     * {
     *   "payment_method": "sepa_debit|card|ideal",
     *   "payment_method_id": "pm_xxx" // Optional, required for card payments
     * }
     * 
     * User billing details (email, name) are automatically retrieved from database
     * 
     * @param string $invoiceId
     * @param RenewPaymentRequest $request
     * @return JsonResponse
     */
    public function repay(string $invoiceId, RenewPaymentRequest $request): JsonResponse
    {
        try {
            $invoice = $this->_invoiceRepository->findById($invoiceId);

            if (!$invoice) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invoice not found',
                ], 404);
            }

            // Load subscription and user
            $invoice->load('subscription.user.profile', 'subscription.plan');

            // Check authorization
            if ($invoice->subscription->user_id !== auth()->id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized',
                ], 403);
            }

            // Check if invoice is already paid
            if ($invoice->status === 'PAID') {
                return response()->json([
                    'success' => false,
                    'message' => 'Invoice is already paid',
                ], 400);
            }

            // Create new Payment Intent for direct payment processing
            // B2C: one-time payment
            // B2B: recurring payment with setup_future_usage for mandate
            // User billing details are automatically retrieved from database via createOrGetCustomer
            $paymentIntent = $this->_stripeService->createPaymentIntent(
                $invoice->subscription->user,
                $invoice->subscription->plan,
                $invoice->subscription,
                $invoice->id,
                $request->payment_method,
                $request->payment_method_id
            );

            // Update invoice with new payment intent details
            $this->_invoiceRepository->update($invoice->id, [
                'status' => 'UNPAID',
                'stripe_payment_intent_id' => $paymentIntent['payment_intent_id'],
                'payment_url' => null, // No redirect URL for direct payment
                'payment_gateway_metadata' => array_merge(
                    $invoice->payment_gateway_metadata ?? [],
                    [
                        'payment_intent_id' => $paymentIntent['payment_intent_id'],
                        'client_secret' => $paymentIntent['client_secret'],
                        'payment_method' => $paymentIntent['payment_method'],
                        'status' => $paymentIntent['status'],
                        'repaid_at' => now()->toISOString(),
                    ]
                ),
            ]);

            // Reload invoice to get updated data
            $invoice = $this->_invoiceRepository->findById($invoice->id);

            // Get user billing details from database
            $user = $invoice->subscription->user;
            $user->load('profile');
            $billingName = '';
            $billingEmail = $user->email;

            if ($user->profile) {
                if ($invoice->subscription->plan->type === 'B2B' && $user->profile->partner_name) {
                    $billingName = $user->profile->partner_name;
                } elseif ($user->profile->first_name && $user->profile->last_name) {
                    $billingName = $user->profile->first_name . ' ' . $user->profile->last_name;
                }
            }

            Log::info('Invoice repayment initiated with Payment Intent', [
                'invoice_id' => $invoice->id,
                'payment_intent_id' => $paymentIntent['payment_intent_id'],
                'plan_type' => $invoice->subscription->plan->type,
                'user_id' => auth()->id(),
            ]);

            return response()->json([
                'success' => true,
                'result' => [
                    'payment' => [
                        'payment_intent_id' => $paymentIntent['payment_intent_id'],
                        'client_secret' => $paymentIntent['client_secret'],
                        'payment_method' => $paymentIntent['payment_method'],
                        'status' => $paymentIntent['status'],
                        'currency' => 'EUR',
                    ],
                    'invoice' => [
                        'id' => $invoice->id,
                        'noi' => $invoice->noi,
                        'amount_w_tax' => $invoice->amount_w_tax,
                        'due_date' => $invoice->due_date,
                        'status' => $invoice->status,
                    ],
                    'billing_details' => [
                        'email' => $billingEmail,
                        'name' => $billingName,
                    ],
                ],
                'message' => 'Payment intent created successfully. Please confirm payment on client side.',
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to initiate invoice repayment', [
                'invoice_id' => $invoiceId,
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to initiate payment',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Cancel a subscription
     * 
     * POST /api/subscriptions/{id}/cancel
     * 
     * @param string $id
     * @return JsonResponse
     */
    public function cancel(string $id): JsonResponse
    {
        try {
            $subscription = $this->_subscriptionRepository->findById($id);

            if (!$subscription) {
                return response()->json([
                    'success' => false,
                    'message' => 'Subscription not found',
                ], 404);
            }

            // Check authorization
            if ($subscription->user_id !== auth()->id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized',
                ], 403);
            }

            // Check if subscription is already canceled or expired
            if (in_array($subscription->status, ['CANCELED', 'EXPIRED'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Subscription is already ' . strtolower($subscription->status),
                ], 400);
            }

            // Check if subscription has a Stripe subscription ID
            if (empty($subscription->stripe_subscription_id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot cancel subscription: No active Stripe subscription found',
                ], 400);
            }

            // Cancel subscription on Stripe
            $canceled = $this->_stripeService->cancelSubscription($subscription->stripe_subscription_id);

            if (!$canceled) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to cancel subscription on Stripe',
                ], 500);
            }

            Log::info('Subscription cancellation requested', [
                'subscription_id' => $subscription->id,
                'stripe_subscription_id' => $subscription->stripe_subscription_id,
                'user_id' => auth()->id(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Subscription cancellation initiated. Status will be updated via webhook.',
                'result' => [
                    'id' => $subscription->id,
                    'status' => $subscription->status,
                    'stripe_subscription_id' => $subscription->stripe_subscription_id,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to cancel subscription', [
                'subscription_id' => $id,
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to cancel subscription',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
