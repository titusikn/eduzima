<div>
    @if(session('error'))
    <div class="mb-4 rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
    @endif

    <div class="mb-8">
        <h2 class="text-2xl font-bold">Scholarship past questions</h2>
        <p class="mt-1 text-sm text-slate-500">Practice freely with instant feedback, or timed simulation with scoring and ranking</p>
    </div>

    <div class="mb-6 flex flex-wrap gap-3">
        <select wire:model.live="year" class="rounded-lg border-slate-300">
            @foreach($years as $y)
            <option value="{{ $y }}">{{ $y }}</option>
            @endforeach
        </select>
        <select wire:model.live="subjectId" class="rounded-lg border-slate-300">
            <option value="">All subjects</option>
            @foreach($subjects as $s)
            <option value="{{ $s->id }}">{{ $s->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse($packs as $pack)
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-medium uppercase text-amber-600">Scholarship {{ $pack->year }}</p>
            <h3 class="mt-1 text-lg font-semibold">{{ $pack->subject?->name }}</h3>
            <p class="mt-2 text-sm text-slate-500">{{ $pack->question_count }} questions</p>
            <div class="mt-4 flex flex-wrap gap-2">
                <button wire:click="startFree('{{ $pack->uuid }}')" class="rounded-lg bg-emerald-600 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-500">Free practice</button>
                <button wire:click="startTimed('{{ $pack->uuid }}')" class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-800 hover:bg-amber-100">Timed ({{ $scholarshipDuration }} min)</button>
            </div>
            <p class="mt-3 text-xs text-slate-400">Free: instant answers &amp; explanations · Timed: scored simulation + ranking</p>
        </div>
        @empty
        <p class="col-span-full py-12 text-center text-slate-500">No scholarship past papers for this year yet.</p>
        @endforelse
    </div>

    @if($leaderboard !== [])
    <div class="mt-10 rounded-2xl border border-slate-200 bg-white p-5">
        <h3 class="mb-4 font-semibold">Timed practice leaderboard</h3>
        <table class="min-w-full text-sm">
            <thead><tr class="text-left text-slate-500"><th class="pb-2">Rank</th><th class="pb-2">Student</th><th class="pb-2">Score</th><th class="pb-2">%</th><th class="pb-2">Date</th></tr></thead>
            <tbody class="divide-y">
                @foreach($leaderboard as $row)
                <tr>
                    <td class="py-2 font-bold text-amber-600">#{{ $row['rank'] }}</td>
                    <td class="py-2">{{ $row['name'] }}</td>
                    <td class="py-2">{{ $row['score'] }}/{{ $row['max_score'] }}</td>
                    <td class="py-2">{{ $row['percentage'] }}%</td>
                    <td class="py-2 text-slate-500">{{ $row['submitted_at'] }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>
