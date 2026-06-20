<?php

namespace App\Mail;

use App\Models\Admission;
use App\Models\School;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdmissionSubmittedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Admission $admission,
        public School $school,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Application Received — '.$this->school->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.admissions.submitted',
        );
    }
}
