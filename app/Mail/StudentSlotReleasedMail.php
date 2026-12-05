<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StudentSlotReleasedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $studentName;
    public $partnerName;
    public $releasedDate;

    /**
     * Create a new message instance.
     */
    public function __construct(
        string $studentName,
        string $partnerName,
        string $releasedDate
    ) {
        $this->studentName = $studentName;
        $this->partnerName = $partnerName;
        $this->releasedDate = $releasedDate;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('emails.subjects.slot_released'),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            html: 'emails.student-slot-released',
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
