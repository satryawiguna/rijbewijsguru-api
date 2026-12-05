<?php

 namespace App\Services;

 use App\Repositories\Contracts\IPlanRepository;
 use App\Repositories\Contracts\IUserRepository;
 use App\Services\Contracts\IAuthService;
 use App\Services\Contracts\ISubscriptionService;
 use Illuminate\Support\Facades\Hash;
 use Illuminate\Support\Facades\Mail;
 use Illuminate\Support\Str;
 use Illuminate\Support\Facades\Password;
 use Illuminate\Support\Facades\DB;
 use Illuminate\Validation\ValidationException;
 use App\Mail\SendPin;
 use App\Mail\TwoFactorVerificationMail;
use App\Mail\PasswordChangedMail;
 use App\Notifications\ForgotPasswordVerification;

class AuthService implements IAuthService
{
    protected IUserRepository $_userRepository;
    protected IPlanRepository $_planRepository;
    protected ISubscriptionService $_subscriptionService;

    public function __construct(
        IUserRepository $userRepository,
        IPlanRepository $planRepository,
        ISubscriptionService $subscriptionService
    ) {
        $this->_userRepository = $userRepository;
        $this->_planRepository = $planRepository;
        $this->_subscriptionService = $subscriptionService;
    }
    public function login(array $credentials)
    {
        $user = $this->_userRepository->findByEmail($credentials['email']);

        if (!$user) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        // Check if account is locked
        if (!$user->is_enable) {
            throw ValidationException::withMessages([
                'email' => [__('auth.account_locked')],
            ]);
        }

        if (!Hash::check($credentials['password'], $user->password)) {
            $attempts = $user->incrementFailedLoginAttempts();

            if ($attempts >= 5) {
                $user->lockAccount();
                throw ValidationException::withMessages([
                    'email' => [__('auth.account_locked')],
                ]);
            }

            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        // Successful login — reset failed attempts counter
        $user->resetFailedLoginAttempts();

        return $user;
    }

    // Legacy methods - not currently in use but kept for backward compatibility
    private function _createB2CUser(array $data)
    {
        do {
            $pin = strtoupper(Str::random(6));
        } while ($this->_userRepository->findByPin($pin));

        $user = $this->_userRepository->create([
            'email' => $data['email'],
            'password' => null,
            'email_verified_at' => null, // Will be verified on first OTP login
            'is_enable' => true,
        ]);

        Mail::to($user->email)->send(new SendPin($pin));

        // Assign student role to B2C users
        $user->assignRole('student');

        return $user;
    }

    private function _createB2BUser(array $data)
    {
        $user = $this->_userRepository->create([
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'is_enable' => true,
            'email_verified_at' => null, // B2B users need to verify email
        ]);
        
        // Send email verification for B2B users
        event(new \Illuminate\Auth\Events\Registered($user));

        // Assign partner role to B2B users
        $user->assignRole('partner');

        return $user;
    }

    public function logout()
    {
        // Logout is handled by the controller using Sanctum's token deletion
        // This method can be used for additional cleanup if needed
        return true;
    }

    public function forgotPassword(string $email)
    {
        $user = $this->_userRepository->findByEmail($email);

        if (!$user) {
            throw ValidationException::withMessages([
                'email' => ['We cannot find a user with that email address.'],
            ]);
        }

        // Check user role to determine flow
        if ($user->hasRole('student')) {
            // For students, send verification email first
            $token = Str::random(64);
            
            // Store token in pin_reset_tokens table
            DB::table('pin_reset_tokens')->updateOrInsert(
                ['email' => $email],
                [
                    'token' => hash('sha256', $token),
                    'created_at' => now(),
                ]
            );

            // Send verification notification
            $user->notify(new ForgotPasswordVerification($token));

            return [
                'message' => __('messages.auth.verification_email_sent'),
                'type' => 'verification'
            ];
        } else {
            // For partners (B2B users), use Laravel's password reset mechanism
            $status = Password::sendResetLink(['email' => $email]);

            if ($status !== Password::RESET_LINK_SENT) {
                throw ValidationException::withMessages([
                    'email' => ['Unable to send password reset link.'],
                ]);
            }

            return [
                'message' => __('messages.auth.password_reset_link_sent'),
                'type' => 'password_reset'
            ];
        }
    }

    public function resetPassword(array $data)
    {
        $status = Password::reset(
            $data,
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password)
                ]);
                $user->save();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => [__($status)],
            ]);
        }

        // Notify user that their password has been changed
        try {
            Mail::to($data['email'])->send(new PasswordChangedMail($data['email']));
        } catch (\Exception $e) {
            // Do not fail the reset if the notification email fails. Log silently.
            logger()->error('Failed to send PasswordChangedMail: ' . $e->getMessage());
        }

        return ['message' => __('messages.auth.password_reset_success')];
    }

    /**
     * Initiate 2FA login process for student users.
     *
     * @param array $credentials
     * @return array
     * @throws ValidationException
     */
    public function initiateLogin2FA(array $credentials): array
    {
        $user = $this->_userRepository->findByEmail($credentials['email']);

        // Validate user exists
        if (!$user) {
            throw ValidationException::withMessages([
                'email' => ['No account found with this email address.'],
            ]);
        }

        // Check if user is a student
        if (!$user->hasRole('student')) {
            throw ValidationException::withMessages([
                'email' => ['Two-factor authentication is only available for student accounts.'],
            ]);
        }

        // Check if user account is enabled
        if (!$user->is_enable) {
            throw ValidationException::withMessages([
                'email' => ['Your account is disabled. Please contact support.'],
            ]);
        }

        // Generate and send 2FA code
        $code = $user->generateTwoFactorCode();
        
        try {
            Mail::to($user->email)->send(new TwoFactorVerificationMail($code, $user->email));
        } catch (\Exception $e) {
            // Clear the code if email fails
            $user->clearTwoFactorCode();
            throw ValidationException::withMessages([
                'email' => ['Failed to send verification email. Please try again.'],
            ]);
        }

        return [
            'message' => __('messages.auth.verification_code_sent'),
            'email' => $user->email,
            'expires_in_minutes' => 10,
        ];
    }

    /**
     * Verify 2FA code and complete login process.
     *
     * @param array $data
     * @return \App\Models\User
     * @throws ValidationException
     */
    public function verifyTwoFactorCode(array $data): \App\Models\User
    {
        $user = $this->_userRepository->findByEmail($data['email']);

        if (!$user) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        // Check rate limiting
        if (!$user->canAttemptTwoFactor()) {
            throw ValidationException::withMessages([
                'verification_code' => ['Too many verification attempts. Please wait 1 minute before trying again.'],
            ]);
        }

        // Record the attempt
        $user->recordTwoFactorAttempt();

        // Verify the code
        if (!$user->isTwoFactorCodeValid($data['verification_code'])) {
            throw ValidationException::withMessages([
                'verification_code' => ['Invalid or expired verification code.'],
            ]);
        }

        // Clear 2FA data and reset attempts
        $user->clearTwoFactorCode();

        // Automatically verify email on successful OTP login (since OTP proves email ownership)
        if (is_null($user->email_verified_at)) {
            $user->email_verified_at = now();
        }

        // Update last login timestamp
        $user->update(['last_login_at' => now()]);

        return $user;
    }
}
