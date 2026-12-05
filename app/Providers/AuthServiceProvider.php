<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\HtmlString;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        VerifyEmail::toMailUsing(function (object $notifiable, string $url) {
            // The original URL looks like:
            // http://localhost/api/verify-email/{id}/{hash}?expires=...&signature=...

            // Parse the original URL to extract its components
            $path = parse_url($url, PHP_URL_PATH);
            $query = parse_url($url, PHP_URL_QUERY);

            // Explode the path to get the id and hash
            $pathSegments = explode('/', trim($path, '/'));
            $id = $pathSegments[count($pathSegments) - 2];
            $hash = $pathSegments[count($pathSegments) - 1];

            // Determine user type based on roles
            $userType = $notifiable->hasRole('student') ? 'B2C' : 'B2B';

            // Build the frontend URL with locale and scope
            $spaUrl = $this->buildVerificationUrl($notifiable) .
                      '?id=' . urlencode($id) .
                      '&hash=' . urlencode($hash) .
                      '&type=' . urlencode($userType) .
                      '&' . $query;

            return (new MailMessage)
                ->subject('Verifieer je E-mailadres - Rijbewijs Guru')
                ->view('emails.verify-email', ['url' => $spaUrl]);
        });

        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            // Build the frontend URL with the reset token
            $frontendUrl = rtrim(config('app.frontend_url'), '/') .
                          config('app.frontend_reset_password_path') .
                          '?token=' . urlencode($token) .
                          '&email=' . urlencode($notifiable->getEmailForPasswordReset()) . 
                          '&type=B2B';

            return (new MailMessage)
                ->subject('Wachtwoord Resetten - Rijbewijs Guru')
                ->view('emails.reset-password', ['resetUrl' => $frontendUrl]);
        });
    }

    /**
     * Build dynamic verification URL based on user role and locale
     *
     * @param object $notifiable The user being notified
     * @return string Complete URL with locale and scope replaced
     */
    private function buildVerificationUrl(object $notifiable): string
    {
        $locale = app()->getLocale();
        $scope = $notifiable->hasRole('student') ? 'member' : 'partner';
        
        $pathTemplate = config('app.frontend_verification_path');
        $path = str_replace(
            ['{locale}', '{scope}'],
            [$locale, $scope],
            $pathTemplate
        );
        
        return rtrim(config('app.frontend_url'), '/') . $path;
    }
}
