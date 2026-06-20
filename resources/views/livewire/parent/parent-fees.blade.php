<div>
    <div class="mb-6">
        <h2 class="text-2xl font-bold">Fee tracking</h2>
        <p class="text-sm text-slate-500">View invoices, balances, and payment instructions</p>
    </div>

    <x-parent.child-picker :children="$children" :selected="$selectedStudentUuid" />

    @if(!$schoolFeeOnlineEnabled)
    <x-parent.fee-bank-details :settings="$financeSettings" :currency="$currency" class="mb-6" />
    @endif

    <div class="mb-6 grid gap-3 sm:grid-cols-2">
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-900 dark:bg-amber-950/40">
            <p class="text-xs font-medium uppercase text-amber-800 dark:text-amber-200">Total due</p>
            <p class="mt-1 text-2xl font-bold text-amber-900 dark:text-amber-100">{{ $currency }}{{ number_format($totalDue, 2) }}</p>
        </div>
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-900 dark:bg-emerald-950/40">
            <p class="text-xs font-medium uppercase text-emerald-800 dark:text-emerald-200">Total paid</p>
            <p class="mt-1 text-2xl font-bold text-emerald-900 dark:text-emerald-100">{{ $currency }}{{ number_format($totalPaid, 2) }}</p>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500 dark:bg-slate-800">
                    <tr>
                        <th class="px-4 py-3">Child</th>
                        <th class="px-4 py-3">Fee</th>
                        <th class="px-4 py-3">Due</th>
                        <th class="px-4 py-3 text-right">Amount</th>
                        <th class="px-4 py-3 text-right">Paid</th>
                        <th class="px-4 py-3 text-right">Balance</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($fees as $fee)
                    @php
                        $whatsappUrl = ($school && !$schoolFeeOnlineEnabled)
                            ? $config->financeWhatsappUrl($school, $this->proofMessage($fee))
                            : null;
                    @endphp
                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                        <td class="px-4 py-3 font-medium">{{ $fee->student->fullName() }}</td>
                        <td class="px-4 py-3">{{ $fee->feeStructure?->name ?? 'Fee' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $fee->due_date?->format('M j, Y') ?? '—' }}</td>
                        <td class="px-4 py-3 text-right">{{ $currency }}{{ number_format($fee->amount, 2) }}</td>
                        <td class="px-4 py-3 text-right text-emerald-600">{{ $currency }}{{ number_format($fee->paid_amount, 2) }}</td>
                        <td class="px-4 py-3 text-right font-medium">{{ $currency }}{{ number_format($fee->balance(), 2) }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-medium bg-{{ $fee->status->color() }}-100 text-{{ $fee->status->color() }}-800">
                                {{ $fee->status->label() }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right text-sm whitespace-nowrap">
                            <a href="{{ route('finance.invoice', $fee) }}" target="_blank" class="text-indigo-600 hover:underline">Invoice</a>
                            @if($fee->balance() > 0)
                                @if($schoolFeeOnlineEnabled)
                                <a href="{{ route('parent.fees.pay', $fee->uuid) }}" class="ml-2 font-medium text-emerald-600 hover:underline">Pay online</a>
                                @elseif($whatsappUrl)
                                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="ml-2 inline-flex items-center gap-1 font-medium text-emerald-600 hover:underline">
                                    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.435 9.884-9.884 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                    Send proof
                                </a>
                                @endif
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500">No fee records found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if(!$schoolFeeOnlineEnabled && $totalDue > 0 && !filled($financeSettings['account_number'] ?? null))
    <p class="mt-4 text-sm text-amber-700 dark:text-amber-300">Payment instructions have not been configured yet. Please contact the school office.</p>
    @endif
</div>
