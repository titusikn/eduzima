@php
    $student = $overview['student'];
    $attendance = $overview['attendance_month'];
    $latest = $overview['latest_result'];
@endphp
<div>
    {{-- Welcome hero --}}
    <div class="relative overflow-hidden rounded-3xl border border-slate-200 bg-gradient-to-br from-indigo-600 via-indigo-700 to-violet-800 p-6 text-white shadow-lg dark:border-slate-800 sm:p-8">
        <div class="absolute -right-8 -top-8 h-40 w-40 rounded-full bg-white/10 blur-2xl"></div>
        <div class="absolute -bottom-12 -left-8 h-32 w-32 rounded-full bg-violet-400/20 blur-xl"></div>
        <div class="relative flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex min-w-0 items-center gap-4">
                @if($student->passportUrl())
                <img src="{{ $student->passportUrl() }}" alt="" class="h-16 w-16 shrink-0 rounded-2xl border-2 border-white/30 object-cover shadow-md sm:h-20 sm:w-20">
                @else
                <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl border-2 border-white/30 bg-white/20 text-xl font-bold sm:h-20 sm:w-20">
                    {{ $student->initials() }}
                </div>
                @endif
                <div class="min-w-0">
                    <p class="text-sm font-medium text-indigo-100">Welcome back</p>
                    <h2 class="truncate text-2xl font-bold tracking-tight sm:text-3xl">{{ $student->fullName() }}</h2>
                    <p class="mt-1 text-sm text-indigo-100">
                        {{ $overview['class_label'] ?? 'Class not assigned' }}
                        @if($student->admission_number)
                        · {{ $student->admission_number }}
                        @endif
                    </p>
                    @if($student->school)
                    <p class="mt-0.5 text-xs text-indigo-200/90">{{ $student->school->name }}</p>
                    @endif
                </div>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2 sm:justify-end">
                <a href="{{ route('student.learning') }}" class="inline-flex items-center rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-indigo-700 shadow-sm transition hover:bg-indigo-50">
                    E-Learning
                </a>
                <a href="{{ route('student.results') }}" class="inline-flex items-center rounded-xl border border-white/40 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/10">
                    My results
                </a>
            </div>
        </div>
    </div>

    {{-- Stat cards --}}
    <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Attendance (month)</p>
            <p class="mt-2 text-3xl font-bold text-indigo-600 dark:text-indigo-400">
                {{ $attendance['rate'] !== null ? $attendance['rate'].'%' : '—' }}
            </p>
            <p class="mt-1 text-xs text-slate-500">{{ $attendance['total'] }} day(s) recorded</p>
        </div>
        <a href="{{ route('student.results') }}" class="rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-emerald-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-emerald-700">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Latest average</p>
            <p class="mt-2 text-3xl font-bold text-emerald-600 dark:text-emerald-400">
                {{ $latest?->average !== null ? number_format($latest->average, 1).'%' : '—' }}
            </p>
            <p class="mt-1 truncate text-xs text-slate-500">{{ $latest?->batch?->title ?? 'No published results' }}</p>
        </a>
        <a href="{{ route('student.learning') }}" class="rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-violet-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Open exams</p>
            <p class="mt-2 text-3xl font-bold text-violet-600 dark:text-violet-400">{{ $overview['open_exams'] }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $overview['upcoming_exams'] }} upcoming</p>
        </a>
        <a href="{{ route('student.learning') }}" class="rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-amber-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Assignments due</p>
            <p class="mt-2 text-3xl font-bold text-amber-600 dark:text-amber-400">{{ $overview['pending_assignments'] }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $overview['materials_count'] }} study materials</p>
        </a>
        <a href="{{ route('student.notifications') }}" class="rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-rose-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 sm:col-span-2 xl:col-span-1">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Notifications</p>
            <p class="mt-2 text-3xl font-bold text-rose-600 dark:text-rose-400">{{ $overview['unread_notifications'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Unread</p>
        </a>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        {{-- Main column --}}
        <div class="space-y-6 lg:col-span-2">
            {{-- Class & profile summary --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="font-semibold text-slate-900 dark:text-white">My class</h3>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium uppercase text-slate-500">Current class</dt>
                        <dd class="mt-1 font-medium">{{ $student->section?->schoolClass?->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase text-slate-500">Class arm</dt>
                        <dd class="mt-1 font-medium">{{ $student->section?->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase text-slate-500">Admission no.</dt>
                        <dd class="mt-1 font-medium">{{ $student->admission_number ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase text-slate-500">Roll no.</dt>
                        <dd class="mt-1 font-medium">{{ $student->roll_number ?? '—' }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Attendance breakdown --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="font-semibold">Attendance this month</h3>
                @if($attendance['total'] > 0)
                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div class="rounded-xl bg-emerald-50 p-3 dark:bg-emerald-950/40">
                        <p class="text-xs text-emerald-700 dark:text-emerald-300">Present</p>
                        <p class="text-xl font-bold text-emerald-800 dark:text-emerald-200">{{ $attendance['present'] }}</p>
                    </div>
                    <div class="rounded-xl bg-amber-50 p-3 dark:bg-amber-950/40">
                        <p class="text-xs text-amber-700 dark:text-amber-300">Late</p>
                        <p class="text-xl font-bold text-amber-800 dark:text-amber-200">{{ $attendance['late'] }}</p>
                    </div>
                    <div class="rounded-xl bg-rose-50 p-3 dark:bg-rose-950/40">
                        <p class="text-xs text-rose-700 dark:text-rose-300">Absent</p>
                        <p class="text-xl font-bold text-rose-800 dark:text-rose-200">{{ $attendance['absent'] }}</p>
                    </div>
                    <div class="rounded-xl bg-slate-100 p-3 dark:bg-slate-800">
                        <p class="text-xs text-slate-600 dark:text-slate-400">Excused</p>
                        <p class="text-xl font-bold text-slate-800 dark:text-slate-200">{{ $attendance['excused'] }}</p>
                    </div>
                </div>
                @if($attendance['rate'] !== null)
                <div class="mt-4">
                    <div class="mb-1 flex justify-between text-xs text-slate-500">
                        <span>Attendance rate</span>
                        <span class="font-medium text-indigo-600">{{ $attendance['rate'] }}%</span>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                        <div class="h-full rounded-full bg-gradient-to-r from-indigo-500 to-violet-500 transition-all" style="width: {{ min(100, $attendance['rate']) }}%"></div>
                    </div>
                </div>
                @endif
                @else
                <p class="mt-3 text-sm text-slate-500">No attendance records for this month yet.</p>
                @endif
            </div>

            {{-- Academic performance --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="font-semibold">Academic performance</h3>
                    <a href="{{ route('student.results') }}" class="text-sm text-indigo-600 hover:underline dark:text-indigo-400">View all results</a>
                </div>
                @if($latest)
                <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-100 bg-slate-50/80 p-4 dark:border-slate-800 dark:bg-slate-800/50">
                    <div>
                        <p class="font-medium">{{ $latest->batch?->title ?? 'Result sheet' }}</p>
                        <p class="text-xs text-slate-500">Published {{ $latest->batch?->published_at?->format('M d, Y') ?? '—' }}</p>
                    </div>
                    <div class="flex flex-wrap gap-6 text-center sm:text-right">
                        <div>
                            <p class="text-2xl font-bold text-emerald-600">{{ $latest->average !== null ? number_format($latest->average, 1).'%' : '—' }}</p>
                            <p class="text-xs text-slate-500">Average</p>
                        </div>
                        <div>
                            <p class="text-2xl font-bold text-indigo-600">{{ $latest->gpa ?? '—' }}</p>
                            <p class="text-xs text-slate-500">GPA</p>
                        </div>
                        <div>
                            <p class="text-2xl font-bold text-violet-600">{{ $latest->position ?? '—' }}</p>
                            <p class="text-xs text-slate-500">Position</p>
                        </div>
                    </div>
                </div>
                <p class="mt-3 text-xs text-slate-500">{{ $overview['published_results_count'] }} published result sheet(s) on file.</p>
                @else
                <p class="text-sm text-slate-500">No published results yet. Check back when your school releases report cards.</p>
                @endif
            </div>

            {{-- Recent exam attempts --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="font-semibold">Recent exam attempts</h3>
                    <a href="{{ route('student.learning') }}" class="text-sm text-indigo-600 hover:underline dark:text-indigo-400">Go to E-Learning</a>
                </div>
                @forelse($overview['recent_attempts'] as $attempt)
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 py-3 last:border-0 dark:border-slate-800">
                    <div class="min-w-0">
                        <p class="truncate font-medium">{{ $attempt->exam?->title ?? 'Exam' }}</p>
                        <p class="text-xs text-slate-500">{{ $attempt->exam?->subject?->name }} · {{ $attempt->status->label() }}</p>
                    </div>
                    <div class="text-right">
                        @if($attempt->percentage !== null)
                        <p class="text-lg font-bold text-indigo-600">{{ number_format($attempt->percentage, 1) }}%</p>
                        @else
                        <p class="text-sm text-slate-500">—</p>
                        @endif
                        <p class="text-xs text-slate-500">{{ $attempt->submitted_at?->format('M d, H:i') ?? $attempt->started_at?->format('M d, H:i') ?? '' }}</p>
                    </div>
                </div>
                @empty
                <p class="text-sm text-slate-500">You have not attempted any online exams yet.</p>
                @endforelse
            </div>
        </div>

        {{-- Sidebar --}}
        <div class="space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="font-semibold">Today's schedule</h3>
                    <a href="{{ route('student.timetable') }}" class="text-xs text-indigo-600 hover:underline dark:text-indigo-400">Full timetable</a>
                </div>
                @forelse($overview['today_timetable'] as $slot)
                <div class="border-b border-slate-100 py-2.5 text-sm last:border-0 dark:border-slate-800">
                    <p class="font-medium">Period {{ $slot->period }} · {{ $slot->subject?->name ?? 'Subject' }}</p>
                    <p class="text-xs text-slate-500">
                        {{ $slot->start_time?->format('H:i') }}–{{ $slot->end_time?->format('H:i') }}
                        @if($slot->room)
                        · {{ $slot->room }}
                        @endif
                    </p>
                </div>
                @empty
                <p class="text-sm text-slate-500">No classes scheduled for {{ now()->format('l') }}.</p>
                @endforelse
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="mb-3 font-semibold">Quick links</h3>
                <nav class="grid gap-2">
                    <a href="{{ route('student.homework') }}" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-medium transition hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">Homework</a>
                    <a href="{{ route('student.learning') }}" class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-medium transition hover:border-indigo-300 hover:bg-indigo-50/50 dark:border-slate-700 dark:hover:border-indigo-700 dark:hover:bg-indigo-950/30">
                        <span class="text-indigo-600">E-Learning</span>
                        <span class="ml-auto text-xs text-slate-500">{{ $overview['open_exams'] }} open</span>
                    </a>
                    <a href="{{ route('student.results') }}" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-medium transition hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">My results</a>
                    <a href="{{ route('student.timetable') }}" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-medium transition hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">Timetable</a>
                    <a href="{{ route('student.notifications') }}" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-medium transition hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">Notifications</a>
                    <a href="{{ route('student.profile') }}" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-medium transition hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">Profile settings</a>
                </nav>
            </div>
        </div>
    </div>
</div>
