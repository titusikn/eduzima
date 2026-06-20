<?php

namespace App\Services;

use App\Models\School;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

class SchoolMailDispatchService
{
    public function __construct(
        protected SchoolMailerService $mailers,
        protected CommunicationQuotaService $quota,
    ) {}

    public function send(School $school, string $to, Mailable $mailable): bool
    {
        if ($this->mailers->hasConfiguredSmtp($school)) {
            return $this->mailers->send($school, $to, $mailable);
        }

        $this->quota->assertCanSend($school, 'emails_per_month');

        try {
            Mail::to($to)->send($mailable);
            $this->quota->recordPlatformSend($school, 'emails_per_month');

            return true;
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::warning('Platform mail send failed', [
                'school_id' => $school->id,
                'to' => $to,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function providerLabel(School $school): string
    {
        return $this->mailers->hasConfiguredSmtp($school) ? 'school_smtp' : config('mail.default', 'platform');
    }
}
