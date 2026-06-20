<div>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 print:hidden">
        <div>
            <a href="{{ \App\Support\ResultRoutes::route('index') }}" class="text-sm text-indigo-600">← Results</a>
            <h2 class="text-xl font-bold">Broadsheet — {{ $batch->title }}</h2>
        </div>
        <button onclick="window.print()" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Print</button>
    </div>

    <div class="overflow-x-auto rounded-2xl border bg-white print:border-0 dark:bg-slate-900">
        <table class="min-w-full text-xs">
            <thead>
                <tr class="bg-slate-100">
                    <th class="px-2 py-2">Pos</th>
                    <th class="px-2 py-2 text-left">Student</th>
                    @if($rows->isNotEmpty())
                        @foreach($rows->first()['subjects'] as $sub)
                        <th class="px-2 py-2">{{ $sub->code ?? $sub->name }}</th>
                        @endforeach
                    @endif
                    <th class="px-2 py-2">Total</th>
                    <th class="px-2 py-2">Avg%</th>
                    <th class="px-2 py-2">GPA</th>
                    <th class="px-2 py-2">Grade</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $row)
                <tr class="border-t">
                    <td class="px-2 py-1 text-center">{{ $row['summary']->position }}</td>
                    <td class="px-2 py-1 font-medium">{{ $row['student']->fullName() }}</td>
                    @foreach($row['subjects'] as $sub)
                    @php $sc = $row['scores'][$sub->id] ?? null; @endphp
                    <td class="px-2 py-1 text-center">{{ $sc?->total_score ?? '—' }}</td>
                    @endforeach
                    <td class="px-2 py-1 text-center">{{ $row['summary']->total_obtained }}</td>
                    <td class="px-2 py-1 text-center">{{ $row['summary']->average }}</td>
                    <td class="px-2 py-1 text-center">{{ $row['summary']->gpa }}</td>
                    <td class="px-2 py-1 text-center font-bold">{{ $row['summary']->overall_grade }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
