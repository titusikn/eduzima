<div>
    <div class="mb-8">
        <p class="text-sm font-medium uppercase tracking-wide text-emerald-600">{{ $user->role->label() }}</p>
        <h2 class="mt-1 text-2xl font-bold">Administration</h2>
        <p class="mt-1 text-sm text-slate-500">Analytics, exams, content, payments, and community for the CBT Learning Portal</p>
    </div>

    <div class="mb-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7">
        @foreach([
            ['label' => 'Total students', 'value' => number_format($summary['total_students']), 'color' => 'text-emerald-600'],
            ['label' => 'Paid students', 'value' => number_format($summary['paid_students']), 'color' => 'text-indigo-600'],
            ['label' => 'Revenue', 'value' => config('cbt_portal.currency_symbol').number_format($summary['revenue'], 0), 'color' => 'text-rose-600'],
            ['label' => 'Exams created', 'value' => number_format($summary['exams_created']), 'color' => 'text-violet-600'],
            ['label' => 'Questions created', 'value' => number_format($summary['questions_created']), 'color' => 'text-amber-600'],
            ['label' => 'Groups created', 'value' => number_format($summary['groups_created']), 'color' => 'text-orange-600'],
            ['label' => 'Community posts', 'value' => number_format($summary['community_posts']), 'color' => 'text-cyan-600'],
        ] as $stat)
        <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase text-slate-500">{{ $stat['label'] }}</p>
            <p class="mt-2 text-2xl font-bold {{ $stat['color'] }}">{{ $stat['value'] }}</p>
        </div>
        @endforeach
    </div>

    <div class="mb-10 grid gap-6 lg:grid-cols-2" data-portal-chart>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-semibold">Daily revenue</h3>
            <p class="mt-0.5 text-xs text-slate-500">Last 30 days — paid transactions</p>
            <canvas id="dailyRevenueChart" class="mt-4 max-h-56"></canvas>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-semibold">Monthly revenue</h3>
            <p class="mt-0.5 text-xs text-slate-500">Last 12 months — paid transactions</p>
            <canvas id="monthlyRevenueChart" class="mt-4 max-h-56"></canvas>
        </div>
        <div class="lg:col-span-2 rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-semibold">Exam participation</h3>
            <p class="mt-0.5 text-xs text-slate-500">Exam attempts started per day — last 30 days</p>
            <canvas id="examParticipationChart" class="mt-4 max-h-64"></canvas>
        </div>
    </div>

    <h3 class="mb-4 font-semibold">Your admin tools</h3>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach($adminModules as $module)
        <a href="{{ route($module['route']) }}" class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-emerald-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
            <h4 class="font-semibold">{{ $module['label'] }}</h4>
            <p class="mt-2 text-sm text-slate-500">{{ $module['description'] }}</p>
            <span class="mt-3 inline-block text-sm font-medium text-emerald-600">Open →</span>
        </a>
        @endforeach
    </div>

    @if($user->isSuperAdmin())
    <div class="mt-10">
        <h3 class="mb-4 font-semibold">Role permissions reference</h3>
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-slate-500">Role</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-500">Capabilities</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($roleMatrix as $row)
                    <tr>
                        <td class="px-4 py-3 align-top">
                            <p class="font-medium">{{ $row['role'] }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $row['description'] }}</p>
                        </td>
                        <td class="px-4 py-3">
                            @if($row['role'] === 'Super Admin')
                            <span class="text-emerald-600">All permissions (full access)</span>
                            @else
                            <ul class="flex flex-wrap gap-1">
                                @foreach($row['permissions'] as $perm)
                                <li class="rounded-full bg-slate-100 px-2 py-0.5 text-xs dark:bg-slate-800">{{ $perm }}</li>
                                @endforeach
                            </ul>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <script>
        function renderPortalAdminCharts() {
            if (typeof Chart === 'undefined') return;

            const charts = @json($charts);
            const currency = @json(config('cbt_portal.currency_symbol'));

            const baseOptions = {
                responsive: true,
                maintainAspectRatio: true,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                    x: { ticks: { maxRotation: 45, minRotation: 0, autoSkip: true, maxTicksLimit: 12 } },
                },
            };

            const dailyEl = document.getElementById('dailyRevenueChart');
            if (dailyEl) {
                new Chart(dailyEl, {
                    type: 'line',
                    data: {
                        labels: charts.daily_revenue.labels,
                        datasets: [{
                            label: 'Revenue (' + currency + ')',
                            data: charts.daily_revenue.values,
                            borderColor: '#e11d48',
                            backgroundColor: 'rgba(225, 29, 72, 0.12)',
                            tension: 0.35,
                            fill: true,
                        }],
                    },
                    options: baseOptions,
                });
            }

            const monthlyEl = document.getElementById('monthlyRevenueChart');
            if (monthlyEl) {
                new Chart(monthlyEl, {
                    type: 'bar',
                    data: {
                        labels: charts.monthly_revenue.labels,
                        datasets: [{
                            label: 'Revenue (' + currency + ')',
                            data: charts.monthly_revenue.values,
                            backgroundColor: 'rgba(79, 70, 229, 0.75)',
                            borderRadius: 6,
                        }],
                    },
                    options: baseOptions,
                });
            }

            const participationEl = document.getElementById('examParticipationChart');
            if (participationEl) {
                new Chart(participationEl, {
                    type: 'bar',
                    data: {
                        labels: charts.exam_participation.labels,
                        datasets: [{
                            label: 'Attempts',
                            data: charts.exam_participation.values,
                            backgroundColor: 'rgba(16, 185, 129, 0.75)',
                            borderRadius: 6,
                        }],
                    },
                    options: baseOptions,
                });
            }
        }

        document.addEventListener('portal-charts-ready', renderPortalAdminCharts);
        document.addEventListener('DOMContentLoaded', renderPortalAdminCharts);
    </script>
</div>
