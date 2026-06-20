<div>
    <div class="mb-6">
        <h2 class="text-2xl font-bold">My Timetable</h2>
        <p class="text-sm text-slate-500">{{ $student?->section?->schoolClass?->name }} — {{ $student?->section?->name }}</p>
    </div>

    @if($entries->isEmpty())
    <p class="rounded-2xl border border-dashed border-slate-200 px-6 py-12 text-center text-slate-500 dark:border-slate-700">No timetable published for your class yet.</p>
    @else
    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <table class="min-w-full border-collapse text-sm">
            <thead>
                <tr class="bg-slate-50 dark:bg-slate-800">
                    <th class="border-b border-r px-3 py-2 text-left">Period</th>
                    @foreach($grid['days'] as $day)
                    <th class="border-b border-r px-3 py-2 capitalize">{{ $day }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($grid['periods'] as $period)
                <tr>
                    <td class="border-b border-r bg-slate-50 px-3 py-2 font-medium dark:border-slate-700 dark:bg-slate-800">P{{ $period }}</td>
                    @foreach($grid['days'] as $day)
                    @php $cell = $grid['grid'][$day][$period] ?? null; @endphp
                    <td class="min-w-[7rem] border-b border-r px-3 py-2 align-top dark:border-slate-700">
                        @if($cell)
                        <p class="font-medium text-indigo-700 dark:text-indigo-300">{{ $cell->subject?->name }}</p>
                        <p class="text-xs text-slate-500">{{ $cell->teacher?->user?->name }}</p>
                        <p class="text-xs text-slate-400">{{ $cell->classroom?->name ?? $cell->room }}</p>
                        @if($cell->start_time)<p class="text-xs text-slate-400">{{ \Carbon\Carbon::parse($cell->start_time)->format('H:i') }}–{{ \Carbon\Carbon::parse($cell->end_time)->format('H:i') }}</p>@endif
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
