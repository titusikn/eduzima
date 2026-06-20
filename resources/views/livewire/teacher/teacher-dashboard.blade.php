<div>
    <div class="mb-6">
        <h2 class="text-2xl font-bold tracking-tight">Teacher Dashboard</h2>
        <p class="mt-1 text-sm text-slate-500">Your classes, subjects, and daily tasks</p>
    </div>

    @if(! $teacher)
    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
        <p class="font-medium">Teacher profile not linked</p>
        <p class="mt-1 text-sm">Contact your school admin to complete your teacher setup.</p>
    </div>
    @else
    <div class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase text-slate-500">Assigned classes</p>
            <p class="mt-2 text-2xl font-bold text-indigo-600">{{ $overview['class_count'] }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase text-slate-500">Class arms</p>
            <p class="mt-2 text-2xl font-bold text-indigo-600">{{ $overview['section_count'] }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase text-slate-500">Subjects</p>
            <p class="mt-2 text-2xl font-bold text-violet-600">{{ $overview['subject_count'] }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase text-slate-500">Students</p>
            <p class="mt-2 text-2xl font-bold text-emerald-600">{{ $overview['student_count'] }}</p>
        </div>
        <a href="{{ route('teacher.results.index') }}" class="rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-indigo-300 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase text-slate-500">Result sheets</p>
            <p class="mt-2 text-2xl font-bold text-amber-600">{{ $overview['pending_results'] }}</p>
            <p class="text-xs text-slate-500">Draft / submitted</p>
        </a>
        <a href="{{ route('teacher.homework') }}" class="rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-indigo-300 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase text-slate-500">Assignments</p>
            <p class="mt-2 text-2xl font-bold text-blue-600">{{ $overview['active_homework'] }}</p>
            <p class="text-xs text-slate-500">Due soon</p>
        </a>
        <a href="{{ route('teacher.notifications') }}" class="rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-indigo-300 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase text-slate-500">Notifications</p>
            <p class="mt-2 text-2xl font-bold text-rose-600">{{ $overview['unread_notifications'] }}</p>
        </a>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h3 class="font-semibold">Assigned classes</h3>
                    <a href="{{ route('teacher.students.index') }}" class="text-xs font-medium text-indigo-600 hover:underline">View my students</a>
                </div>
                @forelse($overview['assigned_classes'] as $assignment)
                <div class="border-b border-slate-100 py-4 last:border-0 dark:border-slate-800">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="text-lg font-semibold text-slate-900 dark:text-slate-100">{{ $assignment['class_name'] }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $assignment['student_count'] }} active student(s) across {{ $assignment['arms']->count() }} arm(s)</p>
                        </div>
                    </div>
                    <div class="mt-3 space-y-2">
                        @foreach($assignment['arms'] as $arm)
                        <div class="rounded-xl border border-slate-100 bg-slate-50 px-3 py-2.5 text-sm dark:border-slate-800 dark:bg-slate-950/40">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-medium">{{ $arm['section']->name }}</p>
                                <div class="flex flex-wrap gap-2 text-xs">
                                    @if($arm['is_class_teacher'])
                                    <span class="rounded-full bg-indigo-100 px-2 py-0.5 font-medium text-indigo-800 dark:bg-indigo-950 dark:text-indigo-200">Class teacher</span>
                                    @endif
                                    <span class="rounded-full bg-slate-200 px-2 py-0.5 text-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ $arm['student_count'] }} students</span>
                                </div>
                            </div>
                            @if($arm['subjects'] !== [])
                            <p class="mt-1 text-xs text-slate-500">Subjects: {{ implode(', ', $arm['subjects']) }}</p>
                            @elseif($arm['is_class_teacher'])
                            <p class="mt-1 text-xs text-slate-500">All subjects (class teacher)</p>
                            @endif
                        </div>
                        @endforeach
                    </div>
                </div>
                @empty
                <p class="text-sm text-slate-500">No classes assigned yet. Contact your school admin to assign you as a class teacher or subject teacher.</p>
                @endforelse
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="mb-4 font-semibold">Assigned subjects</h3>
                @forelse($overview['subject_assignments'] as $row)
                <div class="flex justify-between border-b border-slate-100 py-2 text-sm last:border-0 dark:border-slate-800">
                    <span class="font-medium">{{ $row->subject_name }}</span>
                    <span class="text-slate-500">{{ $row->class_name }} — {{ $row->section_name }}</span>
                </div>
                @empty
                <p class="text-sm text-slate-500">No subject assignments yet.</p>
                @endforelse
            </div>
        </div>

        <div class="space-y-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="font-semibold">Today's schedule</h3>
                    <a href="{{ route('teacher.timetable') }}" class="text-xs text-indigo-600 hover:underline">Full timetable</a>
                </div>
                @forelse($overview['today_timetable'] as $slot)
                <div class="border-b border-slate-100 py-2 text-sm last:border-0 dark:border-slate-800">
                    <p class="font-medium">P{{ $slot->period }} · {{ $slot->subject?->name }}</p>
                    <p class="text-xs text-slate-500">{{ $slot->section?->schoolClass?->name }} {{ $slot->section?->name }} · {{ $slot->start_time?->format('H:i') }}–{{ $slot->end_time?->format('H:i') }}</p>
                </div>
                @empty
                <p class="text-sm text-slate-500">No classes scheduled today.</p>
                @endforelse
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="mb-3 font-semibold">Quick links</h3>
                <nav class="grid gap-2">
                    <a href="{{ route('teacher.attendance') }}" class="rounded-lg border px-3 py-2.5 text-sm font-medium hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">Submit attendance</a>
                    <a href="{{ route('teacher.results.index') }}" class="rounded-lg border px-3 py-2.5 text-sm font-medium hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">Results & scores</a>
                    <a href="{{ route('teacher.homework') }}" class="rounded-lg border px-3 py-2.5 text-sm font-medium hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">Manage assignments</a>
                    <a href="{{ route('teacher.students.index') }}" class="rounded-lg border px-3 py-2.5 text-sm font-medium hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">My students</a>
                    <a href="{{ route('teacher.profile') }}" class="rounded-lg border px-3 py-2.5 text-sm font-medium hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">My profile</a>
                </nav>
            </div>
        </div>
    </div>
    @endif
</div>
