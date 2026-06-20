<div>
    <div class="mb-6">
        <h2 class="text-2xl font-bold">Homework</h2>
        <p class="text-sm text-slate-500">View and submit assignments from your teachers</p>
        @if($student->section)
        <p class="mt-1 text-sm text-indigo-700 dark:text-indigo-300">
            Class: <strong>{{ $student->section->schoolClass?->name }} — {{ $student->section->name }}</strong>
        </p>
        @endif
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        @forelse($assignments as $hw)
        @php $submission = $hw->submissions->first(); @endphp
        <article class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-start justify-between gap-2">
                <h3 class="font-semibold">{{ $hw->title }}</h3>
                @if($submission)
                <span class="shrink-0 rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">Submitted</span>
                @elseif($hw->isOverdue())
                <span class="shrink-0 rounded-full bg-rose-100 px-2 py-0.5 text-xs font-medium text-rose-800 dark:bg-rose-950 dark:text-rose-200">Overdue</span>
                @endif
            </div>
            <p class="mt-1 text-xs text-slate-500">{{ $hw->subject?->name }} · Due {{ $hw->due_date->format('M j, Y') }} · {{ $hw->max_score }} pts</p>
            @if($hw->description)
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">{{ $hw->description }}</p>
            @endif

            @if($submission)
            <div class="mt-4 rounded-xl bg-slate-50 p-3 text-sm dark:bg-slate-800">
                <p class="text-xs font-medium text-slate-500">Your submission · {{ $submission->submitted_at->format('M j, Y H:i') }}</p>
                <p class="mt-1 whitespace-pre-wrap">{{ Str::limit($submission->content, 300) }}</p>
                @if($submission->score !== null)
                <p class="mt-2 font-semibold text-indigo-600">Score: {{ number_format($submission->score, 1) }} / {{ $hw->max_score }}</p>
                @if($submission->feedback)
                <p class="mt-1 text-xs text-slate-500">Feedback: {{ $submission->feedback }}</p>
                @endif
                @else
                <p class="mt-2 text-xs text-slate-500">Awaiting teacher grading</p>
                @endif
            </div>
            @else
            <form wire:submit="submit('{{ $hw->uuid }}')" class="mt-4">
                <textarea
                    wire:model="answers.{{ $hw->uuid }}"
                    rows="4"
                    class="w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800"
                    placeholder="Type your answer here…"
                    required
                ></textarea>
                <button type="submit" class="mt-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Submit homework</button>
            </form>
            @endif
        </article>
        @empty
        <p class="col-span-full py-8 text-center text-slate-500">No homework assignments right now.</p>
        @endforelse
    </div>
</div>
