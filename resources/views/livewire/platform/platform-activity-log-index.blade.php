<div>
    <div class="mb-6">
        <h2 class="text-2xl font-bold">Super admin activity log</h2>
        <p class="text-sm text-slate-500">Audit trail of actions performed by platform super administrators ({{ \App\Services\PlatformActivityLogService::PER_PAGE }} per page)</p>
    </div>

    <div class="mb-4">
        <label class="sr-only" for="activity-search">Search</label>
        <input
            id="activity-search"
            wire:model.live.debounce.300ms="search"
            type="search"
            placeholder="Search by name, email, or action…"
            class="w-full max-w-md rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800"
        />
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-700">
            <thead class="bg-slate-50 dark:bg-slate-800">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">When</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Name</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Email</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                @forelse($entries as $entry)
                    @php($causer = $entry->causer)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-500">{{ $entry->created_at?->format('M d, Y H:i') }}</td>
                        <td class="px-4 py-3 font-medium">{{ $causer?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $causer?->email ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $activityLog->actionLabel($entry) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-10 text-center text-slate-500">
                            @if($search !== '')
                                No activities match your search.
                            @else
                                No super admin activity recorded yet.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        @if($entries->hasPages())
            <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-700">
                {{ $entries->links() }}
            </div>
        @endif
    </div>
</div>
