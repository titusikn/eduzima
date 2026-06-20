<div>
    @if(session('error'))
    <div class="mb-4 rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
    @endif
    @if(session('status'))
    <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <div class="mb-8">
        <h2 class="text-2xl font-bold">Mock examinations</h2>
        <p class="mt-1 text-sm text-slate-500">Choose a category and start a timed CBT mock exam</p>
    </div>

    <div class="mb-6 flex flex-wrap gap-2">
        <button wire:click="$set('categoryId', null)" class="rounded-full px-4 py-1.5 text-sm font-medium {{ is_null($categoryId) ? 'bg-emerald-600 text-white' : 'bg-white border border-slate-200' }}">All</button>
        @foreach($categories as $cat)
        <button wire:click="$set('categoryId', {{ $cat->id }})" class="rounded-full px-4 py-1.5 text-sm font-medium {{ $categoryId === $cat->id ? 'bg-emerald-600 text-white' : 'bg-white border border-slate-200' }}">{{ $cat->name }}</button>
        @endforeach
    </div>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse($packs as $pack)
        @php
            $hasAccess = $entitlements->hasExamAccess(auth('portal')->user(), $pack);
            $categoryFee = $pack->category?->access_fee ?? 0;
            $categoryUsage = $pack->category_id ? ($usageByCategory[$pack->category_id] ?? null) : null;
        @endphp
        <div class="rounded-2xl border border-slate-200 bg-white p-5 {{ !$hasAccess ? 'opacity-90' : '' }}">
            <p class="text-xs font-medium uppercase text-emerald-600">{{ $pack->category?->name ?? 'Mock' }}</p>
            <h3 class="mt-1 text-lg font-semibold">{{ $pack->title }}</h3>
            <p class="mt-2 text-sm text-slate-500">{{ $pack->subject?->name }} · {{ $pack->duration_minutes }} min · {{ $pack->effectiveQuestionCount() }} questions</p>
            @if($pack->requires_entitlement && $categoryFee > 0)
            <p class="mt-1 text-xs font-medium {{ $hasAccess ? 'text-emerald-600' : 'text-amber-700' }}">
                @if($categoryUsage)
                    @if($categoryUsage['remaining'] > 0)
                    ✓ {{ $categoryUsage['remaining'] }} of {{ $categoryUsage['limit'] }} plan attempt{{ $categoryUsage['limit'] === 1 ? '' : 's' }} left
                    @else
                    Plan attempts used ({{ $categoryUsage['used'] }}/{{ $categoryUsage['limit'] }})
                    @endif
                @elseif($hasAccess)
                    ✓ Paid access active
                @else
                    {{ $currencySymbol.number_format($categoryFee, 0).' required' }}
                @endif
            </p>
            @endif
            @if($hasAccess)
            @if(isset($activeByPackId[$pack->id]))
            <a href="{{ route('learn.exam.take', $activeByPackId[$pack->id]) }}"
               class="mt-4 inline-block rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-500">Resume exam</a>
            @else
            <a href="{{ route('learn.mock-exams.start', $pack) }}"
               class="mt-4 inline-block rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">Start exam</a>
            @endif
            @else
            <a href="{{ route('learn.billing') }}" class="mt-4 inline-block rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-500">{{ $categoryUsage && $categoryUsage['remaining'] <= 0 ? 'Buy more attempts' : 'Pay to unlock' }}</a>
            @endif
        </div>
        @empty
        <p class="col-span-full py-12 text-center text-slate-500">No mock exams available in this category.</p>
        @endforelse
    </div>
</div>
