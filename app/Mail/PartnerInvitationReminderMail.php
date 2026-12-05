<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PartnerInvitationReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public $partnerName;
    public $studentName;
    public $studentEmail;
    public $invitedOn;
    public $expiresOn;
    public $dashboardUrl;

    /**
     * Create a new message instance.
     */
    public function __construct(
        string $partnerName,
        string $studentName,
        string $studentEmail,
        string $invitedOn,
        string $expiresOn
    ) {
        $this->partnerName = $partnerName;
        $this->studentName = $studentName;
        $this->studentEmail = $studentEmail;
        $this->invitedOn = $invitedOn;
        $this->expiresOn = $expiresOn;
        $this->dashboardUrl = rtrim(config('app.frontend_url'), '/') . '/partner/students';
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('emails.subjects.partner_invitation_reminder'),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            html: 'emails.partner-invitation-reminder',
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
