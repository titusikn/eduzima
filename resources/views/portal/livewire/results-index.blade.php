<div>
    @if(session('status'))
    <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <div class="mb-8">
        <h2 class="text-2xl font-bold">My results</h2>
        <p class="mt-1 text-sm text-slate-500">Auto-graded CBT results with analytics and downloadable slips</p>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-4 py-3 text-left">Exam</th>
                    <th class="px-4 py-3 text-left">Score</th>
                    <th class="px-4 py-3 text-left">Grade</th>
                    <th class="px-4 py-3 text-left">Position</th>
                    <th class="px-4 py-3 text-left">Result</th>
                    <th class="px-4 py-3 text-left">Submitted</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($results as $row)
                <tr>
                    <td class="px-4 py-3">
                        <p class="font-medium">{{ $row->pack->title }}</p>
                        <p class="text-xs text-slate-500">{{ $row->pack->category?->name }} · {{ $row->pack->subject?->name }}</p>
                    </td>
                    <td class="px-4 py-3">{{ $row->score }}/{{ $row->max_score }} <span class="text-slate-400">({{ $row->percentage }}%)</span></td>
                    <td class="px-4 py-3 font-semibold text-indigo-600">{{ $row->grade ?? '—' }}</td>
                    <td class="px-4 py-3">{{ $row->rank_position ? $row->rank_position.'/'.$row->total_participants : '—' }}</td>
                    <td class="px-4 py-3">
                        @if($row->passed)
                        <span class="text-emerald-600">Pass</span>
                        @else
                        <span class="text-rose-600">Fail</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-slate-500">{{ $row->submitted_at?->format('M j, Y H:i') ?? '—' }}</td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <a href="{{ route('learn.results.show', $row) }}" class="text-emerald-600 hover:underline">View</a>
                        <a href="{{ route('learn.results.pdf', $row) }}" class="ml-3 text-indigo-600 hover:underline">PDF</a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No completed exams yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $results->links() }}</div>
</div>
