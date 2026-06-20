<div>
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold">Users & Roles</h2>
            <p class="text-sm text-slate-500">Manage team members and role assignments</p>
        </div>
        @can('create', App\Models\User::class)
            <a href="{{ route('admin.users.create') }}" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">+ Add User</a>
        @endcan
    </div>

    <div class="mb-4 flex flex-wrap gap-3">
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search users…"
               class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800 sm:w-64">
        <select wire:model.live="roleFilter" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
            <option value="">All roles</option>
            @foreach($roles as $role)
                <option value="{{ $role->value }}">{{ $role->label() }}</option>
            @endforeach
        </select>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
            <thead class="bg-slate-50 dark:bg-slate-800">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">User</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Role</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Last login</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-slate-500">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                @forelse($users as $user)
                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                @if($user->avatarUrl())
                                    <img src="{{ $user->avatarUrl() }}" class="h-9 w-9 rounded-full object-cover">
                                @else
                                    <div class="flex h-9 w-9 items-center justify-center rounded-full bg-indigo-600 text-xs font-bold text-white">{{ $user->initials() }}</div>
                                @endif
                                <div>
                                    <p class="font-medium">{{ $user->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $user->email }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            @foreach($user->roles as $role)
                                <span class="rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-medium text-indigo-800 dark:bg-indigo-900 dark:text-indigo-200">{{ $role->name }}</span>
                            @endforeach
                        </td>
                        <td class="px-4 py-3 text-sm">{{ $user->status->label() }}</td>
                        <td class="px-4 py-3 text-sm text-slate-500">{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                        <td class="px-4 py-3 text-right text-sm">
                            @can('update', $user)
                                <a href="{{ route('admin.users.edit', $user) }}" class="text-indigo-600 hover:underline">Edit</a>
                            @endcan
                            @can('delete', $user)
                                <button wire:click="deleteUser('{{ $user->uuid }}')" wire:confirm="Delete this user?" class="ml-2 text-rose-600 hover:underline">Delete</button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No users found.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-700">{{ $users->links() }}</div>
    </div>
</div>
