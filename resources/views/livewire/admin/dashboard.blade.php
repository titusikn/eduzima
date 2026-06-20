<div>
    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @if(isset($stats['schools']))
            <x-stat-card label="Schools" :value="$stats['schools']" color="indigo" />
            <x-stat-card label="Total Students" :value="$stats['students']" color="emerald" />
            <x-stat-card label="Users" :value="$stats['users']" color="violet" />
            <x-stat-card label="Pending Admissions" :value="$stats['pending_admissions']" color="amber" />
        @else
            <x-stat-card label="Students" :value="$stats['students'] ?? 0" color="indigo" />
            <x-stat-card label="Teachers" :value="$stats['teachers'] ?? 0" color="emerald" />
            <x-stat-card label="Parents" :value="$stats['parents'] ?? 0" color="violet" />
            <x-stat-card label="Pending Admissions" :value="$stats['pending_admissions'] ?? 0" color="amber" />
        @endif
    </div>

    @if($school ?? null)
    <div class="mb-6 flex flex-wrap gap-3">
        <span class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-medium {{ ($stats['admission_open'] ?? false) ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-200' : 'bg-slate-100 text-slate-600 dark:bg-slate-800' }}">
            Admission: {{ ($stats['admission_open'] ?? false) ? 'OPEN' : 'CLOSED' }}
        </span>
        <span class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-medium {{ ($stats['registration_open'] ?? false) ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-200' : 'bg-slate-100 text-slate-600 dark:bg-slate-800' }}">
            Registration: {{ ($stats['registration_open'] ?? false) ? 'OPEN' : 'CLOSED' }}
        </span>
    </div>

    @if(($billingAlerts['pending_invoices'] ?? collect())->isNotEmpty())
    <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 dark:border-amber-900 dark:bg-amber-950/40">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-amber-900 dark:text-amber-100">Unpaid subscription invoice(s)</p>
                <p class="text-sm text-amber-800 dark:text-amber-200">
                    You have {{ $billingAlerts['pending_invoices']->count() }} unpaid platform invoice(s).
                    @foreach($billingAlerts['pending_invoices']->take(2) as $inv)
                        <span class="font-mono text-xs">{{ $inv->invoice_number }}</span>@if(! $loop->last), @endif
                    @endforeach
                    @if($billingAlerts['pending_invoices']->count() > 2)
                        and {{ $billingAlerts['pending_invoices']->count() - 2 }} more.
                    @endif
                </p>
            </div>
            <a href="{{ route('admin.billing') }}" class="inline-flex items-center rounded-lg bg-amber-600 px-3 py-2 text-sm font-semibold text-white hover:bg-amber-700">Pay now</a>
        </div>
    </div>
    @endif

    @if($billingAlerts['expiring_soon'] ?? false)
    <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 dark:border-rose-900 dark:bg-rose-950/40">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-rose-900 dark:text-rose-100">Subscription expiring soon</p>
                <p class="text-sm text-rose-800 dark:text-rose-200">
                    Your plan expires in <strong>{{ $billingAlerts['days_until_expiry'] }}</strong> day(s)
                    @if($subscription?->ends_at)
                        ({{ $subscription->ends_at->format('M d, Y') }}).
                    @endif
                    Renew to keep full access to your school data.
                </p>
            </div>
            <a href="{{ route('admin.billing') }}" class="inline-flex items-center rounded-lg bg-rose-600 px-3 py-2 text-sm font-semibold text-white hover:bg-rose-700">Renew subscription</a>
        </div>
    </div>
    @endif

    @if($currentPlan && $nextPlan && $highestPlan && $currentPlan->id !== $highestPlan->id)
    <div class="mb-6 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3 dark:border-indigo-900 dark:bg-indigo-950/40">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-indigo-900 dark:text-indigo-100">Upgrade recommendation</p>
                <p class="text-sm text-indigo-800 dark:text-indigo-200">
                    You are on <strong>{{ $currentPlan->name }}</strong>.
                    Next plan: <strong>{{ $nextPlan->name }}</strong> ({{ $nextPlan->formattedMonthlyPrice() }}/mo).
                    @if($subscription?->ends_at)
                    Current plan valid till {{ $subscription->ends_at->format('M d, Y') }}.
                    @endif
                </p>
            </div>
            <a href="{{ route('admin.billing') }}" class="inline-flex items-center rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Upgrade now</a>
        </div>
    </div>
    @endif
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-semibold">Enrollment Overview</h3>
            <canvas id="enrollmentChart" class="mt-4 max-h-64"></canvas>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="mb-4 font-semibold">Quick Actions</h3>
            <div class="space-y-2">
                @can('manageSettings', $school ?? new \App\Models\School)
                <a href="{{ route('admin.portal-settings') }}" class="block rounded-lg border border-slate-200 px-4 py-3 text-sm hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">Portal Settings</a>
                <a href="{{ route('admin.admissions') }}" class="block rounded-lg border border-slate-200 px-4 py-3 text-sm hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">Review Admissions</a>
                @endcan
            </div>
        </div>
    </div>

    @script
    <script>
        const chartData = @json($chart);
        if (typeof Chart !== 'undefined') {
            new Chart(document.getElementById('enrollmentChart'), {
                type: 'line',
                data: {
                    labels: chartData.labels,
                    datasets: [{
                        label: 'Students',
                        data: chartData.students,
                        borderColor: '#4f46e5',
                        tension: 0.4,
                        fill: true,
                        backgroundColor: 'rgba(79,70,229,0.1)',
                    }]
                },
                options: { responsive: true, plugins: { legend: { display: false } } }
            });
        }
    </script>
    @endscript
</div>
