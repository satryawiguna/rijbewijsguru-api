<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\StripePaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Example Payment Controller
 * 
 * This controller demonstrates how to use the StripePaymentService
 * to create payments that will be processed by StripeWebhookController
 */
class PaymentController extends Controller
{
    protected StripePaymentService $stripePaymentService;

    public function __construct(StripePaymentService $stripePaymentService)
    {
        $this->stripePaymentService = $stripePaymentService;
    }

    /**
     * Create a payment intent for an invoice
     * 
     * POST /api/invoices/{invoice_id}/payment-intent
     * 
     * @param string $invoiceId
     * @return JsonResponse
     */
    public function createPaymentIntent(string $invoiceId): JsonResponse
    {
        try {
            $invoice = Invoice::findOrFail($invoiceId);

            // Check if invoice is already paid
            if ($invoice->status === 'PAID') {
                return response()->json([
                    'success' => false,
                    'message' => 'Invoice is already paid',
                ], 400);
            }

            // Create payment intent
            $paymentIntent = $this->stripePaymentService->createPaymentIntent($invoice);

            return response()->json([
                'success' => true,
                'result' => [
                    'client_secret' => $paymentIntent->client_secret,
                    'payment_intent_id' => $paymentIntent->id,
                    'amount' => $paymentIntent->amount,
                    'currency' => $paymentIntent->currency,
                ],
                'message' => 'Payment intent created successfully',
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to create payment intent', [
                'invoice_id' => $invoiceId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create payment intent',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get payment intent client secret for frontend
     * This endpoint is called from your frontend to initiate payment
     * 
     * GET /api/invoices/{invoice_id}/client-secret
     * 
     * @param string $invoiceId
     * @return JsonResponse
     */
    public function getClientSecret(string $invoiceId): JsonResponse
    {
        try {
            $invoice = Invoice::with('subscription.user')->findOrFail($invoiceId);

            // Authorization check
            if (auth()->id() !== $invoice->subscription->user_id) {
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

            $data = $this->stripePaymentService->getPaymentIntentClientSecret($invoice);

            return response()->json([
                'success' => true,
                'result' => $data,
                'invoice' => [
                    'id' => $invoice->id,
                    'noi' => $invoice->noi,
                    'amount' => $invoice->amount,
                    'amount_w_tax' => $invoice->amount_w_tax,
                    'due_date' => $invoice->due_date,
                    'status' => $invoice->status,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to get client secret', [
                'invoice_id' => $invoiceId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to get payment details',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Check payment status
     * This can be called by frontend to check if payment was successful
     * 
     * GET /api/payments/{payment_intent_id}/status
     * 
     * @param string $paymentIntentId
     * @return JsonResponse
     */
    public function checkPaymentStatus(string $paymentIntentId): JsonResponse
    {
        try {
            $paymentIntent = $this->stripePaymentService->retrievePaymentIntent($paymentIntentId);

            $status = $paymentIntent->status;
            $isPaid = $status === 'succeeded';

            return response()->json([
                'success' => true,
                'result' => [
                    'payment_intent_id' => $paymentIntent->id,
                    'status' => $status,
                    'is_paid' => $isPaid,
                    'amount' => $paymentIntent->amount,
                    'currency' => $paymentIntent->currency,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to check payment status', [
                'payment_intent_id' => $paymentIntentId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to check payment status',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get user's payment history
     * 
     * GET /api/payments/history
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function paymentHistory(Request $request): JsonResponse
    {
        try {
            $user = auth()->user();

            // Get all invoices for user's subscriptions with their payments
            $invoices = Invoice::whereHas('subscription', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
                ->with(['payments', 'subscription.plan'])
                ->orderBy('created_at', 'desc')
                ->paginate(10);

            return response()->json([
                'success' => true,
                'result' => $invoices,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to get payment history', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to get payment history',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
