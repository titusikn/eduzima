<div>
    <a href="{{ \App\Support\ResultRoutes::route('index') }}" class="text-sm text-indigo-600 hover:underline">← Results</a>
    <h2 class="mt-2 text-xl font-bold">Analytics — {{ $batch->title }}</h2>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border bg-white p-4 dark:border-slate-800 dark:bg-slate-900"><p class="text-xs text-slate-500">Class average</p><p class="text-2xl font-bold">{{ $analytics['class_average'] }}%</p></div>
        <div class="rounded-xl border bg-white p-4 dark:border-slate-800 dark:bg-slate-900"><p class="text-xs text-slate-500">Highest</p><p class="text-2xl font-bold text-emerald-600">{{ $analytics['highest'] }}%</p></div>
        <div class="rounded-xl border bg-white p-4 dark:border-slate-800 dark:bg-slate-900"><p class="text-xs text-slate-500">Lowest</p><p class="text-2xl font-bold text-rose-600">{{ $analytics['lowest'] }}%</p></div>
        <div class="rounded-xl border bg-white p-4 dark:border-slate-800 dark:bg-slate-900"><p class="text-xs text-slate-500">Pass rate (≥40%)</p><p class="text-2xl font-bold">{{ $analytics['total_students'] ? round($analytics['pass_count'] / $analytics['total_students'] * 100) : 0 }}%</p></div>
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-2">
        <div class="rounded-2xl border bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="mb-3 font-semibold">Grade distribution</h3>
            <canvas id="gradeChart" height="200"></canvas>
        </div>
        <div class="rounded-2xl border bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="mb-3 font-semibold">Subject performance</h3>
            <canvas id="subjectChart" height="200"></canvas>
        </div>
    </div>
</div>

<script>
(function () {
    if (!window.Chart) return;
    const gradeLabels = @json($analytics['grade_labels']);
    const gradeValues = @json($analytics['grade_values']);
    const subjectLabels = @json($analytics['subject_labels']);
    const subjectValues = @json($analytics['subject_values']);
    const g = document.getElementById('gradeChart');
    const s = document.getElementById('subjectChart');
    if (g && gradeLabels.length) {
        new Chart(g, { type: 'doughnut', data: { labels: gradeLabels, datasets: [{ data: gradeValues, backgroundColor: ['#4f46e5','#10b981','#f59e0b','#ef4444','#94a3b8'] }] } });
    }
    if (s && subjectLabels.length) {
        new Chart(s, { type: 'bar', data: { labels: subjectLabels, datasets: [{ label: 'Avg total', data: subjectValues, backgroundColor: '#6366f1' }] }, options: { scales: { y: { beginAtZero: true } } } });
    }
})();
</script>
