<div>
    @if(session('error'))
    <div class="mb-4 rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
    @endif

    <div class="mb-6">
        <a href="{{ route('learn.billing') }}" class="text-sm font-medium text-emerald-600 hover:underline">← Back to plans</a>
    </div>

    <div class="mx-auto max-w-lg">
        <h2 class="text-2xl font-bold">Checkout</h2>
        <p class="mt-1 text-sm text-slate-500">Review your plan and proceed to payment</p>

        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase text-emerald-600">{{ $category->name }}</p>
            <p class="mt-2 text-3xl font-bold">{{ $currencySymbol }}{{ number_format($category->access_fee, 0) }}</p>
            @if($plan)
            <p class="mt-1 text-sm text-slate-500">{{ $plan->planAttemptLimit() }} CBT attempt{{ $plan->planAttemptLimit() === 1 ? '' : 's' }} included</p>
            <p class="mt-1 text-sm text-slate-500">Includes {{ config('cbt_portal.default_past_question_duration_days', 365) }}-day past-question study access for this exam line</p>
            @endif
            @if($category->description)
            <p class="mt-4 text-sm text-slate-600 dark:text-slate-400">{{ $category->description }}</p>
            @endif
        </div>

        @if($gateways === [])
        <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            Online payments are not configured. Set <code>PAYSTACK_*</code> or <code>FLUTTERWAVE_*</code> in <code>.env</code>, or enable demo checkout for local testing.
        </div>
        @else
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-sm font-medium">Payment method</p>
            <div class="mt-3 space-y-2">
                @foreach($gateways as $gw)
                <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 px-4 py-3 hover:border-emerald-300 dark:border-slate-700 dark:hover:border-emerald-700">
                    <input type="radio" wire:model="gateway" value="{{ $gw->value }}" class="text-emerald-600">
                    <span class="text-sm font-medium">{{ $gw->label() }}</span>
                </label>
                @endforeach
            </div>

            @if($gateway === 'demo')
            <p class="mt-3 text-xs text-slate-500">Demo checkout completes instantly without a real charge — for local testing only.</p>
            @endif

            <button type="button"
                    wire:click="pay"
                    wire:loading.attr="disabled"
                    class="mt-6 w-full rounded-lg bg-emerald-600 px-4 py-3 text-sm font-semibold text-white hover:bg-emerald-500 disabled:opacity-60">
                <span wire:loading.remove wire:target="pay">Proceed to payment</span>
                <span wire:loading wire:target="pay">Processing…</span>
            </button>
        </div>
        @endif
    </div>
</div>
