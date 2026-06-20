<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Enums\SchoolStatus;
use App\Mail\SchoolReengagementMailable;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Mail;

class SchoolReengagementService
{
    public function __construct(
        protected SmsGatewayService $sms,
        protected SchedulerMessageTemplateService $messageTemplates,
    ) {}

    /**
     * @return array{schools: int, emails: int, sms: int, skipped: int}
     */
    public function sendScheduledMessages(): array
    {
        $stats = ['schools' => 0, 'emails' => 0, 'sms' => 0, 'skipped' => 0];

        foreach ($this->eligibleSchoolsQuery()->cursor() as $school) {
            if (! $this->shouldSend($school)) {
                $stats['skipped']++;

                continue;
            }

            $content = $this->messageContent($school);
            $emailed = false;
            $texted = false;

            foreach ($this->resolveEmails($school) as $email) {
                try {
                    Mail::to($email)->send(new SchoolReengagementMailable(
                        $school,
                        $content['subject'],
                        $content['body'],
                        $content['action_url'],
                        $content['action_label'],
                    ));
                    $stats['emails']++;
                    $emailed = true;
                } catch (\Throwable) {
                    // Continue with other channels.
                }
            }

            if (filled($school->phone)) {
                try {
                    $result = $this->sms->send($school->phone, $content['sms']);
                    if ($result['ok'] ?? false) {
                        $stats['sms']++;
                        $texted = true;
                    }
                } catch (\Throwable) {
                    // Continue.
                }
            }

            if ($emailed || $texted) {
                $stats['schools']++;
                $this->markSent($school, $emailed, $texted);
            } else {
                $stats['skipped']++;
            }
        }

        return $stats;
    }

    /** @return Builder<School> */
    public function eligibleSchoolsQuery(): Builder
    {
        return School::query()
            ->where(function (Builder $query) {
                $query->whereIn('status', [SchoolStatus::Inactive, SchoolStatus::Suspended])
                    ->orWhere(function (Builder $trialQuery) {
                        $trialQuery->where('status', SchoolStatus::Trial)
                            ->whereNotNull('trial_ends_at')
                            ->where('trial_ends_at', '<', now());
                    });
            })
            ->where(function (Builder $query) {
                $query->where(function (Builder $emailQuery) {
                    $emailQuery->whereNotNull('email')->where('email', '!=', '');
                })->orWhere(function (Builder $phoneQuery) {
                    $phoneQuery->whereNotNull('phone')->where('phone', '!=', '');
                });
            });
    }

    protected function shouldSend(School $school): bool
    {
        $cooldownDays = (int) config('saas.reengagement_cooldown_days', 7);
        $lastSent = data_get($school->settings, 'reengagement_last_sent_at');

        if (! $lastSent) {
            return true;
        }

        return now()->diffInDays(\Carbon\Carbon::parse($lastSent)) >= $cooldownDays;
    }

    protected function markSent(School $school, bool $emailed, bool $texted): void
    {
        $settings = $school->settings ?? [];
        $settings['reengagement_last_sent_at'] = now()->toIso8601String();
        $settings['reengagement_last_channels'] = array_values(array_filter([
            $emailed ? 'email' : null,
            $texted ? 'sms' : null,
        ]));

        $school->update(['settings' => $settings]);
    }

    /** @return list<string> */
    protected function resolveEmails(School $school): array
    {
        $emails = [];

        if ($school->email && filter_var($school->email, FILTER_VALIDATE_EMAIL)) {
            $emails[] = strtolower(trim($school->email));
        }

        User::query()
            ->where('school_id', $school->id)
            ->whereHas('roles', fn ($q) => $q->where('name', RoleName::SchoolAdmin->value))
            ->whereNotNull('email')
            ->pluck('email')
            ->each(function (string $email) use (&$emails) {
                $email = strtolower(trim($email));
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $emails[] = $email;
                }
            });

        return array_values(array_unique($emails));
    }

    /** @return array{subject: string, body: string, sms: string, action_url: string, action_label: string} */
    protected function messageContent(School $school): array
    {
        return $this->messageTemplates->reengagementContent($school);
    }
}
