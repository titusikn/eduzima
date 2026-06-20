<div>
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold">Attendance</h2>
            <p class="text-sm text-slate-500">Daily presence, absences, and late arrivals</p>
        </div>
        <select wire:model.live="period" class="rounded-lg border-slate-300 text-sm dark:border-slate-600 dark:bg-slate-800">
            <option value="month">This month</option>
            <option value="term">This year</option>
        </select>
    </div>

    <x-parent.child-picker :children="$children" :selected="$selectedStudentUuid" />

    @forelse($attendance as $row)
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-4 dark:border-slate-800 sm:px-6">
            <div>
                <p class="font-semibold">{{ $row['student']->fullName() }}</p>
                <p class="text-xs text-slate-500">{{ $row['student']->section?->schoolClass?->name }} — {{ $row['student']->section?->name }}</p>
            </div>
            <div class="flex gap-4 text-center text-sm">
                <div>
                    <p class="text-lg font-bold text-emerald-600">{{ $row['rate'] !== null ? $row['rate'].'%' : '—' }}</p>
                    <p class="text-xs text-slate-500">Attendance rate</p>
                </div>
                <div>
                    <p class="font-semibold text-emerald-700">{{ $row['present'] }}</p>
                    <p class="text-xs text-slate-500">Present</p>
                </div>
                <div>
                    <p class="font-semibold text-rose-600">{{ $row['absent'] }}</p>
                    <p class="text-xs text-slate-500">Absent</p>
                </div>
                <div>
                    <p class="font-semibold text-amber-600">{{ $row['late'] }}</p>
                    <p class="text-xs text-slate-500">Late</p>
                </div>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500 dark:bg-slate-800">
                    <tr>
                        <th class="px-4 py-3 sm:px-6">Date</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Remarks</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($row['records'] as $record)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 sm:px-6">{{ $record->date->format('M j, Y') }}</td>
                        <td class="px-4 py-3">
                            @php
                                $statusClass = match($record->status->value) {
                                    'present' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200',
                                    'absent' => 'bg-rose-100 text-rose-800 dark:bg-rose-900/30 dark:text-rose-200',
                                    'late' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200',
                                    default => 'bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-200',
                                };
                            @endphp
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $statusClass }}">
                                {{ $record->status->label() }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-slate-500">{{ $record->remarks ?? '—' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="3" class="px-4 py-8 text-center text-slate-500 sm:px-6">No attendance records for this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @empty
    <div class="rounded-2xl border border-slate-200 bg-white px-6 py-12 text-center text-slate-500 dark:border-slate-800 dark:bg-slate-900">
        @if($selectedStudentUuid)
            No attendance data for the selected period.
        @else
            Select a child above to view their attendance history.
        @endif
    </div>
    @endforelse
</div>
