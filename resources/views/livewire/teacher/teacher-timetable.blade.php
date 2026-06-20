<div>
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold">Timetable</h2>
            <p class="text-sm text-slate-500">Your weekly teaching schedule</p>
        </div>
        <select wire:model.live="section_filter" class="rounded-lg border-slate-300 text-sm dark:border-slate-600 dark:bg-slate-800">
            <option value="">All sections</option>
            @foreach($sections as $section)
            <option value="{{ $section->id }}">{{ $section->schoolClass?->name }} — {{ $section->name }}</option>
            @endforeach
        </select>
    </div>

    @if($timetableSlots->isEmpty())
    <p class="rounded-2xl border border-dashed border-slate-200 px-6 py-12 text-center text-slate-500 dark:border-slate-700">No timetable entries. Ask admin to generate the timetable in Academic Management.</p>
    @else
    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <table class="min-w-full border-collapse text-xs sm:text-sm">
            <thead>
                <tr class="bg-slate-50 dark:bg-slate-800">
                    <th class="border-b border-r px-2 py-2 text-left dark:border-slate-700">Period</th>
                    @foreach($grid['days'] as $day)
                    <th class="border-b border-r px-2 py-2 capitalize dark:border-slate-700">{{ $day }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($grid['periods'] as $period)
                <tr>
                    <td class="border-b border-r bg-slate-50 px-2 py-2 font-medium dark:border-slate-700 dark:bg-slate-800">P{{ $period }}</td>
                    @foreach($grid['days'] as $day)
                    @php $cell = $grid['grid'][$day][$period] ?? null; @endphp
                    <td class="min-w-[7rem] border-b border-r px-2 py-2 align-top dark:border-slate-700">
                        @if($cell)
                        <p class="font-medium text-indigo-700 dark:text-indigo-300">{{ $cell->subject?->name }}</p>
                        <p class="text-xs text-slate-500">{{ $cell->section?->schoolClass?->name }} {{ $cell->section?->name }}</p>
                        <p class="text-xs text-slate-400">{{ $cell->start_time?->format('H:i') }}–{{ $cell->end_time?->format('H:i') }}</p>
                        @endif
                    </td>
                    @endforeach
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>
