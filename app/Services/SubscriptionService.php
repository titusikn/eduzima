<?php

namespace App\Services;

use App\Enums\PlatformInvoiceStatus;
use App\Enums\SchoolStatus;
use App\Enums\SubscriptionStatus;
use App\Models\PlatformInvoice;
use App\Models\School;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class SubscriptionService
{
    public function upgradeQuote(
        School $school,
        SubscriptionPlan $targetPlan,
        string $billingCycle = 'monthly',
    ): array {
        $baseAmount = $targetPlan->priceForDuration($billingCycle);
        $current = $this->resolveSubscription($school);

        $remainingDays = 0;
        $credit = 0.0;

        if (
            $current
            && $current->status === SubscriptionStatus::Active
            && $current->ends_at
            && $current->ends_at->isFuture()
            && $current->amount > 0
        ) {
            $totalDays = max(1, (int) ($current->starts_at?->diffInDays($current->ends_at) ?? 0));
            $remainingDays = (int) now()->diffInDays($current->ends_at);
            $remainingDays = max(0, $remainingDays);
            $dailyRate = (float) $current->amount / $totalDays;
            $credit = round($dailyRate * $remainingDays, 2);
        }

        $payable = round(max(0, $baseAmount - $credit), 2);

        return [
            'base_amount' => round($baseAmount, 2),
            'credit_amount' => $credit,
            'payable_amount' => $payable,
            'remaining_days' => $remainingDays,
        ];
    }

    public function planForSchool(School $school): ?SubscriptionPlan
    {
        return $school->subscriptionPlan
            ?? $school->activeSubscription?->subscriptionPlan
            ?? SubscriptionPlan::query()->where('code', config('saas.default_plan_code'))->first();
    }

    public function tenantCanOperate(School $school): bool
    {
        if (in_array($school->status, [SchoolStatus::Suspended, SchoolStatus::Inactive], true)) {
            return false;
        }

        $subscription = $this->resolveSubscription($school);

        if ($subscription?->isActive()) {
            if ($subscription->onTrial()) {
                return true;
            }

            if ($subscription->ends_at && $subscription->ends_at->isPast()) {
                return false;
            }

            return true;
        }

        if ($school->trial_ends_at && $school->trial_ends_at->isFuture()) {
            return true;
        }

        return false;
    }

    public function resolveSubscription(School $school): ?Subscription
    {
        return $school->activeSubscription
            ?? $school->subscriptions()->latest()->first();
    }

    public function startTrial(School $school, ?SubscriptionPlan $plan = null): Subscription
    {
        $plan ??= SubscriptionPlan::query()
            ->where('code', config('saas.default_plan_code'))
            ->where('is_active', true)
            ->firstOrFail();

        $trialDays = $plan->trial_days ?: config('saas.trial_days');
        $trialEnds = now()->addDays($trialDays);

        return DB::transaction(function () use ($school, $plan, $trialEnds) {
            $school->update([
                'subscription_plan_id' => $plan->id,
                'status' => SchoolStatus::Trial,
                'trial_ends_at' => $trialEnds,
                'onboarded_at' => $school->onboarded_at ?? now(),
            ]);

            return Subscription::query()->create([
                'school_id' => $school->id,
                'subscription_plan_id' => $plan->id,
                'plan' => $plan->code,
                'status' => SubscriptionStatus::Trialing,
                'amount' => 0,
                'billing_cycle' => 'monthly',
                'starts_at' => now(),
                'trial_ends_at' => $trialEnds,
                'ends_at' => $trialEnds,
            ]);
        });
    }

    public function activatePlan(
        School $school,
        SubscriptionPlan $plan,
        string $billingCycle = 'monthly',
        ?Carbon $endsAt = null,
        bool $createInvoice = true,
    ): Subscription {
        if (! array_key_exists($billingCycle, SubscriptionPlan::BILLING_DURATIONS)) {
            throw ValidationException::withMessages([
                'billingCycle' => ['Invalid billing cycle selected.'],
            ]);
        }

        return DB::transaction(function () use ($school, $plan, $billingCycle, $endsAt, $createInvoice) {
            if ($createInvoice) {
                $this->voidPendingUpgradeInvoices($school);
            }

            $school->subscriptions()
                ->whereIn('status', [SubscriptionStatus::Active, SubscriptionStatus::Trialing])
                ->update(['status' => SubscriptionStatus::Canceled, 'canceled_at' => now()]);

            $months = SubscriptionPlan::durationMonths($billingCycle);
            $amount = $plan->priceForDuration($billingCycle);
            $endsAt ??= now()->addMonths($months);

            $subscription = Subscription::query()->create([
                'school_id' => $school->id,
                'subscription_plan_id' => $plan->id,
                'plan' => $plan->code,
                'status' => SubscriptionStatus::Active,
                'amount' => $amount,
                'billing_cycle' => $billingCycle,
                'starts_at' => now(),
                'ends_at' => $endsAt,
            ]);

            $school->update([
                'subscription_plan_id' => $plan->id,
                'status' => SchoolStatus::Active,
                'trial_ends_at' => null,
            ]);

            if ($createInvoice) {
                $this->createInvoice($school, $subscription, $amount, $billingCycle, $plan);
            }

            if ($plan->allows_dedicated_database) {
                app(TenantDatabaseManager::class)->provisionDedicatedDatabase($school);
            }

            return $subscription;
        });
    }

    public function suspendSchool(School $school): void
    {
        $school->update(['status' => SchoolStatus::Suspended]);
        $school->subscriptions()
            ->whereIn('status', [SubscriptionStatus::Active, SubscriptionStatus::Trialing])
            ->update(['status' => SubscriptionStatus::Expired]);
    }

    public function reactivateSchool(School $school): void
    {
        $school->update(['status' => SchoolStatus::Active]);
    }

    public function reactivateSubscription(Subscription $subscription): Subscription
    {
        $months = SubscriptionPlan::durationMonths($subscription->billing_cycle ?? 'monthly');

        return DB::transaction(function () use ($subscription, $months) {
            $subscription->update([
                'status' => SubscriptionStatus::Active,
                'canceled_at' => null,
                'starts_at' => now(),
                'ends_at' => now()->addMonths($months),
            ]);

            $school = $subscription->school()->first();
            if ($school) {
                $school->update([
                    'status' => SchoolStatus::Active,
                    'subscription_plan_id' => $subscription->subscription_plan_id,
                    'trial_ends_at' => null,
                ]);
            }

            return $subscription->fresh(['school']);
        });
    }

    public function requestPlanUpgrade(
        School $school,
        SubscriptionPlan $plan,
        string $billingCycle = 'monthly',
        ?string $paymentMethod = null,
    ): PlatformInvoice {
        if (! array_key_exists($billingCycle, SubscriptionPlan::BILLING_DURATIONS)) {
            throw ValidationException::withMessages([
                'billingCycle' => ['Invalid billing cycle selected.'],
            ]);
        }

        if (! $plan->is_active) {
            throw ValidationException::withMessages([
                'plan' => ['Selected subscription plan is not active.'],
            ]);
        }

        $existingPendingInvoice = PlatformInvoice::query()
            ->where('school_id', $school->id)
            ->where('status', PlatformInvoiceStatus::Pending)
            ->whereNull('subscription_id')
            ->where('meta->requested_plan_id', $plan->id)
            ->where('meta->billing_cycle', $billingCycle)
            ->first();

        if ($existingPendingInvoice) {
            return $existingPendingInvoice;
        }

        $quote = $this->upgradeQuote($school, $plan, $billingCycle);

        $prefix = config('saas.invoice_prefix', 'SS-');

        return PlatformInvoice::query()->create([
            'school_id' => $school->id,
            'subscription_id' => null,
            'invoice_number' => $prefix.strtoupper(Str::random(8)),
            'amount' => $quote['payable_amount'],
            'currency' => $plan->currency ?? config('saas.currency', 'USD'),
            'status' => PlatformInvoiceStatus::Pending,
            'description' => 'Upgrade request: '.$plan->name.' ('.SubscriptionPlan::durationLabel($billingCycle).')',
            'period_start' => now()->toDateString(),
            'period_end' => null,
            'meta' => [
                'requested_plan_id' => $plan->id,
                'requested_plan_code' => $plan->code,
                'billing_cycle' => $billingCycle,
                'payment_method' => $paymentMethod,
                'base_amount' => $quote['base_amount'],
                'credit_amount' => $quote['credit_amount'],
                'payable_amount' => $quote['payable_amount'],
                'remaining_days' => $quote['remaining_days'],
            ],
        ]);
    }

    public function completePlanInvoice(PlatformInvoice $invoice): Subscription
    {
        if ($invoice->status === PlatformInvoiceStatus::Paid && $invoice->subscription) {
            return $invoice->subscription;
        }

        $meta = $invoice->meta ?? [];
        $planId = $meta['requested_plan_id'] ?? null;
        $billingCycle = $meta['billing_cycle'] ?? 'monthly';

        if (! $planId) {
            throw new RuntimeException('Invoice does not contain requested plan details.');
        }

        $plan = SubscriptionPlan::findOrFail($planId);
        $school = $invoice->school()->firstOrFail();

        return DB::transaction(function () use ($invoice, $school, $plan, $billingCycle) {
            $subscription = $this->activatePlan($school, $plan, $billingCycle, createInvoice: false);

            $invoice->update([
                'subscription_id' => $subscription->id,
                'status' => PlatformInvoiceStatus::Paid,
                'paid_at' => now(),
                'period_end' => $subscription->ends_at?->toDateString(),
            ]);

            $this->voidDuplicatePendingInvoices($school, $subscription->id, $invoice->id);

            return $subscription;
        });
    }

    public function completeInvoicePayment(PlatformInvoice $invoice): PlatformInvoice|Subscription
    {
        if ($invoice->status === PlatformInvoiceStatus::Paid) {
            return $invoice->subscription ?? $invoice;
        }

        if (($invoice->meta['requested_plan_id'] ?? null) && ! $invoice->subscription_id) {
            return $this->completePlanInvoice($invoice);
        }

        return DB::transaction(function () use ($invoice) {
            $invoice->update([
                'status' => PlatformInvoiceStatus::Paid,
                'paid_at' => now(),
            ]);

            return $invoice->fresh(['subscription.subscriptionPlan']);
        });
    }

    protected function createInvoice(
        School $school,
        Subscription $subscription,
        float $amount,
        string $billingCycle,
        ?SubscriptionPlan $plan = null,
    ): PlatformInvoice {
        $prefix = config('saas.invoice_prefix', 'SS-');
        $plan ??= $subscription->subscriptionPlan
            ?: ($subscription->plan ? SubscriptionPlan::where('code', $subscription->plan)->first() : null);

        return PlatformInvoice::query()->create([
            'school_id' => $school->id,
            'subscription_id' => $subscription->id,
            'invoice_number' => $prefix.strtoupper(Str::random(8)),
            'amount' => $amount,
            'currency' => $plan?->currency ?? config('saas.currency', 'USD'),
            'status' => PlatformInvoiceStatus::Pending,
            'description' => (($plan?->name ?? strtoupper((string) $subscription->plan))." plan ({$billingCycle})"),
            'period_start' => now()->toDateString(),
            'period_end' => $subscription->ends_at?->toDateString(),
        ]);
    }

    protected function voidPendingUpgradeInvoices(School $school): void
    {
        PlatformInvoice::query()
            ->where('school_id', $school->id)
            ->where('status', PlatformInvoiceStatus::Pending)
            ->whereNull('subscription_id')
            ->whereNotNull('meta->requested_plan_id')
            ->update(['status' => PlatformInvoiceStatus::Void]);
    }

    protected function voidDuplicatePendingInvoices(School $school, int $subscriptionId, int $keepInvoiceId): void
    {
        PlatformInvoice::query()
            ->where('school_id', $school->id)
            ->where('subscription_id', $subscriptionId)
            ->where('status', PlatformInvoiceStatus::Pending)
            ->where('id', '!=', $keepInvoiceId)
            ->update(['status' => PlatformInvoiceStatus::Void]);
    }
}
