<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomSubscriptionApprovedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $requestCode;
    public $partnerName;
    public $approvedSlots;
    public $approvedPrice;
    public $billingUrl;

    /**
     * Create a new message instance.
     */
    public function __construct(
        string $requestCode,
        string $partnerName,
        int $approvedSlots,
        float $approvedPrice
    ) {
        $this->requestCode = $requestCode;
        $this->partnerName = $partnerName;
        $this->approvedSlots = $approvedSlots;
        $this->approvedPrice = $approvedPrice;
        
        // Construct billing URL using env variable
        $frontendUrl = rtrim(config('app.frontend_url'), '/');
        $billingPath = config('app.frontend_billing_path', '/{locale}/{scope}/billing');
        
        // Replace placeholders with actual values
        $billingPath = str_replace('{locale}', 'nl', $billingPath);
        $billingPath = str_replace('{scope}', 'partner', $billingPath);
        
        $this->billingUrl = $frontendUrl . $billingPath;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('emails.subjects.custom_subscription_approved', [], 'nl'),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.custom-subscription-approved',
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
