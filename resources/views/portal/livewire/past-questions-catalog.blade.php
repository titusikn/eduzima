<div>
    @if(session('error'))
    <div class="mb-4 rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
    @endif

    <div class="mb-8">
        <h2 class="text-2xl font-bold">{{ $title }}</h2>
        <p class="mt-1 text-sm text-slate-500">Study past questions with full solutions — access is included when you purchase the matching mock exam plan.</p>
    </div>

    @if($hasAccess)
    <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950/40">
        ✓ Your subscription is active
        @if(! empty($accessViaMock))
        <span class="text-indigo-700">(included with your mock exam plan)</span>
        @endif
        @if($accessExpiresAt ?? null)
        — access until {{ $accessExpiresAt->format('M j, Y') }}
        @endif
    </div>
    @else
    <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        Get a {{ $examType->label() }} mock exam plan to unlock all past questions with correct answers.
        <a href="{{ route('learn.billing') }}" class="ml-1 font-semibold underline">View mock plans →</a>
    </div>
    @endif

    <div class="mb-6 flex flex-wrap gap-3">
        <select wire:model.live="year" class="rounded-lg border-slate-300 dark:bg-slate-800">
            @foreach($years as $y)
            <option value="{{ $y }}">{{ $y }}</option>
            @endforeach
        </select>
        <select wire:model.live="subjectId" class="rounded-lg border-slate-300 dark:bg-slate-800">
            <option value="">All subjects</option>
            @foreach($subjects as $s)
            <option value="{{ $s->id }}">{{ $s->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse($packs as $pack)
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase text-indigo-600">{{ $examType->label() }} {{ $pack->effectiveYear() ?? '—' }}</p>
            <h3 class="mt-1 text-lg font-semibold">{{ $pack->title }}</h3>
            @if($pack->subject)
            <p class="text-xs text-slate-500">{{ $pack->subject->name }}</p>
            @endif
            <p class="mt-2 text-sm text-slate-500">{{ $pack->question_count }} questions with answers</p>
            @if($hasAccess)
            <a href="{{ route('learn.past.study', $pack) }}"
               wire:navigate
               class="mt-4 inline-block rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">
                Study now →
            </a>
            @else
            <a href="{{ route('learn.billing') }}"
               class="mt-4 inline-block rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-500">
                Get mock plan
            </a>
            @endif
        </div>
        @empty
        <p class="col-span-full py-12 text-center text-slate-500">No past papers for this year yet.</p>
        @endforelse
    </div>
</div>
