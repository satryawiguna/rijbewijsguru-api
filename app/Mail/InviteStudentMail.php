<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InviteStudentMail extends Mailable
{
    use Queueable, SerializesModels;

    public $studentName;
    public $partnerName;
    public $acceptInvitationUrl;

    /**
     * Create a new message instance.
     */
    public function __construct(
        string $studentName,
        string $partnerName,
        string $partnerStudentId,
        string $locale = 'en'
    ) {
        $this->studentName = $studentName;
        $this->partnerName = $partnerName;
        
        // Build accept invitation URL
        $frontendUrl = rtrim(config('app.frontend_url'), '/');
        $path = str_replace('{locale}', $locale, config('app.frontend_accept_invitation_path'));
        $this->acceptInvitationUrl = $frontendUrl . $path . '?invitation_id=' . urlencode($partnerStudentId);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('emails.subjects.invite_student'),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            html: 'emails.invite-student',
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
