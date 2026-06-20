<div>
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold">Parents &amp; Guardians</h2>
            <p class="text-sm text-slate-500">Manage parent portal accounts, login access, and linked students</p>
        </div>
        @can('create', App\Models\ParentModel::class)
        <a href="{{ route('admin.parents.create') }}" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">+ Add Parent</a>
        @endcan
    </div>

    <div class="mb-4">
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search by name, email, phone, or child…"
               class="w-full max-w-md rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                <thead class="bg-slate-50 dark:bg-slate-800">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Parent / Guardian</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Relation</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Children</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Login status</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-slate-500">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                    @forelse($parents as $parent)
                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50" wire:key="parent-{{ $parent->uuid }}">
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $parent->user?->name ?? '—' }}</p>
                            <p class="text-xs text-slate-500">{{ $parent->user?->email }}</p>
                            @if($parent->user?->phone)
                            <p class="text-xs text-slate-400">{{ $parent->user->phone }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm capitalize">{{ $parent->relation ?? '—' }}</td>
                        <td class="px-4 py-3 text-sm">
                            @if($parent->students->isEmpty())
                                <span class="text-slate-400">None linked</span>
                            @else
                                <span class="font-medium">{{ $parent->students->count() }}</span>
                                <span class="text-slate-500">— {{ $parent->students->take(2)->map(fn ($s) => $s->fullName())->join(', ') }}@if($parent->students->count() > 2)…@endif</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if($parent->user)
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium
                                {{ $parent->user->status->value === 'active' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' }}">
                                {{ $parent->user->status->label() }}
                            </span>
                            @if(! $parent->user->email_verified_at)
                            <span class="ml-1 text-xs text-amber-600">Unverified</span>
                            @endif
                            @else
                            <span class="text-slate-400">No account</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right text-sm">
                            @can('view', $parent)
                            <a href="{{ route('admin.parents.show', $parent) }}" class="font-medium text-indigo-600 hover:underline">View</a>
                            @endcan
                            @can('update', $parent)
                            <a href="{{ route('admin.parents.edit', $parent) }}" class="ml-3 font-medium text-indigo-600 hover:underline">Edit</a>
                            @endcan
                            @can('delete', $parent)
                            <button wire:click="delete('{{ $parent->uuid }}')" wire:confirm="Remove this parent account? Linked students will be unlinked. This cannot be undone." class="ml-3 text-rose-600 hover:underline">Delete</button>
                            @endcan
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-slate-500">No parents registered yet. Add a parent to grant portal access.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($parents, 'links'))
        <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-700">{{ $parents->links() }}</div>
        @endif
    </div>
</div>
