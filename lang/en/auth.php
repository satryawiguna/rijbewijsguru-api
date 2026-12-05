<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines are used during authentication for various
    | messages that we need to display to the user. You are free to modify
    | these language lines according to your application's requirements.
    |
    */

    'failed' => 'These credentials do not match our records.',
    'password' => 'The provided password is incorrect.',
    'throttle' => 'Too many login attempts. Please try again in :seconds seconds.',
    'account_locked' => 'Your account has been locked due to too many failed login attempts. Please contact an administrator to unlock your account.',

    // Two-Factor Authentication
    '2fa_code_sent' => 'A verification code has been sent to your email address.',
    '2fa_invalid_code' => 'Invalid or expired verification code.',
    '2fa_too_many_attempts' => 'Too many verification attempts. Please wait 1 minute before trying again.',
    '2fa_student_only' => 'Two-factor authentication is only available for student accounts.',
    '2fa_account_disabled' => 'Your account is disabled. Please contact your driving school.',
    '2fa_email_failed' => 'Failed to send the verification email. Please try again.',
    '2fa_login_successful' => 'Login successful.',

];