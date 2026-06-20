<?php

namespace App\Services;

use App\Models\School;
use App\Models\Student;
use App\Models\SubscriptionPlan;
use App\Models\Teacher;
use App\Models\User;

class PlanLimitService
{
    public function __construct(
        protected SubscriptionService $subscriptions,
    ) {}

    public function usage(School $school): array
    {
        $quota = app(CommunicationQuotaService::class)->summary($school);

        return [
            'students' => Student::withoutGlobalScopes()->where('school_id', $school->id)->count(),
            'teachers' => Teacher::withoutGlobalScopes()->where('school_id', $school->id)->count(),
            'users' => User::query()->where('school_id', $school->id)->count(),
            'parents' => User::query()->where('school_id', $school->id)->role('parent')->count(),
            'emails_per_month' => $quota['emails_per_month']['used'],
            'sms_per_month' => $quota['sms_per_month']['used'],
        ];
    }

    public function limits(School $school): array
    {
        $plan = $this->subscriptions->planForSchool($school);

        if (! $plan) {
            return [];
        }

        return $plan->limits ?? [];
    }

    public function withinLimit(School $school, string $metric): bool
    {
        $limits = $this->limits($school);
        $cap = $limits[$metric] ?? null;

        if ($cap === null) {
            return true;
        }

        $usage = $this->usage($school);

        return ($usage[$metric] ?? 0) < (int) $cap;
    }

    public function remaining(School $school, string $metric): ?int
    {
        $limits = $this->limits($school);
        $cap = $limits[$metric] ?? null;

        if ($cap === null) {
            return null;
        }

        $usage = $this->usage($school);

        return max(0, (int) $cap - ($usage[$metric] ?? 0));
    }

    public function assertCanAdd(School $school, string $metric): void
    {
        if ($this->withinLimit($school, $metric)) {
            return;
        }

        $plan = $this->subscriptions->planForSchool($school);
        $cap = $plan?->limit($metric) ?? 0;

        abort(403, "Plan limit reached: maximum {$cap} {$metric}. Upgrade your subscription to add more.");
    }

    public function snapshotUsage(School $school): void
    {
        $usage = $this->usage($school);
        $date = now()->toDateString();

        foreach ($usage as $metric => $value) {
            $school->usageSnapshots()->updateOrCreate(
                ['metric' => $metric, 'period_date' => $date],
                ['value' => $value],
            );
        }
    }
}
