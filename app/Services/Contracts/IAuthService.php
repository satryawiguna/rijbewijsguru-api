<?php

namespace App\Services\Contracts;

interface IAuthService
{
    public function login(array $credentials);
    public function logout();
    public function forgotPassword(string $email);
    public function resetPassword(array $data);
    public function initiateLogin2FA(array $credentials): array; // Only requires 'email' for students
    public function verifyTwoFactorCode(array $data): \App\Models\User; // Requires 'email' and 'verification_code'
}
