<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\B2BSubscribeWithoutPaymentRequest;
use App\Http\Requests\SubscribeRequest;
use App\Http\Requests\Auth\LoginWith2FARequest;
use App\Http\Requests\Auth\TwoFactorVerifyRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Repositories\Contracts\IPlanRepository;
use App\Services\Contracts\IUserService;
use App\Services\Contracts\IAuthService;
use App\Services\Contracts\ISubscriptionService;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    protected readonly IUserService $_userService;
    protected readonly IAuthService $_authService;
    protected readonly IPlanRepository $_planRepository;
    protected readonly ISubscriptionService $_subscriptionService;

    public function __construct(
        IUserService $userService,
        IAuthService $authService,
        IPlanRepository $planRepository,
        ISubscriptionService $subscriptionService
    ) {
        $this->_userService = $userService;
        $this->_authService = $authService;
        $this->_planRepository = $planRepository;
        $this->_subscriptionService = $subscriptionService;
    }
    /**
      * Login.
      * @unauthenticated
      * @group Authentication
      *
      * Handle user login and issue an API token.
      */
     public function login(Request $request)
     {
         $request->validate([
             'email' => ['required', 'email'],
             'password' => ['required'],
         ]);

         $user = $this->_authService->login($request->only(['email', 'password']));

         $token = $user->createToken('api-token')->plainTextToken;

         return response()->json([
            'type'=>'SUCCESS',
            'code_status'=>200,
            'result' => [
                'id'=>$user->id,
                'email'=>$user->email,
                'profile'=>$user->profile,
                'email_verified_at'=>$user->email_verified_at,
                'roles'=>$user->getRoleNames(),
                'permissions'=>$user->getAllPermissions()->pluck('name'),
                'access_token'=>$token
            ]
        ]);
     }


    /**
     * Register Demo Student.
     * @unauthenticated
     * @group Authentication
     *
     * Register a student account for demo purposes.
     * No subscription is created. The demo student may only start
     * the exam with sequence 1.
     */
    public function registerDemo(Request $request)
    {
        $request->validate([
            'email'      => 'required|email|max:255|unique:users,email',
            'first_name' => 'required|string|max:255',
            'last_name'  => 'required|string|max:255',
        ]);

        $result = $this->_userService->registerDemo(
            $request->only(['email', 'first_name', 'last_name'])
        );

        return response()->json([
            'type'        => 'SUCCESS',
            'code_status' => 200,
            'result'      => $result,
        ]);
    }


    /**
     * Subscribe for Student/Partner.
     * @group Authentication
     *
     * Handle subscription for B2C and B2B plans.
     */
    public function subscribeClient(SubscribeRequest $request)
    {
        try {
            $result = $this->_subscriptionService->subscribe($request);

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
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
                'message' => __('messages.auth.failed_to_create_subscription', ['error' => $e->getMessage()])
            ], 500);
        }
    }

    /**
     * Subscribe for Partner Without Payment.
     * @group Authentication
     *
     * Register a B2B partner and create a Stripe trial subscription without a payment method.
     * The customer can add a payment method later via the repay invoice endpoint.
     */
    public function subscribePartnerWithoutPayment(B2BSubscribeWithoutPaymentRequest $request)
    {
        try {
            $result = $this->_subscriptionService->subscribePartnerWithoutPayment($request);

            return response()->json([
                'type'        => 'SUCCESS',
                'code_status' => 200,
                'result'      => $result,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'type'        => 'ERROR',
                'code_status' => 400,
                'message'     => $e->getMessage(),
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'type'        => 'ERROR',
                'code_status' => 500,
                'message'     => __('messages.auth.failed_to_create_subscription', ['error' => $e->getMessage()]),
            ], 500);
        }
    }

    /**
     * Me
     * @group Authentication
     * @authenticated
     *
     * Get the currently authenticated user's data.
     */
    public function me(Request $request)
    {
        $userData = $this->_userService->getMeWithInfo();
        return response()->json([
            'type'=>'SUCCESS',
            'code_status'=>200,
            'result'=> $userData
        ]);
    }

    /**
     * Logout
     * @group Authentication
     * @authenticated
     *
     * Invalidate the current user's token (logout).
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'type'=>'SUCCESS',
            'code_status'=>200,
            'message' => __('messages.auth.logged_out')
        ]);
    }

    /**
     * Email Verification
     * @unauthenticated
     * @group Authentication
     *
     * Mark the user's email address as verified.
     */
    public function verify(Request $request, $id, $hash)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'type'=>'ERROR',
                'code_status'=>404,
                'message' => __('messages.auth.user_not_found')
            ], 404);
        }

        if (!hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            return response()->json([
                'type'=>'ERROR',
                'code_status'=>400,
                'message' => __('messages.auth.invalid_verification_link')
            ], 400);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'type'=>'SUCCESS',
                'code_status'=>200,
                'message' => __('messages.auth.email_already_verified')
            ], 200);
        }

        if ($user->markEmailAsVerified()) {
            event(new \Illuminate\Auth\Events\Verified($user));
        }

        return response()->json([
            'type'=>'SUCCESS',
            'code_status'=>200,
            'message' => __('messages.auth.email_verified')
        ]);
    }

    /**
     * Forgot Password
     * @unauthenticated
     * @group Authentication
     *
     * Handle forgot password request. For students, resends PIN to email.
     * For partners, sends password reset link.
     */
    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        try {
            $result = $this->_authService->forgotPassword($request->email);

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'message' => $result['message'],
                'reset_type' => $result['type']
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 422,
                'message' => $e->getMessage(),
                'errors' => $e->errors()
            ], 422);
        }
    }

    /**
     * Reset Password
     * @unauthenticated
     * @group Authentication
     *
     * Reset password using token (for partner users only).
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);

        try {
            $result = $this->_authService->resetPassword([
                'email' => $request->email,
                'password' => $request->password,
                'password_confirmation' => $request->password_confirmation,
                'token' => $request->token,
            ]);

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'message' => $result['message']
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 422,
                'message' => $e->getMessage(),
                'errors' => $e->errors()
            ], 422);
        }
    }


    /**
     * Initiate 2FA Login
     * @unauthenticated
     * @group Authentication
     *
     * Initiate two-factor authentication login for student users.
     * This endpoint validates the email address and sends a 6-digit verification code to the user's email.
     * Students don't require passwords - authentication is handled through email verification only.
     *
     * @bodyParam email string required The student's email address. Example: student@example.com
     */
    public function initiateLogin2FA(LoginWith2FARequest $request)
    {
        try {
            $result = $this->_authService->initiateLogin2FA($request->validated());

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'message' => $result['message'],
                'result' => [
                    'email' => $result['email'],
                    'expires_in_minutes' => $result['expires_in_minutes'],
                ]
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 422,
                'message' => __('messages.auth.validation_failed'),
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => __('messages.auth.login_initiation_error')
            ], 500);
        }
    }

    /**
     * Verify 2FA Code
     * @unauthenticated
     * @group Authentication
     *
     * Verify the two-factor authentication code and complete login.
     * Returns an API token upon successful verification.
     *
     * @bodyParam email string required The user's email address. Example: student@example.com
     * @bodyParam verification_code string required The 6-digit verification code received via email. Example: 123456
     */
    public function verify2FA(TwoFactorVerifyRequest $request)
    {
        try {
            $user = $this->_authService->verifyTwoFactorCode($request->validated());

            // Create API token
            $token = $user->createToken('api-token')->plainTextToken;

            return response()->json([
                'type' => 'SUCCESS',
                'code_status' => 200,
                'message' => __('messages.auth.login_successful'),
                'result' => [
                    'id' => $user->id,
                    'email' => $user->email,
                    'profile' => $user->profile,
                    'email_verified_at' => $user->email_verified_at,
                    'roles' => $user->getRoleNames(),
                    'permissions' => $user->getAllPermissions()->pluck('name'),
                    'access_token' => $token
                ]
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 422,
                'message' => __('messages.auth.verification_failed'),
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'type' => 'ERROR',
                'code_status' => 500,
                'message' => __('messages.auth.verification_error')
            ], 500);
        }
    }


    /**
     * Determine if payment was successful based on callback data
     */
    private function determinePaymentSuccess(Request $request): bool
    {
        // Common success indicators for payment gateways
        $status = strtolower($request->input('status', ''));
        $type = strtolower($request->input('type', ''));

        return in_array($status, ['succeeded', 'success', 'paid', 'completed']) ||
               in_array($type, ['payment_intent.succeeded', 'checkout.session.completed']);
    }

}
