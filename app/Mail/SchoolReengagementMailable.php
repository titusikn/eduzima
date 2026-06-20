<?php

namespace App\Mail;

use App\Models\School;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SchoolReengagementMailable extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public School $school,
        public string $headline,
        public string $messageBody,
        public string $actionUrl,
        public string $actionLabel,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                config('mail.from.address'),
                config('mail.from.name', config('app.name')),
            ),
            subject: $this->headline,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.school-reengagement',
            with: [
                'schoolName' => $this->school->name,
                'messageBody' => $this->messageBody,
                'actionUrl' => $this->actionUrl,
                'actionLabel' => $this->actionLabel,
                'appName' => config('app.name'),
            ],
        );
    }
}
