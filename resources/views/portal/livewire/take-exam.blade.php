<div
    x-data="portalExam({
        questionCount: @js($questions->count()),
        saveUrl: @js(route('learn.exam.answer', ['attempt' => $attempt->uuid])),
        violationUrl: @js(route('learn.exam.violation', ['attempt' => $attempt->uuid])),
        resultsUrl: @js(route('learn.results.show', ['attempt' => $attempt->uuid])),
        requireFullscreen: @js($pack->require_fullscreen),
        warningLimit: @js($pack->warning_limit),
        initialRemaining: @js($remaining),
    })"
    x-init="init()"
>
    <div class="border-b border-slate-200 bg-white px-4 py-3 shadow-sm sm:px-6 dark:border-slate-800 dark:bg-slate-900">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold">{{ $pack->title }}</h1>
                <p class="text-xs text-amber-700 dark:text-amber-300">Anti-cheat active · Do not leave this tab · Warnings: <span x-text="warnings"></span>/{{ $pack->warning_limit }}</p>
            </div>
            <div class="text-right">
                <p class="text-xs uppercase text-slate-500">Time remaining</p>
                <p class="font-mono text-2xl font-bold text-emerald-700 dark:text-emerald-400" x-text="timerLabel">--:--:--</p>
            </div>
        </div>
    </div>

    <div class="mx-auto max-w-5xl p-4 sm:p-6">
        @if($pack->instructions)
        <div class="mb-4 rounded-lg border border-sky-200 bg-sky-50 p-4 text-sm text-sky-900 dark:border-sky-800 dark:bg-sky-950 dark:text-sky-100">{{ $pack->instructions }}</div>
        @endif

        @forelse($questions as $idx => $q)
        <div
            x-show="currentIndex === {{ $idx }}"
            x-cloak
            class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900"
            data-question-index="{{ $idx }}"
        >
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm text-slate-500">Question <span x-text="currentIndex + 1"></span> of {{ $questions->count() }}</p>
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs dark:bg-slate-800">{{ $q->difficulty->label() }}</span>
            </div>

            <div class="prose max-w-none text-lg font-medium tex2jax_process dark:prose-invert">{!! nl2br(e($q->body)) !!}</div>

            @if($q->image_path && $q->imageUrl())
            <img src="{{ $q->imageUrl() }}" alt="Question diagram" class="mt-4 max-h-64 rounded-lg border object-contain">
            @endif

            <div class="mt-6 space-y-2">
                @foreach($q->displayOptions as $opt)
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 px-4 py-3 transition hover:border-emerald-300 hover:bg-emerald-50/50 dark:border-slate-700 dark:hover:border-emerald-600 {{ ($answers[$q->id] ?? null) == $opt->id ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-950/40' : '' }}">
                    <input type="radio" name="q{{ $q->id }}" value="{{ $opt->id }}"
                           @checked(($answers[$q->id] ?? null) == $opt->id)
                           @change="saveAnswer({{ $q->id }}, {{ $opt->id }})"
                           class="mt-1 border-slate-300 text-emerald-600">
                    <span class="tex2jax_process"><strong>{{ $opt->label }}.</strong> {!! nl2br(e($opt->body)) !!}</span>
                </label>
                @endforeach
            </div>

            <div class="mt-8 flex flex-wrap justify-between gap-3">
                <button type="button" @click="goTo(currentIndex - 1)" :disabled="currentIndex === 0"
                        class="rounded-lg border px-4 py-2 text-sm disabled:opacity-40">Previous</button>
                <button type="button" x-show="currentIndex < questionCount - 1" @click="goTo(currentIndex + 1)"
                        class="rounded-lg bg-slate-800 px-4 py-2 text-sm text-white">Next</button>
                <button type="button" x-show="currentIndex === questionCount - 1" wire:click="submit"
                        wire:confirm="Submit exam? You cannot change answers after."
                        class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Submit exam</button>
            </div>
        </div>
        @empty
        <p class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">No questions loaded for this attempt.</p>
        @endforelse

        @if($questions->isNotEmpty())
        <div class="mt-4 flex flex-wrap gap-1">
            @foreach($questions as $idx => $question)
            <button type="button" @click="goTo({{ $idx }})"
                    class="h-8 w-8 rounded text-xs font-medium {{ ($answers[$question->id] ?? null) ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-200' : 'border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800' }}"
                    :class="{ 'bg-emerald-600 text-white': currentIndex === {{ $idx }} }">
                {{ $idx + 1 }}
            </button>
            @endforeach
        </div>
        @endif
    </div>

    <div x-show="showWarning" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div class="max-w-md rounded-2xl bg-white p-6 text-center shadow-xl dark:bg-slate-900">
            <h3 class="text-lg font-bold text-amber-700">Warning</h3>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300" x-text="warningMessage"></p>
            <button type="button" @click="showWarning = false" class="mt-4 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Continue exam</button>
        </div>
    </div>
</div>

@script
<script>
    Alpine.data('portalExam', (config) => ({
        currentIndex: 0,
        questionCount: config.questionCount,
        remaining: config.initialRemaining,
        warnings: {{ $attempt->warning_count }},
        showWarning: false,
        warningMessage: '',
        timerLabel: '--:--:--',
        expiredHandled: false,
        timerId: null,
        init() {
            this.tick();
            this.timerId = setInterval(() => this.tick(), 1000);
            document.addEventListener('visibilitychange', () => {
                if (document.hidden) this.reportViolation('tab_switch');
            });
            if (config.requireFullscreen) {
                this.enterFullscreen();
                document.addEventListener('fullscreenchange', () => {
                    if (!document.fullscreenElement) this.reportViolation('fullscreen_exit');
                });
            }
            this.typesetMath();
        },
        goTo(index) {
            if (index < 0 || index >= this.questionCount) return;
            this.currentIndex = index;
            this.$nextTick(() => this.typesetMath());
        },
        typesetMath() {
            if (window.MathJax?.typesetPromise) {
                window.MathJax.typesetPromise().catch(() => {});
            }
        },
        tick() {
            if (this.remaining <= 0) {
                if (!this.expiredHandled) {
                    this.expiredHandled = true;
                    if (typeof $wire !== 'undefined') {
                        $wire.submit();
                    }
                }
                return;
            }
            this.remaining--;
            const h = Math.floor(this.remaining / 3600);
            const m = Math.floor((this.remaining % 3600) / 60);
            const s = this.remaining % 60;
            this.timerLabel = [h, m, s].map(v => String(v).padStart(2, '0')).join(':');
        },
        async saveAnswer(questionId, optionId) {
            try {
                const res = await fetch(config.saveUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ question_id: questionId, option_id: optionId }),
                });
                if (!res.ok) {
                    console.warn('Failed to save answer', res.status);
                }
            } catch (e) {
                console.warn('Failed to save answer', e);
            }
        },
        async reportViolation(type) {
            try {
                const res = await fetch(config.violationUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ type }),
                });
                if (!res.ok) return;
                const data = await res.json();
                this.warnings = data.warnings ?? this.warnings;
                this.warningMessage = type === 'tab_switch'
                    ? `You switched tabs. Warning ${this.warnings} of ${config.warningLimit}.`
                    : `You exited fullscreen. Warning ${this.warnings} of ${config.warningLimit}.`;
                this.showWarning = true;
                if (data.auto_submitted) {
                    window.location.href = config.resultsUrl;
                }
            } catch (e) {
                console.warn('Violation report failed', e);
            }
        },
        enterFullscreen() {
            document.documentElement.requestFullscreen?.().catch(() => {});
        },
    }));
</script>
@endscript
