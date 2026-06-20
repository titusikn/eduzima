<?php

namespace App\Livewire\Platform;

use App\Enums\PlatformInvoiceStatus;
use App\Enums\SubscriptionStatus;
use App\Models\PlatformInvoice;
use App\Models\SubscriptionPlan;
use App\Services\PlatformActivityLogService;
use App\Services\SubscriptionReminderService;
use App\Services\SubscriptionService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Platform Billing')]
class BillingIndex extends Component
{
    use WithPagination;

    public string $statusFilter = '';

    public string $search = '';

    /** @var array<int, string> */
    public array $selectedInvoiceUuids = [];

    public string $bulkAction = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('schools.manage'), 403);
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function toggleInvoiceSelection(string $uuid): void
    {
        if (in_array($uuid, $this->selectedInvoiceUuids, true)) {
            $this->selectedInvoiceUuids = array_values(array_filter(
                $this->selectedInvoiceUuids,
                fn (string $id): bool => $id !== $uuid
            ));

            return;
        }

        $this->selectedInvoiceUuids[] = $uuid;
    }

    public function toggleSelectPage(): void
    {
        $pageUuids = $this->invoiceQuery()->paginate(15)->pluck('uuid')->all();
        $allSelected = count(array_diff($pageUuids, $this->selectedInvoiceUuids)) === 0;

        if ($allSelected) {
            $this->selectedInvoiceUuids = array_values(array_diff($this->selectedInvoiceUuids, $pageUuids));

            return;
        }

        $this->selectedInvoiceUuids = array_values(array_unique(array_merge($this->selectedInvoiceUuids, $pageUuids)));
    }

    public function clearSelection(): void
    {
        $this->selectedInvoiceUuids = [];
        $this->bulkAction = '';
    }

    public function applyBulkAction(SubscriptionService $subscriptions, SubscriptionReminderService $reminders): void
    {
        if ($this->bulkAction === '') {
            $this->dispatch('toast', type: 'error', message: 'Select a bulk action first.');

            return;
        }

        if ($this->selectedInvoiceUuids === []) {
            $this->dispatch('toast', type: 'error', message: 'Select at least one invoice.');

            return;
        }

        $invoices = PlatformInvoice::with(['subscription.subscriptionPlan', 'school'])
            ->whereIn('uuid', $this->selectedInvoiceUuids)
            ->get();

        if ($this->bulkAction === 'remind') {
            $reminded = 0;
            $skipped = 0;

            foreach ($invoices as $invoice) {
                try {
                    $this->remindInvoice($invoice, $reminders);
                    $reminded++;
                } catch (ValidationException) {
                    $skipped++;
                }
            }

            $this->clearSelection();
            $message = "Reminders sent for {$reminded} invoice(s)";
            if ($skipped > 0) {
                $message .= " ({$skipped} skipped — not pending or no school admin)";
            }
            $this->dispatch('toast', type: $reminded > 0 ? 'success' : 'error', message: $message.'.');

            return;
        }

        try {
            foreach ($invoices as $invoice) {
                $this->runInvoiceAction($invoice, $this->bulkAction, $subscriptions, $reminders, true);
            }
        } catch (ValidationException $e) {
            $this->dispatch('toast', type: 'error', message: collect($e->errors())->flatten()->first() ?? 'Bulk action failed.');

            throw $e;
        }

        $count = $invoices->count();
        $this->clearSelection();
        $this->dispatch('toast', type: 'success', message: "Bulk action applied to {$count} invoice(s).");
    }

    public function runAction(
        string $uuid,
        string $action,
        SubscriptionService $subscriptions,
        SubscriptionReminderService $reminders,
    ): void {
        $invoice = PlatformInvoice::with(['subscription.subscriptionPlan', 'school'])
            ->where('uuid', $uuid)
            ->firstOrFail();

        try {
            $message = $this->runInvoiceAction($invoice, $action, $subscriptions, $reminders, false);
            $this->dispatch('toast', type: 'success', message: $message ?? 'Action completed.');
        } catch (ValidationException $e) {
            $this->dispatch('toast', type: 'error', message: collect($e->errors())->flatten()->first() ?? 'Action failed.');

            throw $e;
        }
    }

    protected function runInvoiceAction(
        PlatformInvoice $invoice,
        string $action,
        SubscriptionService $subscriptions,
        SubscriptionReminderService $reminders,
        bool $silent,
    ): ?string {
        $result = match ($action) {
            'mark_paid' => $this->markPaid($invoice, $subscriptions) ?? null,
            'mark_failed' => $this->markFailed($invoice) ?? null,
            'mark_void' => $this->markVoid($invoice) ?? null,
            'activate' => $this->activateFromRequest($invoice, $subscriptions) ?? null,
            'cancel_subscription' => $this->cancelSubscription($invoice) ?? null,
            'reactivate_subscription' => $this->reactivateSubscription($invoice, $subscriptions) ?? null,
            'remind' => $this->remindInvoice($invoice, $reminders),
            default => null,
        };

        if ($action !== '' && $action !== 'default') {
            app(PlatformActivityLogService::class)->log(
                $result ?? $this->billingActionDescription($action, $invoice),
                $invoice,
                [
                    'action' => $action,
                    'invoice_number' => $invoice->invoice_number,
                    'school' => $invoice->school?->name,
                ],
            );
        }

        return $result;
    }

    protected function billingActionDescription(string $action, PlatformInvoice $invoice): string
    {
        $school = $invoice->school?->name ?? 'school';

        return match ($action) {
            'mark_paid' => "Marked invoice {$invoice->invoice_number} as paid ({$school})",
            'mark_failed' => "Marked invoice {$invoice->invoice_number} as failed ({$school})",
            'mark_void' => "Voided invoice {$invoice->invoice_number} ({$school})",
            'activate' => "Activated subscription from invoice request {$invoice->invoice_number} ({$school})",
            'cancel_subscription' => "Canceled subscription via billing for {$school}",
            'reactivate_subscription' => "Reactivated subscription via billing for {$school}",
            default => "Platform billing action: {$action}",
        };
    }

    protected function remindInvoice(PlatformInvoice $invoice, SubscriptionReminderService $reminders): string
    {
        $count = $reminders->remindInvoice($invoice);

        return "Reminder sent (in-app + email) to {$count} school admin(s).";
    }

    protected function markPaid(PlatformInvoice $invoice, SubscriptionService $subscriptions): void
    {
        if (($invoice->meta['requested_plan_id'] ?? null) && ! $invoice->subscription_id) {
            $subscriptions->completePlanInvoice($invoice);

            return;
        }

        $invoice->update(['status' => PlatformInvoiceStatus::Paid, 'paid_at' => now()]);
    }

    protected function markFailed(PlatformInvoice $invoice): void
    {
        $invoice->update(['status' => PlatformInvoiceStatus::Failed]);
    }

    protected function markVoid(PlatformInvoice $invoice): void
    {
        $invoice->update(['status' => PlatformInvoiceStatus::Void]);
    }

    protected function activateFromRequest(PlatformInvoice $invoice, SubscriptionService $subscriptions): void
    {
        if (! ($invoice->meta['requested_plan_id'] ?? null) || $invoice->subscription_id) {
            throw ValidationException::withMessages([
                'invoice' => ['Only pending upgrade request invoices can be activated from here.'],
            ]);
        }

        $subscriptions->completePlanInvoice($invoice);
    }

    protected function cancelSubscription(PlatformInvoice $invoice): void
    {
        $subscription = $invoice->subscription;
        if (! $subscription) {
            throw ValidationException::withMessages([
                'subscription' => ['This invoice does not have an attached subscription.'],
            ]);
        }

        $subscription->update(['status' => SubscriptionStatus::Canceled, 'canceled_at' => now()]);
    }

    protected function reactivateSubscription(PlatformInvoice $invoice, SubscriptionService $subscriptions): void
    {
        $subscription = $invoice->subscription;
        if (! $subscription) {
            throw ValidationException::withMessages([
                'subscription' => ['This invoice does not have an attached subscription.'],
            ]);
        }

        $plan = SubscriptionPlan::query()->find($subscription->subscription_plan_id)
            ?: SubscriptionPlan::query()->where('code', (string) $subscription->getRawOriginal('plan'))->first();
        if (! $plan) {
            throw ValidationException::withMessages([
                'subscription' => ['Cannot reactivate: original plan no longer exists.'],
            ]);
        }

        $subscription->update([
            'subscription_plan_id' => $plan->id,
            'plan' => $plan->code,
        ]);

        $subscriptions->reactivateSubscription($subscription);

        // Reactivation from platform billing is treated as settled by platform.
        $invoice->update([
            'status' => PlatformInvoiceStatus::Paid,
            'paid_at' => now(),
        ]);
    }

    protected function invoiceQuery()
    {
        $query = PlatformInvoice::with(['school', 'subscription.subscriptionPlan'])->latest();

        if ($this->statusFilter) {
            $query->where('status', $this->statusFilter);
        }

        if ($this->search !== '') {
            $term = '%'.$this->search.'%';
            $query->where(function ($q) use ($term) {
                $q->where('invoice_number', 'ilike', $term)
                    ->orWhere('description', 'ilike', $term)
                    ->orWhereHas('school', fn ($sq) => $sq->where('name', 'ilike', $term));
            });
        }

        return $query;
    }

    public function render()
    {
        $query = $this->invoiceQuery();

        return view('livewire.platform.billing-index', [
            'invoices' => $query->paginate(15),
            'statuses' => PlatformInvoiceStatus::cases(),
            'bulkActions' => [
                'mark_paid' => 'Mark paid',
                'mark_failed' => 'Mark failed',
                'mark_void' => 'Void invoice',
                'remind' => 'Send reminder (in-app + email)',
                'activate' => 'Activate from request',
                'cancel_subscription' => 'Cancel subscription',
                'reactivate_subscription' => 'Reactivate subscription',
            ],
        ]);
    }
}
