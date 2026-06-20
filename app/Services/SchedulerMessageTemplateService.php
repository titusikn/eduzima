<?php

namespace App\Services;

use App\Enums\SchoolStatus;
use App\Models\PlatformInvoice;
use App\Models\PlatformSetting;
use App\Models\School;
use App\Models\Subscription;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
class SchedulerMessageTemplateService
{
    public function profiles(): array
    {
        return config('scheduler.message_profiles', []);
    }

    public function profileForJob(string $jobKey): ?string
    {
        foreach ($this->profiles() as $profileKey => $profile) {
            if (in_array($jobKey, $profile['job_keys'] ?? [], true)) {
                return $profileKey;
            }
        }

        return null;
    }

    /** @return array<string, string> */
    public function get(string $profileKey): array
    {
        $defaults = config("scheduler.message_profiles.{$profileKey}.defaults", []);

        if (! Schema::hasTable('platform_settings')) {
            return $defaults;
        }

        $stored = PlatformSetting::getValue("scheduler.messages.{$profileKey}", []);

        if (! is_array($stored)) {
            return $defaults;
        }

        return array_merge($defaults, $stored);
    }

    /** @param array<string, string> $messages */
    public function save(string $profileKey, array $messages): void
    {
        $defaults = config("scheduler.message_profiles.{$profileKey}.defaults", []);
        $filtered = [];

        foreach ($defaults as $field => $default) {
            if (array_key_exists($field, $messages)) {
                $filtered[$field] = trim((string) $messages[$field]);
            }
        }

        PlatformSetting::setValue("scheduler.messages.{$profileKey}", $filtered);
    }

    public function render(string $template, array $variables): string
    {
        $replacements = [];
        foreach ($variables as $key => $value) {
            $replacements['{'.$key.'}'] = (string) $value;
        }

        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }

    /** @return array{title: string, message: string} */
    public function billingUnpaidSingle(PlatformInvoice $invoice, School $school): array
    {
        $templates = $this->get('billing_reminders');

        return [
            'title' => $this->render($templates['unpaid_title_single'] ?? 'Unpaid subscription invoice', [
                'school_name' => $school->name,
                'invoice_number' => $invoice->invoice_number,
            ]),
            'message' => $this->render($templates['unpaid_message_single'] ?? '', [
                'school_name' => $school->name,
                'invoice_number' => $invoice->invoice_number,
                'currency' => $invoice->currency,
                'amount' => number_format((float) $invoice->amount, 2),
            ]),
        ];
    }

    /** @return array{title: string, message: string} */
    public function billingUnpaidMultiple(School $school, Collection $invoices): array
    {
        $templates = $this->get('billing_reminders');
        $count = $invoices->count();
        $currency = $invoices->first()?->currency ?? config('saas.currency', 'USD');
        $total = number_format((float) $invoices->sum('amount'), 2);
        $latest = $invoices->first();

        $vars = [
            'school_name' => $school->name,
            'count' => (string) $count,
            'currency' => $currency,
            'total' => $total,
            'invoice_number' => $latest?->invoice_number ?? '',
        ];

        if ($count === 1) {
            return $this->billingUnpaidSingle($latest, $school);
        }

        return [
            'title' => $this->render($templates['unpaid_title_multiple'] ?? '{count} unpaid subscription invoices', $vars),
            'message' => $this->render($templates['unpaid_message_multiple'] ?? '', $vars),
        ];
    }

    /** @return array{title: string, message: string} */
    public function billingExpiring(School $school, Subscription $subscription, int $daysRemaining): array
    {
        $templates = $this->get('billing_reminders');
        $planName = $subscription->subscriptionPlan?->name
            ?? strtoupper((string) $subscription->plan);

        return [
            'title' => $this->render($templates['expiring_title'] ?? 'Subscription expiring soon', [
                'school_name' => $school->name,
            ]),
            'message' => $this->render($templates['expiring_message'] ?? '', [
                'school_name' => $school->name,
                'plan_name' => $planName,
                'days_remaining' => (string) $daysRemaining,
                'expiry_date' => $subscription->ends_at?->format('M d, Y') ?? '',
            ]),
        ];
    }

    /** @return array{subject: string, body: string, sms: string, action_url: string, action_label: string} */
    public function reengagementContent(School $school): array
    {
        $templates = $this->get('school_reengagement');
        $appName = config('app.name');
        $actionUrl = route('login');

        $introKey = match ($school->status) {
            SchoolStatus::Suspended => 'email_intro_suspended',
            SchoolStatus::Inactive => 'email_intro_inactive',
            SchoolStatus::Trial => 'email_intro_trial',
            default => 'email_intro_default',
        };

        $intro = $this->render($templates[$introKey] ?? '', [
            'school_name' => $school->name,
            'app_name' => $appName,
        ]);

        $body = implode("\n\n", array_filter([
            $intro,
            $templates['email_body_paragraph_2'] ?? null,
            $templates['email_body_paragraph_3'] ?? null,
            $templates['email_body_paragraph_4'] ?? null,
        ]));

        $body = $this->render($body, [
            'school_name' => $school->name,
            'app_name' => $appName,
            'login_url' => $actionUrl,
        ]);

        $sms = $this->render($templates['sms_body'] ?? '', [
            'school_name' => $school->name,
            'app_name' => $appName,
            'login_url' => $actionUrl,
        ]);

        return [
            'subject' => $this->render($templates['email_subject'] ?? "We'd love to have {school_name} back on {app_name}", [
                'school_name' => $school->name,
                'app_name' => $appName,
            ]),
            'body' => $body,
            'sms' => mb_substr($sms, 0, 480),
            'action_url' => $actionUrl,
            'action_label' => $templates['email_action_label'] ?? 'Sign in to your school portal',
        ];
    }

    /** @return list<array{key: string, label: string, type: string, placeholder: string, hint: string}> */
    public function fieldsForProfile(string $profileKey): array
    {
        return config("scheduler.message_profiles.{$profileKey}.fields", []);
    }
}
