<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PlatformBroadcastMailable extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $broadcastSubject,
        public string $broadcastBody,
        public ?string $recipientName = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                config('mail.from.address'),
                config('mail.from.name', config('app.name')),
            ),
            subject: $this->broadcastSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.platform-broadcast',
            with: [
                'body' => $this->broadcastBody,
                'recipientName' => $this->recipientName,
            ],
        );
    }
}
