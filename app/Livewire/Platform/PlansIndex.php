<?php

namespace App\Livewire\Platform;

use App\Models\SubscriptionPlan;
use App\Services\PlatformActivityLogService;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Subscription Plans')]
class PlansIndex extends Component
{
    public bool $showForm = false;

    public ?string $editingUuid = null;

    public string $code = '';

    public string $name = '';

    public string $description = '';

    public string $currency = 'USD';

    public string $price_monthly = '0';

    public string $price_6_months = '0';

    public string $price_yearly = '0';

    public string $price_2_years = '0';

    public string $price_5_years = '0';

    public string $trial_days = '14';

    public string $sort_order = '0';

    public string $limit_students = '';

    public string $limit_teachers = '';

    public string $limit_users = '';

    public string $limit_parents = '';

    public string $limit_emails_per_month = '';

    public string $limit_sms_per_month = '';

    public string $features = '';

    public bool $allows_dedicated_database = false;

    public bool $is_active = true;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('billing.manage'), 403);
        $this->currency = config('saas.currency', 'USD');
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function editPlan(string $uuid): void
    {
        $plan = SubscriptionPlan::where('uuid', $uuid)->firstOrFail();
        $this->editingUuid = $plan->uuid;
        $this->code = $plan->code;
        $this->name = $plan->name;
        $this->description = $plan->description ?? '';
        $this->currency = $plan->currency ?? config('saas.currency', 'USD');
        $this->price_monthly = (string) $plan->price_monthly;
        $this->price_6_months = (string) ($plan->price_6_months ?? 0);
        $this->price_yearly = (string) $plan->price_yearly;
        $this->price_2_years = (string) ($plan->price_2_years ?? 0);
        $this->price_5_years = (string) ($plan->price_5_years ?? 0);
        $this->trial_days = (string) $plan->trial_days;
        $this->sort_order = (string) $plan->sort_order;
        $this->limit_students = $this->limitToString($plan->limits['students'] ?? null);
        $this->limit_teachers = $this->limitToString($plan->limits['teachers'] ?? null);
        $this->limit_users = $this->limitToString($plan->limits['users'] ?? null);
        $this->limit_parents = $this->limitToString($plan->limits['parents'] ?? null);
        $this->limit_emails_per_month = $this->limitToString($plan->limits['emails_per_month'] ?? null);
        $this->limit_sms_per_month = $this->limitToString($plan->limits['sms_per_month'] ?? null);
        $this->features = implode(', ', $plan->features ?? []);
        $this->allows_dedicated_database = $plan->allows_dedicated_database;
        $this->is_active = $plan->is_active;
        $this->showForm = true;
    }

    public function cancelForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function save(): void
    {
        try {
            $this->validate([
                'code' => [
                    'required',
                    'string',
                    'max:32',
                    Rule::unique('subscription_plans', 'code')->ignore(
                        $this->editingUuid
                            ? SubscriptionPlan::where('uuid', $this->editingUuid)->value('id')
                            : null
                    ),
                ],
                'name' => 'required|string|max:120',
                'currency' => 'required|string|size:3',
                'price_monthly' => 'required|numeric|min:0',
                'price_6_months' => 'required|numeric|min:0',
                'price_yearly' => 'required|numeric|min:0',
                'price_2_years' => 'required|numeric|min:0',
                'price_5_years' => 'required|numeric|min:0',
                'trial_days' => 'required|integer|min:0|max:365',
                'sort_order' => 'required|integer|min:0',
            ]);
        } catch (ValidationException $e) {
            $this->dispatch('toast', type: 'error', message: collect($e->errors())->flatten()->first() ?? 'Validation failed.');

            throw $e;
        }

        $payload = [
            'code' => strtolower($this->code),
            'name' => $this->name,
            'description' => $this->description !== '' ? $this->description : null,
            'currency' => strtoupper($this->currency),
            'price_monthly' => $this->price_monthly,
            'price_6_months' => $this->price_6_months,
            'price_yearly' => $this->price_yearly,
            'price_2_years' => $this->price_2_years,
            'price_5_years' => $this->price_5_years,
            'trial_days' => (int) $this->trial_days,
            'sort_order' => (int) $this->sort_order,
            'limits' => [
                'students' => $this->parseLimit($this->limit_students),
                'teachers' => $this->parseLimit($this->limit_teachers),
                'users' => $this->parseLimit($this->limit_users),
                'parents' => $this->parseLimit($this->limit_parents),
                'emails_per_month' => $this->parseLimit($this->limit_emails_per_month),
                'sms_per_month' => $this->parseLimit($this->limit_sms_per_month),
            ],
            'features' => collect(explode(',', $this->features))
                ->map(fn (string $f) => trim($f))
                ->filter()
                ->values()
                ->all(),
            'allows_dedicated_database' => $this->allows_dedicated_database,
            'is_active' => $this->is_active,
        ];

        if ($this->editingUuid) {
            $plan = SubscriptionPlan::where('uuid', $this->editingUuid)->firstOrFail();
            $plan->update($payload);
            $message = 'Plan updated.';
            app(PlatformActivityLogService::class)->log("Updated subscription plan: {$plan->name}", $plan);
        } else {
            $plan = SubscriptionPlan::create($payload);
            $message = 'Plan created.';
            app(PlatformActivityLogService::class)->log("Created subscription plan: {$plan->name}", $plan);
        }

        $this->cancelForm();
        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function deletePlan(string $uuid): void
    {
        $plan = SubscriptionPlan::where('uuid', $uuid)->firstOrFail();

        if ($plan->schools()->exists() || $plan->subscriptions()->exists()) {
            $this->dispatch('toast', type: 'error', message: 'Cannot delete a plan assigned to schools. Deactivate it instead.');

            return;
        }

        if ($this->editingUuid === $uuid) {
            $this->cancelForm();
        }

        app(PlatformActivityLogService::class)->log("Deleted subscription plan: {$plan->name}", $plan);
        $plan->delete();
        $this->dispatch('toast', type: 'success', message: 'Plan deleted.');
    }

    public function render()
    {
        return view('livewire.platform.plans-index', [
            'plans' => SubscriptionPlan::orderBy('sort_order')->orderBy('name')->get(),
            'currencies' => ['USD', 'NGN', 'GBP', 'EUR', 'GHS', 'KES', 'ZAR'],
        ]);
    }

    protected function resetForm(): void
    {
        $this->editingUuid = null;
        $this->code = '';
        $this->name = '';
        $this->description = '';
        $this->currency = config('saas.currency', 'USD');
        $this->price_monthly = '0';
        $this->price_6_months = '0';
        $this->price_yearly = '0';
        $this->price_2_years = '0';
        $this->price_5_years = '0';
        $this->trial_days = '14';
        $this->sort_order = '0';
        $this->limit_students = '';
        $this->limit_teachers = '';
        $this->limit_users = '';
        $this->limit_parents = '';
        $this->limit_emails_per_month = '';
        $this->limit_sms_per_month = '';
        $this->features = '';
        $this->allows_dedicated_database = false;
        $this->is_active = true;
    }

    protected function parseLimit(string $value): ?int
    {
        $value = trim($value);

        if ($value === '' || strtolower($value) === 'unlimited') {
            return null;
        }

        return (int) $value;
    }

    protected function limitToString(?int $value): string
    {
        return $value === null ? '' : (string) $value;
    }
}
