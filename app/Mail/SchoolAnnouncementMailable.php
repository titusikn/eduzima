<?php

namespace App\Mail;

use App\Models\School;
use App\Models\SchoolAnnouncement;
use App\Services\SchoolMailerService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SchoolAnnouncementMailable extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public SchoolAnnouncement $announcement,
        public ?string $recipientName = null,
        public ?School $school = null,
    ) {}

    public function envelope(): Envelope
    {
        if ($this->school && app(SchoolMailerService::class)->hasConfiguredSmtp($this->school)) {
            $from = app(SchoolMailerService::class)->fromAddress($this->school);

            return new Envelope(
                from: new Address($from['address'], $from['name']),
                subject: $this->announcement->title,
            );
        }

        return new Envelope(
            from: new Address(
                config('mail.from.address'),
                config('mail.from.name', config('app.name')),
            ),
            subject: $this->announcement->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.school-announcement',
            with: [
                'announcement' => $this->announcement,
                'recipientName' => $this->recipientName,
            ],
        );
    }
}
