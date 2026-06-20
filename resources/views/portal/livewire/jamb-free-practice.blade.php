<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3">
        <div>
            <h2 class="text-lg font-bold text-emerald-900">{{ $pack->title }}</h2>
            <p class="text-sm text-emerald-800">Free practice — answers and explanations shown instantly</p>
        </div>
        <button wire:click="finish" wire:confirm="Finish practice and view your score?" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Finish practice</button>
    </div>

    @php $q = $questions[$currentIndex] ?? null; @endphp
    @if($q)
    <div class="rounded-2xl border border-slate-200 bg-white p-6" wire:key="question-{{ $q->id }}">
        <p class="text-sm text-slate-500">Question {{ $currentIndex + 1 }} of {{ $questions->count() }}</p>
        <div class="mt-3 text-lg font-medium">{!! nl2br(e($q->body)) !!}</div>

        <div class="mt-6 space-y-2">
            @foreach($q->displayOptions as $opt)
            @php
                $selected = ($selections[$q->id] ?? null) == $opt->id;
                $isRevealed = $revealed[$q->id] ?? false;
                $isCorrect = $opt->is_correct;
            @endphp
            <button type="button" wire:key="option-{{ $q->id }}-{{ $opt->id }}" wire:click="selectOption({{ $q->id }}, {{ $opt->id }})"
                    @class([
                        'w-full rounded-xl border px-4 py-3 text-left text-sm transition',
                        'border-emerald-500 bg-emerald-50' => $isRevealed && $isCorrect,
                        'border-rose-400 bg-rose-50' => $isRevealed && $selected && ! $isCorrect,
                        'border-emerald-500 bg-emerald-50/60 ring-1 ring-emerald-300' => ! $isRevealed && $selected,
                        'hover:border-emerald-300 hover:bg-slate-50' => ! $isRevealed,
                    ])>
                <span class="font-semibold">{{ $opt->label }}.</span> {{ $opt->body }}
                @if($isRevealed && $isCorrect)
                <span class="ml-2 text-xs font-bold text-emerald-700">✓ Correct</span>
                @endif
            </button>
            @endforeach
        </div>

        @if($revealed[$q->id] ?? false)
        <div class="mt-6 rounded-lg border border-sky-200 bg-sky-50 p-4 text-sm text-sky-900">
            <p class="font-semibold">Explanation</p>
            <p class="mt-1">{{ $q->explanation ?: 'No explanation provided for this question.' }}</p>
        </div>
        @endif

        <div class="mt-8 flex justify-between">
            <button type="button" wire:click="$set('currentIndex', {{ max(0, $currentIndex - 1) }})" @disabled($currentIndex === 0) class="rounded-lg border px-4 py-2 text-sm disabled:opacity-40">Previous</button>
            @if($currentIndex < $questions->count() - 1)
            <button type="button" wire:click="$set('currentIndex', {{ $currentIndex + 1 }})" class="rounded-lg bg-slate-800 px-4 py-2 text-sm text-white">Next</button>
            @else
            <button type="button" wire:click="finish" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Finish</button>
            @endif
        </div>
    </div>

    <div class="mt-4 flex flex-wrap gap-1">
        @foreach($questions as $idx => $question)
        <button type="button" wire:key="nav-{{ $question->id }}" wire:click="$set('currentIndex', {{ $idx }})"
                class="h-8 w-8 rounded text-xs font-medium {{ $idx === $currentIndex ? 'bg-emerald-600 text-white' : (($revealed[$question->id] ?? false) ? 'bg-emerald-100 text-emerald-800' : 'border border-slate-200 bg-white') }}">
            {{ $idx + 1 }}
        </button>
        @endforeach
    </div>
    @endif
</div>
