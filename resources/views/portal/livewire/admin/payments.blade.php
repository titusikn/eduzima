<div>
    <div class="mb-6">
        <h2 class="text-2xl font-bold">Transaction log</h2>
        <p class="text-sm text-slate-500">All portal payments — reference, amount, student, status, gateway</p>
    </div>

    <div class="mb-4 flex flex-wrap gap-3">
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search reference or student…" class="rounded-lg border-slate-300">
        <select wire:model.live="statusFilter" class="rounded-lg border-slate-300">
            <option value="">All statuses</option>
            @foreach($statuses as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
        </select>
        <select wire:model.live="gatewayFilter" class="rounded-lg border-slate-300">
            <option value="">All gateways</option>
            @foreach($gateways as $g)<option value="{{ $g->value }}">{{ $g->label() }}</option>@endforeach
        </select>
    </div>

    <x-portal.datatable empty-message="No transactions yet." :search="false">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-4 py-3 text-left">Reference</th>
                    <th class="px-4 py-3 text-left">Student</th>
                    <th class="px-4 py-3 text-left">Category</th>
                    <th class="px-4 py-3 text-left">Amount</th>
                    <th class="px-4 py-3 text-left">Gateway</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-left">Paid at</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @foreach($transactions as $tx)
                <tr wire:key="payment-{{ $tx->uuid }}">
                    <td class="px-4 py-3 font-mono text-xs">{{ $tx->reference }}</td>
                    <td class="px-4 py-3">
                        <p class="font-medium">{{ $tx->user?->name ?? '—' }}</p>
                        <p class="text-xs text-slate-500">{{ $tx->user?->email }}</p>
                    </td>
                    <td class="px-4 py-3">{{ $tx->category?->name ?? '—' }}</td>
                    <td class="px-4 py-3">{{ config('cbt_portal.currency_symbol') }}{{ number_format($tx->amount, 2) }}</td>
                    <td class="px-4 py-3 capitalize">{{ $tx->gateway ?? '—' }}</td>
                    <td class="px-4 py-3">
                        <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $tx->status->isPaid() ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                            {{ $tx->status->label() }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-slate-500">{{ $tx->paid_at?->format('M j, Y H:i') ?? '—' }}</td>
                </tr>
                @endforeach
            </tbody>
    </x-portal.datatable>
    <div class="mt-4 lg:hidden">{{ $transactions->links() }}</div>
</div>
