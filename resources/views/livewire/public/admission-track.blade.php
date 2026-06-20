<div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-xl dark:border-slate-700 dark:bg-slate-900">
    <h2 class="text-2xl font-bold">Track Application — {{ $school->name }}</h2>
    <p class="mt-1 text-sm text-slate-500">Enter your application number and email to view status.</p>

    <form wire:submit="track" class="mt-6 grid gap-4">
        <div>
            <label class="text-sm font-medium">Application number</label>
            <input wire:model="application_number" class="mt-1 w-full rounded-lg border-slate-300 font-mono dark:bg-slate-800" placeholder="APP-..." required>
            @error('application_number')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="text-sm font-medium">Email address</label>
            <input wire:model="email" type="email" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800" required>
            @error('email')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 font-semibold text-white hover:bg-indigo-700">Track status</button>
    </form>

    @if($searched)
        @if($admission)
            @php
                $steps = ['submitted', 'under_review', 'exam_scheduled', 'interview_scheduled', 'approved'];
                $current = array_search($admission->status->value, $steps);
                if ($admission->status->value === 'rejected') { $current = false; }
                if ($admission->status->value === 'waitlisted') { $current = 3; }
            @endphp
            <div class="mt-8 rounded-xl border border-slate-200 p-6 dark:border-slate-700">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="font-mono text-sm text-slate-500">{{ $admission->application_number }}</p>
                        <h3 class="text-lg font-bold">{{ $admission->fullName() }}</h3>
                        <p class="text-sm text-slate-500">{{ $admission->schoolClass?->name }}</p>
                    </div>
                    <span class="rounded-full px-3 py-1 text-sm font-medium bg-{{ $admission->status->color() }}-100 text-{{ $admission->status->color() }}-800">
                        {{ $admission->status->label() }}
                    </span>
                </div>

                @if($admission->status->value !== 'rejected')
                <div class="mt-6 flex justify-between text-xs font-medium text-slate-500">
                    @foreach(['Submitted', 'Review', 'Exam', 'Interview', 'Decision'] as $i => $label)
                        <span class="{{ $current !== false && $i <= $current ? 'text-indigo-600' : '' }}">{{ $label }}</span>
                    @endforeach
                </div>
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                    <div class="h-full rounded-full bg-indigo-600 transition-all" style="width: {{ $current === false ? 0 : (($current + 1) / 5 * 100) }}%"></div>
                </div>
                @endif

                @if($admission->admission_number)
                    <p class="mt-4 text-sm"><strong>Admission number:</strong> <span class="font-mono text-indigo-600">{{ $admission->admission_number }}</span></p>
                @endif
                @if($admission->entrance_exam_scheduled_at)
                    <p class="mt-2 text-sm"><strong>Entrance exam:</strong> {{ $admission->entrance_exam_scheduled_at->format('M d, Y H:i') }}</p>
                @endif
                @if($admission->rejection_reason)
                    <p class="mt-2 text-sm text-rose-600"><strong>Reason:</strong> {{ $admission->rejection_reason }}</p>
                @endif
                <p class="mt-4 text-xs text-slate-400">Submitted {{ $admission->submitted_at?->format('M d, Y') ?? $admission->created_at->format('M d, Y') }}</p>
            </div>
        @else
            <p class="mt-6 rounded-lg bg-rose-50 p-4 text-sm text-rose-700 dark:bg-rose-950">No application found with those details.</p>
        @endif
    @endif

    <a href="{{ route('public.admission', $school) }}" class="mt-6 inline-block text-sm text-indigo-600 hover:underline">← New application</a>
</div>
