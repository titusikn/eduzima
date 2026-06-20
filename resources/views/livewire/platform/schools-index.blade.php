<div>
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold">Schools (Tenants)</h2>
            <p class="text-sm text-slate-500">Manage tenant isolation, plans, and access</p>
        </div>
        <a href="{{ route('register-school') }}" class="inline-flex rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">+ Onboard school</a>
    </div>

    <div class="mb-4 flex flex-wrap gap-3">
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search schools…" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800 sm:w-64">
        <select wire:model.live="statusFilter" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
            <option value="">All statuses</option>
            @foreach($statuses as $s)
                <option value="{{ $s->value }}">{{ $s->label() }}</option>
            @endforeach
        </select>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
            <thead class="bg-slate-50 dark:bg-slate-800">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">School</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Slug</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Plan</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">DB</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Status</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-slate-500">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                @forelse($schools as $school)
                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50">
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $school->name }}</p>
                            <p class="text-xs text-slate-500">{{ $school->email }}</p>
                        </td>
                        <td class="px-4 py-3 text-sm text-slate-500">{{ $school->slug }}</td>
                        <td class="px-4 py-3 text-sm">{{ $school->subscriptionPlan?->name ?? $school->activeSubscription?->subscriptionPlan?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-xs">{{ $school->database_strategy?->label() ?? 'Shared' }}</td>
                        <td class="px-4 py-3"><span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs dark:bg-slate-800">{{ $school->status->label() }}</span></td>
                        <td class="px-4 py-3 text-right text-sm">
                            <button wire:click="switchTo('{{ $school->uuid }}')" class="text-indigo-600 hover:underline">Open</button>
                            <a href="{{ route('platform.schools.manage', $school) }}" class="ml-2 text-slate-600 hover:underline">Manage</a>
                            @if($school->status->value !== 'suspended')
                                <button wire:click="suspend('{{ $school->uuid }}')" wire:confirm="Suspend this school?" class="ml-2 text-rose-600 hover:underline">Suspend</button>
                            @else
                                <button wire:click="reactivate('{{ $school->uuid }}')" class="ml-2 text-emerald-600 hover:underline">Reactivate</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No schools found.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t px-4 py-3">{{ $schools->links() }}</div>
    </div>
</div>
