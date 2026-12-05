<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class ForgotPasswordVerification extends Notification
{
    use Queueable;

    public $token;

    /**
     * Create a new notification instance.
     */
    public function __construct($token)
    {
        $this->token = $token;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        // Build verification URL with locale and scope
        $verificationUrl = $this->buildVerificationUrl($notifiable) .
                          '?token=' . urlencode($this->token) .
                          '&email=' . urlencode($notifiable->email) .
                          '&type=B2C';

        return (new MailMessage)
            ->subject(__('emails.subjects.forgot_password_verification'))
            ->view('emails.forgot-password-verification', ['url' => $verificationUrl]);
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

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
