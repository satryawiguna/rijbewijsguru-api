<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BadgeEarnedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $studentName;
    public $badgeName;
    public $badgeDescription;
    public $badgeImageUrl;
    public $dashboardUrl;

    /**
     * Create a new message instance.
     */
    public function __construct(
        string $studentName,
        string $badgeName,
        string $badgeDescription,
        ?string $badgeImageUrl = null,
        ?string $dashboardUrl = null
    ) {
        $this->studentName = $studentName;
        $this->badgeName = $badgeName;
        $this->badgeDescription = $badgeDescription;
        $this->badgeImageUrl = $badgeImageUrl;
        $this->dashboardUrl = $dashboardUrl ?? rtrim(config('app.frontend_url'), '/') . '/dashboard';
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('emails.subjects.badge_earned'),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            html: 'emails.badge-earned',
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
