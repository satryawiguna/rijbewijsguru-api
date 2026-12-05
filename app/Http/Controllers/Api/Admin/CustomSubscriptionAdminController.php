<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApproveCustomSubscriptionRequest;
use App\Http\Requests\RejectCustomSubscriptionRequest;
use App\Http\Resources\CustomSubscriptionRequestResource;
use App\Services\Contracts\ICustomSubscriptionRequestService;
use Illuminate\Http\Request;

class CustomSubscriptionAdminController extends Controller
{
    protected readonly ICustomSubscriptionRequestService $_customSubscriptionService;

    public function __construct(ICustomSubscriptionRequestService $customSubscriptionService)
    {
        $this->_customSubscriptionService = $customSubscriptionService;
    }

    /**
     * List custom subscription requests.
     * @group Admin - Custom Subscription
     *
     * Get a list of all custom subscription requests with optional filters.
     */
    public function index(Request $request)
    {
        try {
            $filters = [];
            
            if ($request->has('status')) {
                $filters['status'] = $request->input('status');
            }

            $perPage = $request->input('per_page', 15);
            $page = $request->input('page', 1);
            $keyword = $request->input('keyword');
            $sortField = $request->input('sort_field', 'created_at');
            $sortOrder = $request->input('sort_order', 'desc');

            $requests = $this->_customSubscriptionService->listRequests(
                $filters,
                $perPage,
                $page,
                $keyword,
                $sortField,
                $sortOrder
            );

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'result' => CustomSubscriptionRequestResource::collection($requests)
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'Failed to retrieve custom subscription requests: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Approve a custom subscription request.
     * @group Admin - Custom Subscription
     *
     * Approve a custom subscription request and create a custom plan and subscription.
     */
    public function approve(ApproveCustomSubscriptionRequest $request, string $id)
    {
        try {
            $approvedBy = auth()->id();
            
            if (!$approvedBy) {
                return response()->json([
                    'type' => 'ERROR',
                    'code_status' => 401,
                    'message' => 'Unauthorized'
                ], 401);
            }

            $result = $this->_customSubscriptionService->approveRequest(
                $id,
                $request->input('approved_slots'),
                $request->input('approved_price'),
                $approvedBy
            );

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'message' => 'Custom subscription request approved successfully',
                'result' => $result
            ]);

        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 400,
                'message' => $e->getMessage()
            ], 400);

        } catch (\Exception $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'Failed to approve custom subscription request: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reject a custom subscription request.
     * @group Admin - Custom Subscription
     *
     * Reject a custom subscription request with a reason.
     */
    public function reject(RejectCustomSubscriptionRequest $request, string $id)
    {
        try {
            $rejectedBy = auth()->id();
            
            if (!$rejectedBy) {
                return response()->json([
                    'type' => 'ERROR',
                    'code_status' => 401,
                    'message' => 'Unauthorized'
                ], 401);
            }

            $result = $this->_customSubscriptionService->rejectRequest(
                $id,
                $request->input('rejection_reason'),
                $rejectedBy
            );

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'message' => 'Custom subscription request rejected successfully',
                'result' => $result
            ]);

        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 400,
                'message' => $e->getMessage()
            ], 400);

        } catch (\Exception $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'Failed to reject custom subscription request: ' . $e->getMessage()
            ], 500);
        }
    }
}
