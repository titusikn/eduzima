<div>

    @if(session('status'))

    <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>

    @endif

    @if(session('error'))

    <div class="mb-4 rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>

    @endif



    <div class="mb-8">

        <h2 class="text-2xl font-bold">Plans &amp; billing</h2>

        <p class="mt-1 text-sm text-slate-500">Each mock exam plan includes CBT attempts plus {{ $pastDurationDays }}-day past-question study access for the same exam line.</p>

    </div>



    @if($pastSubscriptions->isNotEmpty())

    <div class="mb-10">

        <h3 class="mb-4 font-semibold">Your past question access</h3>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">

            @foreach($pastSubscriptions as $sub)

            <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">

                <p class="font-semibold">{{ $sub['product_name'] }}</p>

                <p class="mt-2 text-sm text-emerald-700">Unlimited study access</p>

                @if(! empty($sub['via_mock']))

                <p class="mt-1 text-xs text-indigo-600">Included with your mock exam plan</p>

                @endif

                @if($sub['expires_at'])

                <p class="mt-1 text-xs text-slate-500">Until {{ $sub['expires_at']->format('M j, Y') }} · {{ $sub['days_remaining'] }} days left</p>

                @endif

            </div>

            @endforeach

        </div>

    </div>

    @endif



    <h3 class="mb-4 font-semibold">Mock exam categories</h3>

    <p class="mb-4 text-sm text-slate-500">Timed CBT mock tests — each purchase grants exam attempts plus {{ $pastDurationDays }}-day past-question study access for the same exam line. Renew when attempts are used up.</p>



    @if($gateways === [])

    <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">

        Online payments are not configured. Enable demo checkout for local testing.

    </div>

    @endif



    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">

        @forelse($mockCategories as $category)

        @php

            $plan = $category->product?->plans->first();

            $attemptLimit = $plan?->planAttemptLimit() ?? config('cbt_portal.default_plan_attempts', 5);

            $usage = $usageByCategory[$category->id] ?? null;

            $hasActiveSub = $usage && $usage['remaining'] > 0;

            $pastUntil = $usage['past_questions_until'] ?? null;

            $hasPastViaMock = $pastUntil && $pastUntil->isFuture();

            $canCheckout = ! $hasActiveSub && $gateways !== [];

        @endphp

        @if($canCheckout)

        <a href="{{ route('learn.billing.checkout', $category->uuid) }}" wire:navigate

           class="group block rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-emerald-400 hover:shadow-md dark:border-slate-800 dark:bg-slate-900">

            <p class="text-xs font-medium uppercase text-emerald-600">{{ $category->name }}</p>

            <p class="mt-2 text-3xl font-bold">{{ $currencySymbol }}{{ number_format($category->access_fee, 0) }}</p>

            <p class="mt-1 text-sm text-slate-500">{{ $attemptLimit }} CBT attempt{{ $attemptLimit === 1 ? '' : 's' }} · {{ $pastDurationDays }}-day past questions</p>

            <p class="mt-4 text-sm font-semibold text-emerald-600 group-hover:underline">{{ $usage ? 'Renew plan →' : 'Select plan →' }}</p>

        </a>

        @else

        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 {{ $hasActiveSub ? 'ring-2 ring-emerald-200' : '' }}">

            <p class="text-xs font-medium uppercase text-emerald-600">{{ $category->name }}</p>

            <p class="mt-2 text-3xl font-bold">{{ $currencySymbol }}{{ number_format($category->access_fee, 0) }}</p>

            <p class="mt-1 text-sm text-slate-500">{{ $attemptLimit }} CBT attempts · {{ $pastDurationDays }}-day past questions</p>

            @if($hasActiveSub)

            <p class="mt-3 text-xs font-semibold text-emerald-700">Active · {{ $usage['used'] }}/{{ $usage['limit'] }} attempts used</p>

            @elseif($hasPastViaMock)

            <p class="mt-3 text-xs font-semibold text-indigo-700">Past questions until {{ $pastUntil->format('M j, Y') }}</p>

            @endif

        </div>

        @endif

        @empty

        <p class="col-span-full py-8 text-center text-slate-500">No mock exam categories configured.</p>

        @endforelse

    </div>

</div>


