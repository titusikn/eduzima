<?php

namespace App\Services;

use App\Models\School;
use App\Models\SchoolCommunicationUsage;
use Illuminate\Validation\ValidationException;

class CommunicationQuotaService
{
    public const LIMIT_MESSAGE = 'Monthly limit exceeded. Add your personal SMTP details or upgrade your plan.';

    public function __construct(
        protected SubscriptionService $subscriptions,
        protected SchoolMailerService $mailers,
        protected SchoolSmsConfigService $schoolSms,
    ) {}

    public function usesPlatformMail(School $school): bool
    {
        return ! $this->mailers->hasConfiguredSmtp($school);
    }

    public function usesPlatformSms(School $school): bool
    {
        return ! $this->schoolSms->hasConfiguredSms($school);
    }

    public function monthlyLimit(School $school, string $metric): ?int
    {
        $plan = $this->subscriptions->planForSchool($school);
        $cap = $plan?->limit($metric);

        return $cap === null ? null : (int) $cap;
    }

    public function monthlyUsage(School $school, string $metric): int
    {
        return (int) SchoolCommunicationUsage::query()
            ->where('school_id', $school->id)
            ->where('metric', $metric)
            ->where('period', $this->currentPeriod())
            ->value('count');
    }

    public function remaining(School $school, string $metric): ?int
    {
        $cap = $this->monthlyLimit($school, $metric);

        if ($cap === null) {
            return null;
        }

        return max(0, $cap - $this->monthlyUsage($school, $metric));
    }

    public function withinLimit(School $school, string $metric, int $count = 1): bool
    {
        $cap = $this->monthlyLimit($school, $metric);

        if ($cap === null) {
            return true;
        }

        return ($this->monthlyUsage($school, $metric) + $count) <= $cap;
    }

    public function assertCanSend(School $school, string $metric, int $count = 1): void
    {
        if ($this->withinLimit($school, $metric, $count)) {
            return;
        }

        throw ValidationException::withMessages([
            'quota' => self::LIMIT_MESSAGE,
        ]);
    }

    public function recordPlatformSend(School $school, string $metric, int $count = 1): void
    {
        if ($count < 1) {
            return;
        }

        $record = SchoolCommunicationUsage::query()->firstOrCreate(
            [
                'school_id' => $school->id,
                'metric' => $metric,
                'period' => $this->currentPeriod(),
            ],
            ['count' => 0],
        );

        $record->increment('count', $count);
    }

    /**
     * @return array{
     *     emails_per_month: array{used: int, limit: ?int, remaining: ?int, uses_platform: bool},
     *     sms_per_month: array{used: int, limit: ?int, remaining: ?int, uses_platform: bool},
     * }
     */
    public function summary(School $school): array
    {
        return [
            'emails_per_month' => $this->metricSummary($school, 'emails_per_month', $this->usesPlatformMail($school)),
            'sms_per_month' => $this->metricSummary($school, 'sms_per_month', $this->usesPlatformSms($school)),
        ];
    }

    protected function metricSummary(School $school, string $metric, bool $usesPlatform): array
    {
        $limit = $this->monthlyLimit($school, $metric);
        $used = $usesPlatform ? $this->monthlyUsage($school, $metric) : 0;

        return [
            'used' => $used,
            'limit' => $limit,
            'remaining' => $limit === null ? null : max(0, $limit - $used),
            'uses_platform' => $usesPlatform,
        ];
    }

    protected function currentPeriod(): string
    {
        return now()->format('Y-m');
    }
}
