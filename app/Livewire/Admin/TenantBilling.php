<?php

namespace App\Livewire\Admin;

use App\Enums\PaymentGateway;
use App\Models\SubscriptionPlan;
use App\Services\PlanLimitService;
use App\Services\SchoolSettingsService;
use App\Services\SubscriptionService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Subscription & Billing')]
class TenantBilling extends Component
{
    public string $billingCycle = 'monthly';

    public ?int $selectedPlanId = null;

    public string $paymentMethod = 'paystack';

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->can('billing.view') || $user->isSuperAdmin()), 403);

    }

    public function selectPlan(int $planId): void
    {
        $this->selectedPlanId = $planId;
    }

    public function requestUpgrade(SubscriptionService $subscriptions, SchoolSettingsService $settings): void
    {
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $this->validate([
            'selectedPlanId' => 'required|exists:subscription_plans,id',
            'billingCycle' => 'required|in:monthly,6_months,yearly,2_years,5_years',
            'paymentMethod' => 'required|in:paystack,flutterwave',
        ], [
            'selectedPlanId.required' => 'Select a plan first.',
        ]);

        $plan = SubscriptionPlan::where('is_active', true)->findOrFail($this->selectedPlanId);

        try {
            if (auth()->user()?->isSuperAdmin()) {
                $subscriptions->activatePlan($school, $plan, $this->billingCycle);
                $this->dispatch('toast', type: 'success', message: "Plan “{$plan->name}” activated for {$school->name}.");
            } else {
                $invoice = $subscriptions->requestPlanUpgrade($school, $plan, $this->billingCycle, $this->paymentMethod);
                $this->redirectRoute('admin.billing.checkout', [
                    'invoiceUuid' => $invoice->uuid,
                    'method' => $this->paymentMethod,
                ], navigate: true);

                return;
            }
        } catch (ValidationException $e) {
            $this->dispatch('toast', type: 'error', message: collect($e->errors())->flatten()->first() ?? 'Could not process request.');

            throw $e;
        }

        $this->selectedPlanId = null;
    }

    public function render(
        SchoolSettingsService $settings,
        SubscriptionService $subscriptions,
        PlanLimitService $limits,
    ) {
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $school->load(['subscriptionPlan', 'activeSubscription.subscriptionPlan', 'platformInvoices' => fn ($q) => $q->latest()->limit(10)]);

        $limits->snapshotUsage($school);

        $isSuperAdmin = auth()->user()?->isSuperAdmin() ?? false;
        $plans = SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get();
        $currentSubscription = $subscriptions->resolveSubscription($school);
        $currentPlan = $subscriptions->planForSchool($school);
        $selectedPlan = $this->selectedPlanId ? $plans->firstWhere('id', $this->selectedPlanId) : null;
        $upgradeQuote = $selectedPlan
            ? $subscriptions->upgradeQuote($school, $selectedPlan, $this->billingCycle)
            : null;
        $highestPlan = $plans->sortByDesc('sort_order')->first();

        return view('livewire.admin.tenant-billing', [
            'school' => $school,
            'plan' => $currentPlan,
            'subscription' => $currentSubscription,
            'canOperate' => $subscriptions->tenantCanOperate($school),
            'usage' => $limits->usage($school),
            'planLimits' => $limits->limits($school),
            'commQuota' => app(\App\Services\CommunicationQuotaService::class)->summary($school),
            'plans' => $plans,
            'isSuperAdmin' => $isSuperAdmin,
            'paymentMethods' => PaymentGateway::cases(),
            'selectedPlan' => $selectedPlan,
            'upgradeQuote' => $upgradeQuote,
            'highestPlan' => $highestPlan,
        ]);
    }
}
