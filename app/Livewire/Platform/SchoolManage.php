<?php

namespace App\Livewire\Platform;

use App\Enums\DatabaseStrategy;
use App\Enums\SchoolStatus;
use App\Models\School;
use App\Models\SubscriptionPlan;
use App\Services\PlatformActivityLogService;
use App\Services\PlanLimitService;
use App\Services\SubscriptionService;
use App\Services\TenantDatabaseManager;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Manage School')]
class SchoolManage extends Component
{
    public School $school;

    public string $name = '';

    public string $email = '';

    public string $status = '';

    public ?int $planId = null;

    public string $billingCycle = 'monthly';

    public string $databaseStrategy = 'shared';

    public function mount(School $school): void
    {
        abort_unless(auth()->user()?->can('schools.manage'), 403);

        $this->school = $school->load(['subscriptionPlan', 'activeSubscription.subscriptionPlan']);
        $this->name = $school->name;
        $this->email = $school->email ?? '';
        $this->status = $school->status->value;
        $this->planId = $school->subscription_plan_id;
        $this->databaseStrategy = $school->database_strategy?->value ?? 'shared';
    }

    public function save(): void
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'status' => 'required|string',
            'databaseStrategy' => 'required|in:shared,dedicated',
        ]);

        $strategy = DatabaseStrategy::from($this->databaseStrategy);
        $data = [
            'name' => $this->name,
            'email' => $this->email,
            'status' => SchoolStatus::from($this->status),
            'database_strategy' => $strategy,
        ];

        if ($strategy === DatabaseStrategy::Dedicated && ! $this->school->database_connection) {
            $provisioned = app(TenantDatabaseManager::class)->provisionDedicatedDatabase($this->school);
            $data['database_connection'] = $provisioned['connection'];
        }

        $this->school->update($data);
        app(PlatformActivityLogService::class)->log(
            "Updated school settings: {$this->school->name}",
            $this->school,
            ['status' => $this->status, 'database_strategy' => $this->databaseStrategy],
        );
        $this->dispatch('toast', type: 'success', message: 'School updated.');
    }

    public function activatePlan(SubscriptionService $subscriptions): void
    {
        $this->validate([
            'planId' => 'required|exists:subscription_plans,id',
            'billingCycle' => 'required|in:monthly,6_months,yearly,2_years,5_years',
        ]);

        $plan = SubscriptionPlan::findOrFail($this->planId);
        $subscriptions->activatePlan($this->school->fresh(), $plan, $this->billingCycle);
        $this->school->refresh()->load(['subscriptionPlan', 'activeSubscription.subscriptionPlan']);
        app(PlatformActivityLogService::class)->log(
            "Activated plan “{$plan->name}” ({$this->billingCycle}) for {$this->school->name}",
            $this->school,
            ['plan' => $plan->code, 'billing_cycle' => $this->billingCycle],
        );
        $this->dispatch('toast', type: 'success', message: 'Plan activated and invoice created.');
    }

    public function render(PlanLimitService $limits, SubscriptionService $subscriptions)
    {
        app(PlanLimitService::class)->snapshotUsage($this->school);

        return view('livewire.platform.school-manage', [
            'plans' => SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get(),
            'usage' => $limits->usage($this->school),
            'planLimits' => $limits->limits($this->school),
            'canOperate' => $subscriptions->tenantCanOperate($this->school),
            'subscription' => $subscriptions->resolveSubscription($this->school),
        ]);
    }
}
