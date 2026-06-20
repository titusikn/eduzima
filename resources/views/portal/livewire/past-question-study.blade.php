<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route($catalogRoute) }}" class="text-sm font-medium text-emerald-600 hover:underline">← Back to catalog</a>
            <h2 class="mt-2 text-xl font-bold">{{ $pack->title }}</h2>
            <p class="text-sm text-slate-500">Study mode — correct answers are shown for every question</p>
            @if($accessExpiresAt ?? null)
            <p class="mt-1 text-xs text-emerald-700">
                Access until {{ $accessExpiresAt->format('M j, Y') }}
                @if(! empty($accessViaMock))
                <span class="text-indigo-700">(included with your mock exam plan)</span>
                @endif
            </p>
            @endif
        </div>
    </div>

    @php $q = $questions[$currentIndex] ?? null; @endphp
    @if($q)
    <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900" wire:key="question-{{ $q->id }}">
        <p class="text-sm text-slate-500">Question {{ $currentIndex + 1 }} of {{ $questions->count() }}</p>
        <div class="mt-3 text-lg font-medium">{!! nl2br(e($q->body)) !!}</div>

        <div class="mt-6 space-y-2">
            @foreach($q->displayOptions ?? $q->options ?? [] as $opt)
            <div @class([
                'w-full rounded-xl border px-4 py-3 text-left text-sm',
                'border-emerald-500 bg-emerald-50 dark:bg-emerald-950/40' => $opt->is_correct,
                'border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800/50' => ! $opt->is_correct,
            ])>
                <span class="font-semibold">{{ $opt->label }}.</span> {{ $opt->body }}
                @if($opt->is_correct)
                <span class="ml-2 text-xs font-bold text-emerald-700 dark:text-emerald-300">✓ Correct answer</span>
                @endif
            </div>
            @endforeach
        </div>

        @if($q->explanation)
        <div class="mt-6 rounded-lg border border-sky-200 bg-sky-50 p-4 text-sm text-sky-900 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-100">
            <p class="font-semibold">Explanation</p>
            <p class="mt-1">{{ $q->explanation }}</p>
        </div>
        @endif

        <div class="mt-8 flex justify-between">
            <button type="button" wire:click="$set('currentIndex', {{ max(0, $currentIndex - 1) }})" @disabled($currentIndex === 0) class="rounded-lg border px-4 py-2 text-sm disabled:opacity-40">Previous</button>
            @if($currentIndex < $questions->count() - 1)
            <button type="button" wire:click="$set('currentIndex', {{ $currentIndex + 1 }})" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Next</button>
            @endif
        </div>
    </div>

    <div class="mt-4 flex flex-wrap gap-1">
        @foreach($questions as $idx => $question)
        <button type="button" wire:key="nav-{{ $question->id }}" wire:click="$set('currentIndex', {{ $idx }})"
                class="h-8 w-8 rounded text-xs font-medium {{ $idx === $currentIndex ? 'bg-emerald-600 text-white' : 'border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800' }}">
            {{ $idx + 1 }}
        </button>
        @endforeach
    </div>
    @else
    <p class="rounded-2xl border border-dashed border-slate-200 px-6 py-12 text-center text-slate-500">No questions in this pack yet.</p>
    @endif
</div>
