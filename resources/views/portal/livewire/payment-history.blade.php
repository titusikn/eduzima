<div>
    <div class="mb-8 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold">Payment history</h2>
            <p class="mt-1 text-sm text-slate-500">Your mock exam purchases and transaction status</p>
        </div>
        <a href="{{ route('learn.billing') }}" wire:navigate class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-100">
            View plans →
        </a>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-sm text-slate-500">Total paid</p>
            <p class="mt-1 text-2xl font-bold">{{ $currencySymbol }}{{ number_format($paidTotal, 2) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-sm text-slate-500">Transactions</p>
            <p class="mt-1 text-2xl font-bold">{{ $transactions->total() }}</p>
        </div>
    </div>

    <div class="mb-4">
        <select wire:model.live="statusFilter" class="rounded-lg border-slate-300 dark:bg-slate-800">
            <option value="">All statuses</option>
            @foreach($statuses as $status)
            <option value="{{ $status->value }}">{{ $status->label() }}</option>
            @endforeach
        </select>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800/50">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium">Reference</th>
                        <th class="px-4 py-3 text-left font-medium">Plan</th>
                        <th class="px-4 py-3 text-left font-medium">Amount</th>
                        <th class="px-4 py-3 text-left font-medium">Gateway</th>
                        <th class="px-4 py-3 text-left font-medium">Status</th>
                        <th class="px-4 py-3 text-left font-medium">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($transactions as $tx)
                    <tr wire:key="payment-{{ $tx->uuid }}">
                        <td class="px-4 py-3 font-mono text-xs">{{ $tx->reference }}</td>
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $tx->descriptionLabel() }}</p>
                            @if($tx->plan?->name)
                            <p class="text-xs text-slate-500">{{ $tx->plan->name }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 font-medium">{{ $currencySymbol }}{{ number_format($tx->amount, 2) }}</td>
                        <td class="px-4 py-3 capitalize">{{ $tx->gateway ?? '—' }}</td>
                        <td class="px-4 py-3">
                            @php
                                $statusClass = match ($tx->status->value) {
                                    'paid' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200',
                                    'pending' => 'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-200',
                                    'failed', 'cancelled' => 'bg-rose-100 text-rose-800 dark:bg-rose-950/50 dark:text-rose-200',
                                    default => 'bg-slate-100 text-slate-600',
                                };
                            @endphp
                            <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $statusClass }}">
                                {{ $tx->status->label() }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-slate-500">
                            {{ ($tx->paid_at ?? $tx->created_at)?->format('M j, Y H:i') }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-4 py-12 text-center text-slate-500">
                            No payments yet.
                            <a href="{{ route('learn.billing') }}" wire:navigate class="ml-1 font-semibold text-emerald-600 hover:underline">Browse plans</a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($transactions->hasPages())
    <div class="mt-4">{{ $transactions->links() }}</div>
    @endif
</div>
