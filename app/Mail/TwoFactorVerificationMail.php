<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TwoFactorVerificationMail extends Mailable
{
    use SerializesModels;

    public string $verificationCode;
    public string $userEmail;
    public int $expirationMinutes;

    /**
     * Create a new message instance.
     */
    public function __construct(string $verificationCode, string $userEmail, int $expirationMinutes = 10)
    {
        $this->verificationCode = $verificationCode;
        $this->userEmail = $userEmail;
        $this->expirationMinutes = $expirationMinutes;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('emails.subjects.two_factor'),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            html: 'emails.two-factor-verification',
            text: 'emails.two-factor-verification-text',
            with: [
                'verificationCode' => $this->verificationCode,
                'userEmail' => $this->userEmail,
                'expirationMinutes' => $this->expirationMinutes,
                'appName' => config('app.name'),
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}