<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomSubscriptionRejectedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $requestCode;
    public $partnerName;
    public $rejectionReason;

    /**
     * Create a new message instance.
     */
    public function __construct(
        string $requestCode,
        string $partnerName,
        string $rejectionReason
    ) {
        $this->requestCode = $requestCode;
        $this->partnerName = $partnerName;
        $this->rejectionReason = $rejectionReason;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('emails.subjects.custom_subscription_rejected', [], 'nl'),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.custom-subscription-rejected',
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
