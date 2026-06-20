<div>
    <div class="mb-8">
        <h2 class="text-2xl font-bold">Admin activity log</h2>
        <p class="mt-1 text-sm text-slate-500">Audit trail of staff actions on exams, questions, payments, community, and groups</p>
    </div>

    <div class="mb-6">
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search description, event, properties…"
               class="w-full max-w-md rounded-lg border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900">
    </div>

    <x-portal.datatable>
            <thead class="bg-slate-50 dark:bg-slate-800">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold text-slate-500">When</th>
                    <th class="px-4 py-3 text-left font-semibold text-slate-500">Staff</th>
                    <th class="px-4 py-3 text-left font-semibold text-slate-500">Action</th>
                    <th class="px-4 py-3 text-left font-semibold text-slate-500">Event</th>
                    <th class="px-4 py-3 text-left font-semibold text-slate-500">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($logs as $log)
                <tr>
                    <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ $log->created_at?->format('M j, Y H:i') }}</td>
                    <td class="px-4 py-3">
                        <p class="font-medium">{{ $log->causer?->name ?? '—' }}</p>
                        <p class="text-xs text-slate-500">{{ $log->causer?->email }}</p>
                    </td>
                    <td class="px-4 py-3">
                        <p>{{ $log->description }}</p>
                        @if($log->properties?->isNotEmpty())
                        <p class="mt-1 text-xs text-slate-400">{{ \Illuminate\Support\Str::limit(json_encode($log->properties), 120) }}</p>
                        @endif
                    </td>
                    <td class="px-4 py-3"><span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs dark:bg-slate-800">{{ $log->event ?? '—' }}</span></td>
                    <td class="px-4 py-3 text-xs text-slate-500">{{ $log->ip_address ?? '—' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-4 py-8 text-center text-slate-500">No activity recorded yet.</td>
                </tr>
                @endforelse
            </tbody>
    </x-portal.datatable>

    <div class="mt-6 lg:hidden">{{ $logs->links() }}</div>
</div>
