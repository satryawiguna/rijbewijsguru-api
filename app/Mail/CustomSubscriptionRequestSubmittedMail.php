<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomSubscriptionRequestSubmittedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $requestCode;
    public $partnerName;
    public $requestedSlots;
    public $contactUsUrl;

    /**
     * Create a new message instance.
     */
    public function __construct(
        string $requestCode,
        string $partnerName,
        int $requestedSlots
    ) {
        $this->requestCode = $requestCode;
        $this->partnerName = $partnerName;
        $this->requestedSlots = $requestedSlots;
        $this->contactUsUrl = config('app.frontend_url') . '/contact';
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('emails.subjects.custom_subscription_submitted', [], 'nl'),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.custom-subscription-request-submitted',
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
