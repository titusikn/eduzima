<div class="mx-auto max-w-2xl">
    <a href="{{ route('admin.billing') }}" class="text-sm text-indigo-600 hover:underline">← Back to subscription</a>

    <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        <h2 class="text-2xl font-bold">Payment page</h2>
        <p class="mt-1 text-sm text-slate-500">
            @if($isUpgradeInvoice)
                Complete payment to activate the selected subscription plan.
            @else
                Complete payment for invoice {{ $invoice->invoice_number }}.
            @endif
        </p>

        <div class="mt-6 grid gap-3 sm:grid-cols-2">
            <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                <p class="text-xs uppercase text-slate-500">Invoice</p>
                <p class="mt-1 font-semibold">{{ $invoice->invoice_number }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                <p class="text-xs uppercase text-slate-500">Amount</p>
                <p class="mt-1 font-semibold">{{ $invoice->currency }} {{ number_format((float) $invoice->amount, 2) }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                <p class="text-xs uppercase text-slate-500">Plan</p>
                <p class="mt-1 font-semibold">{{ $planName }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                <p class="text-xs uppercase text-slate-500">Payment method</p>
                <p class="mt-1 font-semibold">{{ $displayMethod }}</p>
            </div>
        </div>

        @if($invoice->description)
        <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">{{ $invoice->description }}</p>
        @endif

        <p class="mt-4 text-xs text-slate-500">Billing cycle: {{ \App\Models\SubscriptionPlan::durationLabel($billingCycle) }}</p>

        <div class="mt-6 flex gap-3">
            <button
                type="button"
                wire:click="completePayment"
                wire:loading.attr="disabled"
                wire:target="completePayment"
                class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60"
            >
                <span wire:loading.remove wire:target="completePayment">Pay now</span>
                <span wire:loading wire:target="completePayment">Processing…</span>
            </button>
            <a href="{{ route('admin.billing') }}" class="rounded-lg border px-4 py-2 text-sm dark:border-slate-600">Cancel</a>
        </div>
    </div>
</div>

