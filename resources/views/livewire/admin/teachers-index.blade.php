<div>
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold">Teachers</h2>
            <p class="text-sm text-slate-500">Manage staff accounts and professional records</p>
        </div>
        @can('create', App\Models\Teacher::class)
        <a href="{{ route('admin.teachers.create') }}" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">+ Add Teacher</a>
        @endcan
    </div>

    <div class="mb-4">
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search by name, email, employee ID…"
               class="w-full max-w-md rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                <thead class="bg-slate-50 dark:bg-slate-800">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Teacher</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Employee ID</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Qualification</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Status</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-slate-500">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                    @forelse($teachers as $teacher)
                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50" wire:key="teacher-{{ $teacher->uuid }}">
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $teacher->user?->name ?? '—' }}</p>
                            <p class="text-xs text-slate-500">{{ $teacher->user?->email }}</p>
                        </td>
                        <td class="px-4 py-3 text-sm font-mono">{{ $teacher->employee_id ?? '—' }}</td>
                        <td class="px-4 py-3 text-sm">{{ $teacher->qualification ?? '—' }}</td>
                        <td class="px-4 py-3 text-sm">{{ $teacher->user?->status?->label() ?? '—' }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap text-sm">
                            @can('update', $teacher)
                            <a href="{{ route('admin.teachers.edit', $teacher) }}" class="font-medium text-indigo-600 hover:underline">Edit</a>
                            @endcan
                            @can('delete', $teacher)
                            <button wire:click="delete('{{ $teacher->uuid }}')" wire:confirm="Remove this teacher and their login account?" class="ml-3 text-rose-600 hover:underline">Delete</button>
                            @endcan
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-slate-500">No teachers yet. Add one to get started.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($teachers, 'links'))
        <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-700">{{ $teachers->links() }}</div>
        @endif
    </div>

    <p class="mt-3 text-xs text-slate-500">Assign subjects and class arms in <a href="{{ route('admin.academic') }}" class="text-indigo-600 hover:underline">Academic Management → Assignments</a>.</p>
</div>
