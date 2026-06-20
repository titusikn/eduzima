<div class="mx-auto max-w-lg">
    <a href="{{ route('parent.fees') }}" class="text-sm text-indigo-600 hover:underline">← Back to fees</a>
    <h2 class="mt-4 text-2xl font-bold">Pay school fee</h2>
    @if($fee)
    <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        <p class="text-sm text-slate-500">{{ $fee->feeStructure?->name }} — {{ $fee->student?->fullName() }}</p>
        <p class="mt-2 text-lg font-semibold">Invoice: {{ $fee->invoice_number }}</p>
        <p class="mt-1 text-2xl font-bold text-rose-600">{{ $currency }}{{ number_format($fee->balance(), 2) }} due</p>

        @if(count($gateways))
        <form wire:submit="pay" class="mt-6 space-y-4">
            <div>
                <label class="text-sm font-medium">Amount to pay</label>
                <input wire:model="amount" type="number" step="0.01" min="1" max="{{ $fee->balance() }}" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                @error('amount')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-sm font-medium">Payment method</label>
                <select wire:model="gateway" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    @foreach($gateways as $g)
                    <option value="{{ $g->value }}">{{ $g->label() }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="w-full rounded-lg bg-indigo-600 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Continue to payment</button>
        </form>
        @else
        <x-parent.fee-bank-details :settings="$financeSettings" :currency="$currency" class="mt-4" />
        <p class="mt-4 text-sm text-slate-600 dark:text-slate-400">Online payment is disabled for school fees. Pay by bank transfer and send proof via WhatsApp.</p>
        @endif
    </div>
    @endif
</div>
