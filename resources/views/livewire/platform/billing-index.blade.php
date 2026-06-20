<div>
    <div class="mb-6">
        <h2 class="text-2xl font-bold">Platform billing</h2>
        <p class="text-sm text-slate-500">SaaS subscription invoices (separate from parent school fees)</p>
    </div>

    <div class="mb-4 flex flex-wrap items-end gap-3">
        <div>
            <label class="text-sm font-medium">Status</label>
            <select wire:model.live="statusFilter" class="mt-1 rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                <option value="">All statuses</option>
                @foreach($statuses as $s)
                    <option value="{{ $s->value }}">{{ $s->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="min-w-[220px] flex-1">
            <label class="text-sm font-medium">Search</label>
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="Invoice, school, description" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
        </div>
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-700 dark:bg-slate-900">
        <button type="button" wire:click="toggleSelectPage" class="text-sm font-medium text-indigo-600 hover:underline">Select/unselect this page</button>
        <span class="text-xs text-slate-500">{{ count($selectedInvoiceUuids) }} selected</span>
        <select wire:model.live="bulkAction" class="rounded-lg border-slate-300 text-sm dark:border-slate-600 dark:bg-slate-800">
            <option value="">Bulk action...</option>
            @foreach($bulkActions as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </select>
        <button type="button" wire:click="applyBulkAction" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-indigo-700">Apply</button>
        <button type="button" wire:click="clearSelection" class="rounded-lg border px-3 py-1.5 text-sm dark:border-slate-600">Clear</button>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
            <thead class="bg-slate-50 dark:bg-slate-800">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Select</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Invoice</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">School</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Subscription</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Date/Time</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Amount</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Status</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-slate-500">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                @forelse($invoices as $invoice)
                    <tr>
                        <td class="px-4 py-3">
                            <input type="checkbox" wire:change="toggleInvoiceSelection('{{ $invoice->uuid }}')" @checked(in_array($invoice->uuid, $selectedInvoiceUuids, true)) class="rounded border-slate-300 text-indigo-600">
                        </td>
                        <td class="px-4 py-3 font-mono text-sm">{{ $invoice->invoice_number }}</td>
                        <td class="px-4 py-3">{{ $invoice->school->name }}</td>
                        <td class="px-4 py-3 text-sm">
                            @if($invoice->subscription)
                                <p class="font-medium">{{ $invoice->subscription->subscriptionPlan?->name ?? strtoupper($invoice->subscription->plan) }}</p>
                                <p class="text-xs text-slate-500">{{ \App\Models\SubscriptionPlan::durationLabel($invoice->subscription->billing_cycle ?? 'monthly') }}</p>
                                <p class="text-xs text-slate-500">{{ $invoice->subscription->status->label() }}</p>
                            @elseif($invoice->meta['requested_plan_code'] ?? null)
                                <p class="font-medium">{{ strtoupper($invoice->meta['requested_plan_code']) }}</p>
                                <p class="text-xs text-slate-500">{{ \App\Models\SubscriptionPlan::durationLabel($invoice->meta['billing_cycle'] ?? 'monthly') }}</p>
                                <p class="text-xs text-amber-600">Pending activation</p>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm text-slate-600 dark:text-slate-300">
                            <p>Created: {{ $invoice->created_at?->format('M d, Y H:i') }}</p>
                            <p>Paid: {{ $invoice->paid_at?->format('M d, Y H:i') ?? '—' }}</p>
                            <p>Start: {{ $invoice->subscription?->starts_at?->format('M d, Y H:i') ?? '—' }}</p>
                            <p>End: {{ $invoice->subscription?->ends_at?->format('M d, Y H:i') ?? '—' }}</p>
                        </td>
                        <td class="px-4 py-3">{{ $invoice->currency }} {{ number_format($invoice->amount, 2) }}</td>
                        <td class="px-4 py-3">{{ $invoice->status->label() }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <button wire:click="runAction('{{ $invoice->uuid }}', 'mark_paid')" class="text-xs text-emerald-600 hover:underline">Mark paid</button>
                            <span class="mx-1 text-slate-300">|</span>
                            <button wire:click="runAction('{{ $invoice->uuid }}', 'mark_failed')" class="text-xs text-amber-600 hover:underline">Fail</button>
                            <span class="mx-1 text-slate-300">|</span>
                            <button wire:click="runAction('{{ $invoice->uuid }}', 'mark_void')" class="text-xs text-slate-600 hover:underline">Void</button>
                            @if($invoice->status === \App\Enums\PlatformInvoiceStatus::Pending)
                                <span class="mx-1 text-slate-300">|</span>
                                <button wire:click="runAction('{{ $invoice->uuid }}', 'remind')" class="text-xs text-sky-600 hover:underline">Remind</button>
                            @endif
                            @if(($invoice->meta['requested_plan_id'] ?? null) && ! $invoice->subscription_id)
                                <span class="mx-1 text-slate-300">|</span>
                                <button wire:click="runAction('{{ $invoice->uuid }}', 'activate')" class="text-xs text-indigo-600 hover:underline">Activate plan</button>
                            @endif
                            @if($invoice->subscription)
                                <span class="mx-1 text-slate-300">|</span>
                                <button wire:click="runAction('{{ $invoice->uuid }}', 'cancel_subscription')" class="text-xs text-rose-600 hover:underline">Cancel sub</button>
                                <span class="mx-1 text-slate-300">|</span>
                                <button wire:click="runAction('{{ $invoice->uuid }}', 'reactivate_subscription')" class="text-xs text-indigo-600 hover:underline">Reactivate sub</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-slate-500">No invoices.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t px-4 py-3">{{ $invoices->links() }}</div>
    </div>
</div>
