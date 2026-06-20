<div>
    <div class="mb-6">
        <h2 class="text-2xl font-bold">Platform Dashboard</h2>
        <p class="text-sm text-slate-500">Multi-tenant SaaS overview across all schools</p>
    </div>

    <div class="mb-4 flex items-center justify-between">
        <h3 class="font-semibold">People on the platform</h3>
        <div class="flex gap-4 text-sm font-medium">
            <a href="{{ route('platform.broadcasts') }}" class="text-indigo-600 hover:underline">Email broadcasts →</a>
            <a href="{{ route('platform.activity-log') }}" class="text-indigo-600 hover:underline">Activity log →</a>
        </div>
    </div>

    <div class="mb-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-6">
        @foreach([
            ['label' => 'Students', 'value' => $userCounts['students'], 'color' => 'indigo'],
            ['label' => 'Teachers', 'value' => $userCounts['teachers'], 'color' => 'emerald'],
            ['label' => 'Accountants', 'value' => $userCounts['accountants'], 'color' => 'violet'],
            ['label' => 'School admins', 'value' => $userCounts['school_admins'], 'color' => 'amber'],
            ['label' => 'Super admins', 'value' => $userCounts['super_admins'], 'color' => 'rose'],
            ['label' => 'Total (all roles)', 'value' => $totalPeople, 'color' => 'slate'],
        ] as $stat)
            <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-medium uppercase text-slate-500">{{ $stat['label'] }}</p>
                <p class="mt-1 text-2xl font-bold text-{{ $stat['color'] }}-600">{{ number_format($stat['value']) }}</p>
            </div>
        @endforeach
    </div>

    <div class="mb-4">
        <h3 class="font-semibold">Schools overview</h3>
    </div>

    <div class="mb-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        @foreach([
            ['label' => 'Total schools', 'value' => $totalSchools, 'color' => 'indigo'],
            ['label' => 'Active', 'value' => $activeSchools, 'color' => 'emerald'],
            ['label' => 'On trial', 'value' => $trialSchools, 'color' => 'amber'],
            ['label' => 'Suspended', 'value' => $suspendedSchools, 'color' => 'rose'],
            ['label' => 'Subscriptions', 'value' => $activeSubscriptions, 'color' => 'violet'],
        ] as $stat)
            <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-medium uppercase text-slate-500">{{ $stat['label'] }}</p>
                <p class="mt-1 text-2xl font-bold text-{{ $stat['color'] }}-600">{{ $stat['value'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="mb-4 flex items-center justify-between">
        <h3 class="font-semibold">Recent schools</h3>
        <a href="{{ route('platform.schools') }}" class="text-sm font-medium text-indigo-600 hover:underline">View all</a>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
            <thead class="bg-slate-50 dark:bg-slate-800">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">School</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Plan</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Status</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-slate-500">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                @forelse($recentSchools as $school)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $school->name }}</td>
                        <td class="px-4 py-3 text-sm text-slate-500">{{ $school->subscriptionPlan?->name ?? '—' }}</td>
                        <td class="px-4 py-3"><span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs dark:bg-slate-800">{{ $school->status->label() }}</span></td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('platform.schools.manage', $school) }}" class="text-sm text-indigo-600 hover:underline">Manage</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">No schools yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($pendingInvoices > 0)
        <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200">
            {{ $pendingInvoices }} pending platform invoice(s). <a href="{{ route('platform.billing') }}" class="font-semibold underline">Review billing</a>
        </div>
    @endif
</div>
