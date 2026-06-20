<div>
    <div class="mb-6">
        <h2 class="text-2xl font-bold">Homework & E-Learning</h2>
        <p class="text-sm text-slate-500">Class homework and CBT assignment submissions with grades for your children</p>
    </div>

    <x-parent.child-picker :children="$children" :selected="$selectedStudentUuid" />

    @if($learningAssignments->isNotEmpty())
    <div class="mb-10">
        <h3 class="mb-4 text-lg font-semibold text-slate-900 dark:text-white">CBT & E-Learning assignments</h3>
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach($learningAssignments as $asg)
            @php
                $relevantChildren = $children
                    ->whereIn('id', $scopedStudentIds)
                    ->where('section_id', $asg->section_id);
            @endphp
            <article class="rounded-2xl border border-violet-200 bg-white p-5 dark:border-violet-900 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-2">
                    <h4 class="font-semibold">{{ $asg->title }}</h4>
                    <span class="shrink-0 rounded-full bg-violet-100 px-2 py-0.5 text-xs font-medium text-violet-800 dark:bg-violet-950 dark:text-violet-200">E-Learning</span>
                </div>
                <p class="mt-1 text-xs text-slate-500">{{ $asg->section?->schoolClass?->name }} — {{ $asg->section?->name }} · {{ $asg->subject?->name ?? 'General' }} · {{ $asg->max_score }} pts</p>
                @if($asg->description)
                <p class="mt-3 text-sm text-slate-600 dark:text-slate-400">{{ Str::limit($asg->description, 200) }}</p>
                @endif
                <p class="mt-2 text-sm font-medium text-indigo-600">Due {{ $asg->due_date->format('l, M j, Y') }}</p>

                <div class="mt-4 space-y-3">
                    @foreach($relevantChildren as $child)
                    @php $submission = $asg->submissions->firstWhere('student_id', $child->id); @endphp
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/50">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-medium text-slate-800 dark:text-slate-100">{{ $child->fullName() }}</p>
                            @if($submission)
                            <span class="shrink-0 rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">Submitted</span>
                            @else
                            <span class="shrink-0 rounded-full bg-slate-200 px-2 py-0.5 text-xs font-medium text-slate-700 dark:bg-slate-700 dark:text-slate-200">Not submitted</span>
                            @endif
                        </div>

                        @if($submission)
                        <p class="mt-2 text-xs text-slate-500">Submitted {{ $submission->submitted_at?->format('M j, Y g:i A') ?? '—' }}</p>
                        @if($submission->content)
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300 whitespace-pre-wrap">{{ Str::limit($submission->content, 200) }}</p>
                        @endif
                        @if($submission->score !== null)
                        <p class="mt-2 text-sm font-semibold text-indigo-600 dark:text-indigo-400">
                            Score: {{ number_format((float) $submission->score, 1) }} / {{ $asg->max_score }}
                        </p>
                        @if($submission->feedback)
                        <p class="mt-1 text-xs text-slate-500"><span class="font-medium">Teacher feedback:</span> {{ $submission->feedback }}</p>
                        @endif
                        @else
                        <p class="mt-2 text-xs text-amber-700 dark:text-amber-300">Awaiting teacher grading</p>
                        @endif
                        @else
                        <p class="mt-2 text-xs text-slate-500">Your child has not submitted this assignment yet.</p>
                        @endif
                    </div>
                    @endforeach
                </div>
            </article>
            @endforeach
        </div>
    </div>
    @endif

    @if($assignments->isNotEmpty())
    <div>
        <h3 class="mb-4 text-lg font-semibold text-slate-900 dark:text-white">Class homework</h3>
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach($assignments as $hw)
            @php
                $relevantChildren = $children
                    ->whereIn('id', $scopedStudentIds)
                    ->where('section_id', $hw->section_id);
            @endphp
            <article class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 {{ $hw->isOverdue() ? 'border-rose-200 dark:border-rose-900' : '' }}">
                <div class="flex items-start justify-between gap-2">
                    <h4 class="font-semibold">{{ $hw->title }}</h4>
                    @if($hw->isOverdue())
                    <span class="shrink-0 rounded-full bg-rose-100 px-2 py-0.5 text-xs font-medium text-rose-700 dark:bg-rose-900 dark:text-rose-200">Overdue</span>
                    @elseif($hw->due_date->isToday())
                    <span class="shrink-0 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-700 dark:bg-amber-900 dark:text-amber-200">Due today</span>
                    @endif
                </div>
                <p class="mt-1 text-xs text-slate-500">{{ $hw->section?->schoolClass?->name }} — {{ $hw->section?->name }} · {{ $hw->subject?->name ?? 'General' }} · {{ $hw->max_score }} pts</p>
                @if($hw->description)
                <p class="mt-3 text-sm text-slate-600 dark:text-slate-400">{{ Str::limit($hw->description, 200) }}</p>
                @endif
                <p class="mt-2 text-sm font-medium text-indigo-600">Due {{ $hw->due_date->format('l, M j, Y') }}</p>

                <div class="mt-4 space-y-3">
                    @foreach($relevantChildren as $child)
                    @php $submission = $hw->submissions->firstWhere('student_id', $child->id); @endphp
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-800/50">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-medium text-slate-800 dark:text-slate-100">{{ $child->fullName() }}</p>
                            @if($submission)
                            <span class="shrink-0 rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">Submitted</span>
                            @else
                            <span class="shrink-0 rounded-full bg-slate-200 px-2 py-0.5 text-xs font-medium text-slate-700 dark:bg-slate-700 dark:text-slate-200">Not submitted</span>
                            @endif
                        </div>

                        @if($submission)
                        <p class="mt-2 text-xs text-slate-500">Submitted {{ $submission->submitted_at?->format('M j, Y g:i A') ?? '—' }}</p>
                        @if($submission->content)
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300 whitespace-pre-wrap">{{ Str::limit($submission->content, 200) }}</p>
                        @endif
                        @if($submission->score !== null)
                        <p class="mt-2 text-sm font-semibold text-indigo-600 dark:text-indigo-400">
                            Score: {{ number_format((float) $submission->score, 1) }} / {{ $hw->max_score }}
                        </p>
                        @if($submission->feedback)
                        <p class="mt-1 text-xs text-slate-500"><span class="font-medium">Teacher feedback:</span> {{ $submission->feedback }}</p>
                        @endif
                        @else
                        <p class="mt-2 text-xs text-amber-700 dark:text-amber-300">Awaiting teacher grading</p>
                        @endif
                        @else
                        <p class="mt-2 text-xs text-slate-500">Your child has not submitted this assignment yet.</p>
                        @endif
                    </div>
                    @endforeach
                </div>
            </article>
            @endforeach
        </div>
    </div>
    @endif

    @if($learningAssignments->isEmpty() && $assignments->isEmpty())
    <p class="rounded-2xl border border-dashed border-slate-200 px-6 py-12 text-center text-slate-500 dark:border-slate-700">No homework or E-Learning assignments right now.</p>
    @endif
</div>
