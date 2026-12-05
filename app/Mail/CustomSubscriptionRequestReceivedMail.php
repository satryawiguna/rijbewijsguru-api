<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomSubscriptionRequestReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $requestCode;
    public $partnerName;
    public $kvk;
    public $email;
    public $requestedSlots;
    public $notes;
    public $adminPanelUrl;

    /**
     * Create a new message instance.
     */
    public function __construct(
        string $requestCode,
        string $partnerName,
        string $kvk,
        string $email,
        int $requestedSlots,
        ?string $notes
    ) {
        $this->requestCode = $requestCode;
        $this->partnerName = $partnerName;
        $this->kvk = $kvk;
        $this->email = $email;
        $this->requestedSlots = $requestedSlots;
        $this->notes = $notes;
        $this->adminPanelUrl = config('app.frontend_url') . '/admin/custom-subscription-requests';
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('emails.subjects.custom_subscription_received', ['code' => $this->requestCode], 'nl'),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.custom-subscription-request-received',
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
