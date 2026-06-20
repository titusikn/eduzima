<div>
    @php
        $attempt = $summary['attempt'];
        $analytics = $summary['analytics'];
    @endphp

    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('learn.results') }}" class="text-sm text-emerald-600 hover:underline">← All results</a>
            <h2 class="mt-2 text-2xl font-bold">{{ $attempt->pack->title }}</h2>
            <p class="text-sm text-slate-500">{{ $attempt->pack->category?->name }} · {{ $attempt->pack->subject?->name }} · {{ $attempt->submitted_at?->format('M j, Y H:i') }}</p>
            @if($attempt->practice_mode)
            <span class="mt-1 inline-block rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-medium text-indigo-800">{{ $attempt->practice_mode->label() }}</span>
            @endif
        </div>
        <a href="{{ route('learn.results.pdf', $attempt) }}" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">Download result slip (PDF)</a>
    </div>

    <div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs uppercase text-slate-500">Score</p>
            <p class="mt-1 text-3xl font-bold text-emerald-600">{{ $summary['score'] }}/{{ $summary['max_score'] }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs uppercase text-slate-500">Percentage</p>
            <p class="mt-1 text-3xl font-bold">{{ $summary['percentage'] }}%</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs uppercase text-slate-500">Grade</p>
            <p class="mt-1 text-3xl font-bold text-indigo-600">{{ $summary['grade'] }}</p>
            <p class="text-xs text-slate-500">{{ $summary['grade_label'] }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs uppercase text-slate-500">Position</p>
            <p class="mt-1 text-3xl font-bold">{{ $summary['position'] ?? '—' }}<span class="text-lg font-normal text-slate-400">/{{ $summary['total_participants'] ?? '—' }}</span></p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs uppercase text-slate-500">Result</p>
            <p class="mt-1 text-2xl font-bold {{ $summary['passed'] ? 'text-emerald-600' : 'text-rose-600' }}">{{ $summary['passed'] ? 'Pass' : 'Fail' }}</p>
            <p class="text-xs text-slate-500">{{ gmdate('i:s', $summary['time_spent_seconds']) }} used</p>
        </div>
    </div>

    <div class="mb-8 grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs uppercase text-slate-500">Class average</p>
            <p class="mt-1 text-2xl font-bold">{{ $summary['pack_stats']['average'] }}%</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs uppercase text-slate-500">Highest score</p>
            <p class="mt-1 text-2xl font-bold text-emerald-600">{{ $summary['pack_stats']['highest'] }}%</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs uppercase text-slate-500">Pass rate</p>
            <p class="mt-1 text-2xl font-bold">{{ $summary['pack_stats']['pass_rate'] }}%</p>
        </div>
    </div>

    <div class="mb-8 grid gap-6 lg:grid-cols-2" data-portal-chart>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="mb-3 font-semibold">Answer breakdown</h3>
            <canvas id="performanceChart" height="200"></canvas>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="mb-3 font-semibold">Performance by difficulty</h3>
            <canvas id="difficultyChart" height="200"></canvas>
        </div>
    </div>

    @if(count($subjectPerformance) > 0)
    <div class="mb-8 rounded-2xl border border-slate-200 bg-white p-5">
        <h3 class="mb-3 font-semibold">Subject performance (all attempts)</h3>
        <canvas id="subjectChart" height="120"></canvas>
    </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="mb-3 font-semibold text-emerald-700">Strong areas</h3>
            @forelse($analytics['strong_areas'] ?? [] as $area)
            <div class="mb-2 flex justify-between rounded-lg bg-emerald-50 px-3 py-2 text-sm">
                <span>{{ $area['label'] }}</span>
                <span class="font-semibold">{{ $area['percentage'] }}% ({{ $area['correct'] }}/{{ $area['total'] }})</span>
            </div>
            @empty
            <p class="text-sm text-slate-500">No strong areas identified yet (need ≥75% in a category).</p>
            @endforelse
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="mb-3 font-semibold text-amber-700">Weak areas</h3>
            @forelse($analytics['weak_areas'] ?? [] as $area)
            <div class="mb-2 flex justify-between rounded-lg bg-amber-50 px-3 py-2 text-sm">
                <span>{{ $area['label'] }}</span>
                <span class="font-semibold">{{ $area['percentage'] }}% ({{ $area['correct'] }}/{{ $area['total'] }})</span>
            </div>
            @empty
            <p class="text-sm text-slate-500">No weak areas — great job!</p>
            @endforelse
        </div>
    </div>
</div>

<script>
function renderResultCharts() {
    if (!window.Chart) return;
    const perf = @json($chartData['performance']);
    const diff = @json($chartData['difficulty']);
    const subs = @json($chartData['subjects']);

    const pEl = document.getElementById('performanceChart');
    if (pEl) {
        new Chart(pEl, {
            type: 'doughnut',
            data: {
                labels: perf.labels,
                datasets: [{ data: perf.values, backgroundColor: ['#10b981', '#ef4444', '#94a3b8'] }]
            }
        });
    }

    const dEl = document.getElementById('difficultyChart');
    if (dEl && diff.labels.length) {
        new Chart(dEl, {
            type: 'bar',
            data: {
                labels: diff.labels,
                datasets: [{ label: 'Accuracy %', data: diff.values, backgroundColor: '#6366f1' }]
            },
            options: { scales: { y: { beginAtZero: true, max: 100 } } }
        });
    }

    const sEl = document.getElementById('subjectChart');
    if (sEl && subs.labels.length) {
        new Chart(sEl, {
            type: 'bar',
            data: {
                labels: subs.labels,
                datasets: [{ label: 'Average %', data: subs.values, backgroundColor: '#059669' }]
            },
            options: { scales: { y: { beginAtZero: true, max: 100 } } }
        });
    }
}

document.addEventListener('portal-charts-ready', renderResultCharts);
document.addEventListener('DOMContentLoaded', renderResultCharts);
</script>
