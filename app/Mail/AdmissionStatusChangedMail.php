<?php

namespace App\Mail;

use App\Enums\AdmissionStatus;
use App\Models\Admission;
use App\Models\School;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdmissionStatusChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Admission $admission,
        public School $school,
        public AdmissionStatus $status,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Application Update — '.$this->status->label().' — '.$this->school->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.admissions.status-changed',
        );
    }
}
