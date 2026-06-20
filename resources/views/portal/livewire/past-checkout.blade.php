<div>
    @if(session('error'))
    <div class="mb-4 rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
    @endif

    <div class="mb-6">
        <a href="{{ route('learn.billing') }}" class="text-sm font-medium text-emerald-600 hover:underline">← Back to plans</a>
    </div>

    <div class="mx-auto max-w-lg">
        <h2 class="text-2xl font-bold">Past questions checkout</h2>
        <p class="mt-1 text-sm text-slate-500">Unlimited study access with answers for {{ $durationDays }} days</p>

        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase text-indigo-600">Past questions</p>
            <p class="mt-2 text-2xl font-bold">{{ $product->name }}</p>
            @if($plan)
            <p class="mt-2 text-3xl font-bold">{{ $currencySymbol }}{{ number_format($plan->price, 0) }}</p>
            <p class="mt-1 text-sm text-slate-500">{{ $durationDays }}-day subscription · study all questions with answers</p>
            @endif
            @if($product->description)
            <p class="mt-4 text-sm text-slate-600 dark:text-slate-400">{{ $product->description }}</p>
            @endif
        </div>

        @if($gateways === [])
        <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            Online payments are not configured.
        </div>
        @else
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-sm font-medium">Payment method</p>
            <div class="mt-3 space-y-2">
                @foreach($gateways as $gw)
                <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 px-4 py-3 hover:border-emerald-300 dark:border-slate-700">
                    <input type="radio" wire:model="gateway" value="{{ $gw->value }}" class="text-emerald-600">
                    <span class="text-sm font-medium">{{ $gw->label() }}</span>
                </label>
                @endforeach
            </div>

            <button type="button" wire:click="pay" wire:loading.attr="disabled"
                    class="mt-6 w-full rounded-lg bg-emerald-600 px-4 py-3 text-sm font-semibold text-white hover:bg-emerald-500 disabled:opacity-60">
                Proceed to payment
            </button>
        </div>
        @endif
    </div>
</div>
