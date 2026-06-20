<div
    x-data
    x-on:visibilitychange.window="$wire.recordTabSwitch()"
    wire:poll.5s="tickTimer"
>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 dark:border-amber-900 dark:bg-amber-950/40">
        <div>
            <h2 class="text-xl font-bold">{{ $exam->title }}</h2>
            <p class="text-sm text-amber-800 dark:text-amber-200">Do not switch tabs. Anti-cheat is active.</p>
        </div>
        <div class="text-right">
            <p class="text-xs uppercase text-slate-500">Time left</p>
            <p class="text-2xl font-mono font-bold" id="timer">{{ gmdate('H:i:s', $remaining) }}</p>
        </div>
    </div>

    @if($attempt->status->value !== 'in_progress')
    <p class="text-rose-600">This attempt is closed.</p>
    @else
    @php $q = $questions[$currentIndex] ?? null; @endphp
    @if($q)
    <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        <p class="text-sm text-slate-500">Question {{ $currentIndex + 1 }} of {{ $questions->count() }}</p>
        <p class="mt-3 text-lg font-medium">{{ $q->stem }}</p>

        <div class="mt-6 space-y-2">
            @if($q->type->value === 'mcq' || $q->type->value === 'true_false')
                @foreach($q->display_options ?? $q->options ?? [] as $opt)
                <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 px-4 py-3 hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">
                    <input type="radio" wire:model.live="responses.{{ $q->id }}" value="{{ $opt }}" name="q{{ $q->id }}" class="border-slate-300">
                    <span>{{ $opt }}</span>
                </label>
                @endforeach
            @else
                <input wire:model.blur="responses.{{ $q->id }}" type="text" class="w-full rounded-lg border-slate-300 dark:bg-slate-800" placeholder="Your answer">
            @endif
        </div>

        <div class="mt-8 flex justify-between">
            <button type="button" wire:click="$set('currentIndex', {{ max(0, $currentIndex - 1) }})" @disabled($currentIndex === 0) class="rounded-lg border px-4 py-2 text-sm disabled:opacity-40">Previous</button>
            @if($currentIndex < $questions->count() - 1)
            <button type="button" wire:click="$set('currentIndex', {{ $currentIndex + 1 }})" class="rounded-lg bg-slate-800 px-4 py-2 text-sm text-white dark:bg-slate-600">Next</button>
            @else
            <button type="button" wire:click="submit" wire:confirm="Submit exam? You cannot change answers after." class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Submit exam</button>
            @endif
        </div>
    </div>
    @endif
    @endif
</div>
