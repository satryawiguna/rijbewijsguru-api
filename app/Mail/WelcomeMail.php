<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public $userName;
    public $planName;
    public $loginCode;
    public $expiryDate;
    public $dashboardUrl;

    /**
     * Create a new message instance.
     */
    public function __construct(
        string $userName,
        string $planName,
        ?string $loginCode = null,
        string $expiryDate,
        ?string $dashboardUrl = null
    ) {
        $this->userName = $userName;
        $this->planName = $planName;
        $this->loginCode = $loginCode;
        $this->expiryDate = $expiryDate;
        $this->dashboardUrl = $dashboardUrl ?? rtrim(config('app.frontend_url'), '/') . '/dashboard';
        
        // Add login code to dashboard URL if provided
        if ($this->loginCode) {
            $this->dashboardUrl .= '?code=' . urlencode($this->loginCode);
        }
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('emails.subjects.welcome'),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            html: 'emails.welcome',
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
