<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PortalBroadcastMailable extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $broadcastSubject,
        public string $broadcastBody,
        public ?string $recipientName = null,
        public ?string $actionUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        $portalName = config('cbt_portal.name', 'CBT Learning Portal');

        return new Envelope(
            from: new Address(
                config('mail.from.address'),
                $portalName,
            ),
            subject: $this->broadcastSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.portal-broadcast',
            with: [
                'body' => $this->broadcastBody,
                'recipientName' => $this->recipientName,
                'actionUrl' => $this->actionUrl,
                'portalName' => config('cbt_portal.name', 'CBT Learning Portal'),
            ],
        );
    }
}
