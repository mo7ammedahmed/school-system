<?php

namespace App\Mail;

use App\Models\Exam;
use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ExamReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  string  $schoolName  School name for the header.
     */
    public function __construct(
        public Exam $exam,
        public Student $student,
        public string $schoolName,
    ) {}

    public function envelope(): Envelope
    {
        $date = $this->exam->exam_date?->format('d M Y') ?? 'soon';

        return new Envelope(
            subject: "Exam reminder: {$this->exam->title} on {$date}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.exam-reminder',
        );
    }
}
