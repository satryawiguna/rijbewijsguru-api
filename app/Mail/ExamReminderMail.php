<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ExamReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public $studentName;
    public $examDate;
    public $daysUntilExam;
    public $successProbability;
    public $totalExams;
    public $passedExams;
    public $categories;
    public $weakestCategories;
    public $recommendation;
    public $dashboardUrl;

    /**
     * Create a new message instance.
     */
    public function __construct(
        string $studentName,
        string $examDate,
        int $daysUntilExam,
        int $successProbability,
        int $totalExams,
        int $passedExams,
        array $categories,
        array $weakestCategories,
        string $recommendation
    ) {
        $this->studentName = $studentName;
        $this->examDate = $examDate;
        $this->daysUntilExam = $daysUntilExam;
        $this->successProbability = $successProbability;
        $this->totalExams = $totalExams;
        $this->passedExams = $passedExams;
        $this->categories = $categories;
        $this->weakestCategories = $weakestCategories;
        $this->recommendation = $recommendation;
        $this->dashboardUrl = rtrim(config('app.frontend_url'), '/') . '/dashboard';
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('emails.subjects.exam_reminder', ['days' => $this->daysUntilExam]),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            html: 'emails.exam-reminder',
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
