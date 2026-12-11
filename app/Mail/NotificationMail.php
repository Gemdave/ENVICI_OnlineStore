<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class NotificationMail extends Mailable
{
    // Every notification is a subject, a few lines of text and an optional button.
    public function __construct(
        public string $mailSubject,
        public array $lines,
        public ?string $actionLabel = null,
        public ?string $actionUrl = null,
    ) {
    }

    // Set the email subject.
    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->mailSubject);
    }

    // Use the shared notification template.
    public function content(): Content
    {
        return new Content(view: 'emails.notice');
    }
}
