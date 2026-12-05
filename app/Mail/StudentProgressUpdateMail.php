<?php

namespace App\Mail;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StudentProgressUpdateMail extends Mailable
{
    use Queueable, SerializesModels;

    public $partnerName;
    public $students;
    public $reportPeriod;
    public $reportDate;
    public $dashboardUrl;

    /**
     * Create a new message instance.
     *
     * @param string $partnerName
     * @param array $students Array of student progress data
     * @param string $reportPeriod 'weekly' or 'monthly'
     * @param string $reportDate
     */
    public function __construct(
        string $partnerName,
        array $students,
        string $reportPeriod,
        string $reportDate
    ) {
        $this->partnerName = $partnerName;
        $this->students = $students;
        $this->reportPeriod = $reportPeriod;
        $this->reportDate = $reportDate;
        $this->dashboardUrl = rtrim(config('app.frontend_url'), '/') . '/partner/students';
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subject = $this->reportPeriod === 'weekly' 
            ? 'Wekelijks Voortgangsrapport Studenten 📊' 
            : 'Maandelijks Voortgangsrapport Studenten 📊';

        return new Envelope(
            subject: $subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            html: 'emails.student-progress-update',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        // Generate PDF
        $pdf = Pdf::loadView('pdf.student-progress-report', [
            'partnerName' => $this->partnerName,
            'students' => $this->students,
            'reportPeriod' => $this->reportPeriod,
            'reportDate' => $this->reportDate,
        ]);

        // Set PDF options for better rendering
        $pdf->setPaper('a4', 'portrait');
        $pdf->setOption('isHtml5ParserEnabled', true);
        $pdf->setOption('isRemoteEnabled', true);

        // Generate filename
        $periodType = $this->reportPeriod === 'weekly' ? 'Wekelijks' : 'Maandelijks';
        $sanitizedDate = str_replace('-', '_', $this->reportDate);
        $filename = "Voortgangsrapport_{$periodType}_{$sanitizedDate}.pdf";

        return [
            Attachment::fromData(fn () => $pdf->output(), $filename)
                ->withMime('application/pdf'),
        ];
    }
}
