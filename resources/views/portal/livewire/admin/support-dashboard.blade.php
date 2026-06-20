<div>
    <div class="mb-8">
        <p class="text-sm font-medium uppercase tracking-wide text-emerald-600">{{ $user->role->label() }}</p>
        <h2 class="text-2xl font-bold">Hello, {{ $user->name }}</h2>
        <p class="mt-1 text-sm text-slate-500">Payment monitoring and student support tools</p>
    </div>

    @if($showRevenueSummary)
    <div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase text-slate-500">Total revenue</p>
            <p class="mt-2 text-2xl font-bold text-emerald-600">{{ $currencySymbol }}{{ number_format($summary['total_revenue'], 2) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase text-slate-500">Paid today</p>
            <p class="mt-2 text-2xl font-bold">{{ $currencySymbol }}{{ number_format($summary['paid_today'], 2) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase text-slate-500">Pending</p>
            <p class="mt-2 text-2xl font-bold text-amber-600">{{ number_format($summary['pending_count']) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase text-slate-500">Paid this month</p>
            <p class="mt-2 text-2xl font-bold text-indigo-600">{{ $currencySymbol }}{{ number_format($summary['paid_this_month'], 2) }}</p>
        </div>
    </div>
    @else
    <div class="mb-8 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600 dark:border-slate-800 dark:bg-slate-900/40">
        Use the links below to review individual transactions or open the full payment log. Aggregate revenue totals are restricted to Super Admin.
    </div>
    @endif

    <div class="mb-8 grid gap-4 md:grid-cols-2">
        <a href="{{ route('learn.admin.payments') }}" wire:navigate class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-emerald-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase text-emerald-600">Payments</p>
            <p class="mt-2 font-semibold">Transaction log</p>
            <p class="mt-1 text-sm text-slate-500">Review all student payments, references, and statuses.</p>
        </a>
        <a href="{{ route('learn.admin.community') }}" wire:navigate class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-emerald-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase text-violet-600">Moderation</p>
            <p class="mt-2 font-semibold">Community queue</p>
            <p class="mt-1 text-sm text-slate-500">Review posts, comments, and reported content.</p>
        </a>
        <a href="{{ route('learn.dashboard', ['preview' => 1]) }}" wire:navigate class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-emerald-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase text-sky-600">Preview</p>
            <p class="mt-2 font-semibold">Student view</p>
            <p class="mt-1 text-sm text-slate-500">See the learner dashboard and modules as students do.</p>
        </a>
        <a href="{{ route('learn.profile') }}" wire:navigate class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-emerald-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase text-slate-500">Account</p>
            <p class="mt-2 font-semibold">My profile</p>
            <p class="mt-1 text-sm text-slate-500">Update your name, email, and password.</p>
        </a>
    </div>

    <div class="mb-8 rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
        <div class="mb-4 flex items-center justify-between gap-3">
            <h3 class="font-semibold">Recent transactions</h3>
            <a href="{{ route('learn.admin.payments') }}" wire:navigate class="text-sm font-medium text-emerald-600 hover:underline">View all →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800/50">
                    <tr>
                        <th class="px-3 py-2 text-left font-medium">Reference</th>
                        <th class="px-3 py-2 text-left font-medium">Student</th>
                        <th class="px-3 py-2 text-left font-medium">Plan</th>
                        <th class="px-3 py-2 text-left font-medium">Amount</th>
                        <th class="px-3 py-2 text-left font-medium">Status</th>
                        <th class="px-3 py-2 text-left font-medium">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($recent as $tx)
                    <tr wire:key="support-tx-{{ $tx->uuid }}">
                        <td class="px-3 py-2 font-mono text-xs">{{ $tx->reference }}</td>
                        <td class="px-3 py-2">
                            <p class="font-medium">{{ $tx->user?->name ?? '—' }}</p>
                            <p class="text-xs text-slate-500">{{ $tx->user?->email }}</p>
                        </td>
                        <td class="px-3 py-2">{{ $tx->descriptionLabel() }}</td>
                        <td class="px-3 py-2 font-medium">{{ $currencySymbol }}{{ number_format($tx->amount, 2) }}</td>
                        <td class="px-3 py-2">
                            <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $tx->status->isPaid() ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                {{ $tx->status->label() }}
                            </span>
                        </td>
                        <td class="px-3 py-2 text-slate-500">{{ ($tx->paid_at ?? $tx->created_at)?->format('M j, Y H:i') }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-3 py-8 text-center text-slate-500">No transactions yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
