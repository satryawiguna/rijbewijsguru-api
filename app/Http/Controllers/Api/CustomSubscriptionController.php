<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomSubscriptionRequest;
use App\Http\Resources\CustomSubscriptionRequestResource;
use App\Services\Contracts\ICustomSubscriptionRequestService;
use Illuminate\Http\Request;

class CustomSubscriptionController extends Controller
{
    protected readonly ICustomSubscriptionRequestService $_customSubscriptionService;

    public function __construct(ICustomSubscriptionRequestService $customSubscriptionService)
    {
        $this->_customSubscriptionService = $customSubscriptionService;
    }

    /**
     * Submit a custom subscription request.
     * @unauthenticated
     * @group Custom Subscription
     *
     * Submit a request for a custom B2B subscription package.
     */
    public function submit(CustomSubscriptionRequest $request)
    {
        try {
            $result = $this->_customSubscriptionService->submitRequest($request->validated());

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 201,
                'message' => 'Custom subscription request submitted successfully',
                'result' => $result
            ], 201);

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
                'message' => 'Failed to submit custom subscription request: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get custom subscription request by code.
     * @group Custom Subscription
     *
     * Retrieve a custom subscription request using its unique code.
     */
    public function getByCode(Request $request, string $code)
    {
        try {
            $customRequest = $this->_customSubscriptionService->findByRequestCode($code);

            if (!$customRequest) {
                return response()->json([
                    'type' => 'ERROR',
                    'code_status' => 404,
                    'message' => 'Custom subscription request not found'
                ], 404);
            }

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'result' => new CustomSubscriptionRequestResource($customRequest)
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => 'Failed to retrieve custom subscription request: ' . $e->getMessage()
            ], 500);
        }
    }
}
