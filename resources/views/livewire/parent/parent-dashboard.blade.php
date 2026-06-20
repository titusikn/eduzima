<div>
    <div class="mb-6">
        <h2 class="text-2xl font-bold tracking-tight">Parent Dashboard</h2>
        <p class="mt-1 text-sm text-slate-500">Monitor attendance, results, and academic performance for your children</p>
    </div>

    <x-parent.child-picker :children="$children" :selected="$selectedStudentUuid" />

    @if($selectedChild && $snapshot)
        {{-- Single child: full academic overview --}}
        <div class="mb-6 flex flex-wrap items-center gap-4 rounded-2xl border border-indigo-200 bg-indigo-50/80 p-5 dark:border-indigo-900 dark:bg-indigo-950/40">
            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-lg font-bold text-white">
                {{ $selectedChild->initials() }}
            </div>
            <div class="min-w-0 flex-1">
                <h3 class="text-xl font-bold text-slate-900 dark:text-white">{{ $selectedChild->fullName() }}</h3>
                <p class="text-sm text-slate-600 dark:text-slate-300">
                    {{ $snapshot['class_label'] ?: 'Class not assigned' }}
                    @if($selectedChild->admission_number)
                        · Adm. {{ $selectedChild->admission_number }}
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('parent.attendance') }}" class="rounded-lg bg-white px-3 py-2 text-sm font-medium text-indigo-700 shadow-sm hover:bg-indigo-50 dark:bg-slate-900 dark:text-indigo-300">Attendance</a>
                <a href="{{ route('parent.results') }}" class="rounded-lg bg-white px-3 py-2 text-sm font-medium text-indigo-700 shadow-sm hover:bg-indigo-50 dark:bg-slate-900 dark:text-indigo-300">Results</a>
            </div>
        </div>

        <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-medium uppercase text-slate-500">Attendance (this month)</p>
                <p class="mt-2 text-3xl font-bold text-emerald-600">{{ $snapshot['attendance']['rate'] !== null ? $snapshot['attendance']['rate'].'%' : '—' }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $snapshot['attendance']['present'] }} present · {{ $snapshot['attendance']['absent'] }} absent · {{ $snapshot['attendance']['late'] }} late</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-medium uppercase text-slate-500">Latest average</p>
                <p class="mt-2 text-3xl font-bold text-indigo-600">
                    @if($snapshot['latest_result'] && $snapshot['latest_result']['summary']->average !== null)
                        {{ number_format($snapshot['latest_result']['summary']->average, 1) }}%
                    @else
                        —
                    @endif
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $snapshot['latest_result']['batch']?->title ?? 'No published results yet' }}
                </p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-medium uppercase text-slate-500">Overall grade</p>
                <p class="mt-2 text-3xl font-bold text-violet-600">{{ $snapshot['latest_result']['summary']->overall_grade ?? '—' }}</p>
                <p class="mt-1 text-xs text-slate-500">
                    @if($snapshot['latest_result'])
                        GPA {{ $snapshot['latest_result']['summary']->gpa ?? '—' }}
                        · Position {{ $snapshot['latest_result']['summary']->position ?? '—' }}
                    @else
                        Awaiting first report card
                    @endif
                </p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-medium uppercase text-slate-500">Report cards</p>
                <p class="mt-2 text-3xl font-bold text-slate-800 dark:text-slate-100">{{ $snapshot['published_results_count'] }}</p>
                <p class="mt-1 text-xs text-slate-500">Published result sheets</p>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                    <h3 class="font-semibold">Attendance</h3>
                    <a href="{{ route('parent.attendance') }}" class="text-sm font-medium text-indigo-600 hover:underline">Full history →</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500 dark:bg-slate-800">
                            <tr>
                                <th class="px-5 py-3">Date</th>
                                <th class="px-5 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($snapshot['attendance']['recent'] as $record)
                                <tr>
                                    <td class="whitespace-nowrap px-5 py-3">{{ $record->date->format('M j, Y') }}</td>
                                    <td class="px-5 py-3">
                                        @php
                                            $statusClass = match($record->status->value) {
                                                'present' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200',
                                                'absent' => 'bg-rose-100 text-rose-800 dark:bg-rose-900/30 dark:text-rose-200',
                                                'late' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200',
                                                default => 'bg-slate-100 text-slate-800',
                                            };
                                        @endphp
                                        <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $statusClass }}">{{ $record->status->label() }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="px-5 py-8 text-center text-slate-500">No attendance recorded this month.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                    <h3 class="font-semibold">Academic performance</h3>
                    <a href="{{ route('parent.results') }}" class="text-sm font-medium text-indigo-600 hover:underline">All results →</a>
                </div>
                @if($snapshot['latest_result'])
                    <div class="border-b border-slate-100 px-5 py-3 dark:border-slate-800">
                        <p class="text-sm font-medium">{{ $snapshot['latest_result']['batch']?->title }}</p>
                        <p class="text-xs text-slate-500">Latest published report card</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500 dark:bg-slate-800">
                                <tr>
                                    <th class="px-5 py-3">Subject</th>
                                    <th class="px-5 py-3">Total</th>
                                    <th class="px-5 py-3">Grade</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($snapshot['latest_result']['scores'] as $score)
                                    <tr>
                                        <td class="px-5 py-3 font-medium">{{ $score->subject?->name ?? '—' }}</td>
                                        <td class="px-5 py-3">{{ $score->total_score ?? '—' }}</td>
                                        <td class="px-5 py-3">{{ $score->grade ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($snapshot['latest_result']['summary']->teacher_comment || $snapshot['latest_result']['summary']->principal_comment)
                        <div class="space-y-2 border-t border-slate-100 px-5 py-4 text-sm dark:border-slate-800">
                            @if($snapshot['latest_result']['summary']->teacher_comment)
                                <p><span class="font-medium text-slate-600 dark:text-slate-400">Teacher:</span> {{ $snapshot['latest_result']['summary']->teacher_comment }}</p>
                            @endif
                            @if($snapshot['latest_result']['summary']->principal_comment)
                                <p><span class="font-medium text-slate-600 dark:text-slate-400">Principal:</span> {{ $snapshot['latest_result']['summary']->principal_comment }}</p>
                            @endif
                        </div>
                    @endif
                @else
                    <p class="px-5 py-10 text-center text-sm text-slate-500">No published results for this child yet.</p>
                @endif
            </div>
        </div>

        <div class="mt-6 grid gap-4 sm:grid-cols-3">
            <a href="{{ route('parent.fees') }}" class="rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-amber-300 dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-medium uppercase text-slate-500">Fees due</p>
                <p class="mt-1 text-xl font-bold text-amber-600">{{ number_format($snapshot['fees_due'], 2) }}</p>
            </a>
            <a href="{{ route('parent.homework') }}" class="rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-violet-300 dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-medium uppercase text-slate-500">Homework</p>
                <p class="mt-1 text-xl font-bold text-violet-600">{{ $snapshot['homework_due'] }} active</p>
            </a>
            <a href="{{ route('parent.notifications') }}" class="rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-indigo-300 dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-medium uppercase text-slate-500">Notifications</p>
                <p class="mt-1 text-xl font-bold text-indigo-600">{{ $overview['unread_notifications'] }} unread</p>
            </a>
        </div>

    @elseif($allSnapshots && $allSnapshots->isNotEmpty())
        {{-- All children: comparison summary --}}
        <p class="mb-4 text-sm text-slate-500">Select a child above for a detailed view, or compare all children below.</p>
        <div class="grid gap-4 md:grid-cols-2">
            @foreach($allSnapshots as $item)
                @php($student = $item['student'])
                <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700 dark:bg-indigo-900 dark:text-indigo-200">
                                {{ $student->initials() }}
                            </div>
                            <div>
                                <p class="font-semibold">{{ $student->fullName() }}</p>
                                <p class="text-xs text-slate-500">{{ $item['class_label'] ?: '—' }}</p>
                            </div>
                        </div>
                        <button type="button" wire:click="$set('selectedStudentUuid', '{{ $student->uuid }}')" class="text-sm font-medium text-indigo-600 hover:underline">View details</button>
                    </div>
                    <dl class="mt-4 grid grid-cols-3 gap-3 text-center text-sm">
                        <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800">
                            <dt class="text-xs text-slate-500">Attendance</dt>
                            <dd class="mt-1 text-lg font-bold text-emerald-600">{{ $item['attendance']['rate'] !== null ? $item['attendance']['rate'].'%' : '—' }}</dd>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800">
                            <dt class="text-xs text-slate-500">Average</dt>
                            <dd class="mt-1 text-lg font-bold text-indigo-600">
                                @if($item['latest_result'] && $item['latest_result']['summary']->average !== null)
                                    {{ number_format($item['latest_result']['summary']->average, 1) }}%
                                @else
                                    —
                                @endif
                            </dd>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800">
                            <dt class="text-xs text-slate-500">Grade</dt>
                            <dd class="mt-1 text-lg font-bold text-violet-600">{{ $item['latest_result'] ? ($item['latest_result']['summary']->overall_grade ?? '—') : '—' }}</dd>
                        </div>
                    </dl>
                </div>
            @endforeach
        </div>

        <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <a href="{{ route('parent.attendance') }}" class="rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-indigo-300 dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-medium uppercase text-slate-500">Attendance (month)</p>
                <p class="mt-2 text-2xl font-bold text-indigo-600">{{ $overview['attendance_rate'] !== null ? $overview['attendance_rate'].'%' : '—' }}</p>
            </a>
            <a href="{{ route('parent.results') }}" class="rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-indigo-300 dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-medium uppercase text-slate-500">Results</p>
                <p class="mt-2 text-2xl font-bold text-emerald-600">{{ $overview['latest_results']->count() }}</p>
                <p class="text-xs text-slate-500">Latest sheets</p>
            </a>
            <a href="{{ route('parent.fees') }}" class="rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-indigo-300 dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-medium uppercase text-slate-500">Fees due</p>
                <p class="mt-2 text-2xl font-bold text-amber-600">{{ number_format($overview['fees_due'], 2) }}</p>
            </a>
            <a href="{{ route('parent.homework') }}" class="rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-indigo-300 dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-medium uppercase text-slate-500">Homework</p>
                <p class="mt-2 text-2xl font-bold text-violet-600">{{ $overview['homework_due'] }}</p>
            </a>
        </div>
    @else
        <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-6 py-12 text-center dark:border-slate-700 dark:bg-slate-900/50">
            <p class="font-medium text-slate-700 dark:text-slate-200">No children linked to your account</p>
            <p class="mt-1 text-sm text-slate-500">Contact the school administrator to link your ward(s).</p>
        </div>
    @endif
</div>
