<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Admin → all staff broadcast, sent by email in addition to the in-app bell
 * notification. Plain HTML view (same approach as the exam reminders) so it
 * renders everywhere without a mail template engine.
 */
class StaffBroadcastMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $title,
        public string $body,
        public string $authorName,
        public string $schoolName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "📣 {$this->title}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.staff-broadcast',
        );
    }
}
