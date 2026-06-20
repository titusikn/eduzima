<?php

namespace App\Services;

use App\Models\School;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SchoolMailerService
{
    public function __construct(
        protected SchoolConfigurationService $configuration,
    ) {}

    public function emailSettings(School $school): array
    {
        return array_merge(
            $this->configuration->defaultEmail(),
            $this->configuration->getCachedSettings($school)['email'] ?? [],
        );
    }

    public function hasConfiguredSmtp(School $school): bool
    {
        $email = $this->emailSettings($school);

        if (! ($email['enabled'] ?? false)) {
            return false;
        }

        if (! filled($email['smtp_host'] ?? null)
            || ! filled($email['smtp_username'] ?? null)
            || ! filled($email['smtp_password'] ?? null)) {
            return false;
        }

        $from = trim((string) ($email['from_address'] ?? ''));

        return filter_var($from, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function mailerName(School $school): string
    {
        return 'school_'.$school->id;
    }

    public function fromAddress(School $school): array
    {
        $email = $this->emailSettings($school);

        return [
            'address' => $email['from_address'],
            'name' => filled($email['from_name'] ?? null) ? $email['from_name'] : $school->name,
        ];
    }

    public function registerMailer(School $school): string
    {
        $email = $this->emailSettings($school);
        $mailer = $this->mailerName($school);

        Config::set("mail.mailers.{$mailer}", [
            'transport' => 'smtp',
            'host' => $email['smtp_host'],
            'port' => (int) ($email['smtp_port'] ?? 587),
            'encryption' => $email['smtp_encryption'] ?: null,
            'username' => $email['smtp_username'],
            'password' => $email['smtp_password'],
            'timeout' => null,
            'local_domain' => parse_url((string) config('app.url'), PHP_URL_HOST),
        ]);

        return $mailer;
    }

    public function send(School $school, string $to, Mailable $mailable): bool
    {
        if (! $this->hasConfiguredSmtp($school)) {
            return false;
        }

        try {
            $mailer = $this->registerMailer($school);
            Mail::mailer($mailer)->to($to)->send($mailable);

            return true;
        } catch (Throwable $e) {
            Log::warning('School SMTP send failed', [
                'school_id' => $school->id,
                'to' => $to,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
