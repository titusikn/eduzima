<div>
    <x-portal.page-header title="Portal users" description="Manage learner accounts and staff administrators." />

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-3">
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search name, email, phone…"
                   class="w-full max-w-xs rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
            <select wire:model.live="roleFilter" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                <option value="">All roles</option>
                @foreach($allRoles as $r)
                <option value="{{ $r->value }}">{{ $r->label() }}</option>
                @endforeach
            </select>
            <select wire:model.live="statusFilter" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                <option value="">All statuses</option>
                @foreach($statuses as $s)
                <option value="{{ $s->value }}">{{ $s->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex flex-wrap gap-2">
            <button wire:click="export" type="button" wire:loading.attr="disabled" wire:target="export"
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
                <span wire:loading.remove wire:target="export">Export CSV</span>
                <span wire:loading wire:target="export">Preparing…</span>
            </button>
            <button wire:click="create" type="button"
                    class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">
                Add user
            </button>
        </div>
    </div>

    @if($showForm)
    <form wire:submit="save" class="mb-8 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        <h3 class="mb-4 font-semibold">{{ $editingUuid ? 'Edit user' : 'New user' }}</h3>
        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="text-sm font-medium">Full name</label>
                <input wire:model="name" type="text" class="mt-1 w-full rounded-lg border-slate-300" required>
                @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-sm font-medium">Email</label>
                <input wire:model="email" type="email" class="mt-1 w-full rounded-lg border-slate-300" required>
                @error('email')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-sm font-medium">Phone</label>
                <input wire:model="phone" type="text" class="mt-1 w-full rounded-lg border-slate-300">
            </div>
            <div>
                <label class="text-sm font-medium">Role</label>
                <select wire:model="role" class="mt-1 w-full rounded-lg border-slate-300">
                    @foreach($roles as $r)
                    <option value="{{ $r->value }}">{{ $r->label() }}</option>
                    @endforeach
                </select>
                @error('role')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-sm font-medium">Status</label>
                <select wire:model="status" class="mt-1 w-full rounded-lg border-slate-300">
                    @foreach($statuses as $s)
                    <option value="{{ $s->value }}">{{ $s->label() }}</option>
                    @endforeach
                </select>
            </div>
            @if($status === 'suspended')
            <div class="md:col-span-2">
                <label class="text-sm font-medium">Suspension reason</label>
                <textarea wire:model="suspension_reason" rows="2" class="mt-1 w-full rounded-lg border-slate-300"></textarea>
            </div>
            @endif
            @if($role === 'student')
            <div>
                <label class="text-sm font-medium">Target exam</label>
                <select wire:model="target_exam" class="mt-1 w-full rounded-lg border-slate-300">
                    <option value="jamb">JAMB</option>
                    <option value="post_utme">Post-UTME</option>
                    <option value="both">Both</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div>
                <label class="text-sm font-medium">Institution interest</label>
                <input wire:model="institution_interest" type="text" class="mt-1 w-full rounded-lg border-slate-300" placeholder="e.g. UNILAG">
            </div>
            @endif
            <div>
                <label class="text-sm font-medium">{{ $editingUuid ? 'New password (optional)' : 'Password' }}</label>
                <input wire:model="password" type="password" class="mt-1 w-full rounded-lg border-slate-300" @if(!$editingUuid) required @endif>
                @error('password')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-sm font-medium">Confirm password</label>
                <input wire:model="password_confirmation" type="password" class="mt-1 w-full rounded-lg border-slate-300">
            </div>
        </div>
        <div class="mt-4 flex gap-2">
            <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Save user</button>
            <button type="button" wire:click="$set('showForm', false)" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Cancel</button>
        </div>
    </form>
    @endif

    <x-portal.datatable>
        <thead>
            <tr>
                <th class="px-4 py-3 text-left">User</th>
                <th class="px-4 py-3 text-left">Role</th>
                <th class="px-4 py-3 text-left">Status</th>
                <th class="px-4 py-3 text-left">Last login</th>
                <th class="px-4 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
            @forelse($users as $user)
            <tr>
                <td class="px-4 py-3">
                    <p class="font-medium">{{ $user->name }}</p>
                    <p class="text-xs text-slate-500">{{ $user->email }}</p>
                    @if($user->phone)<p class="text-xs text-slate-400">{{ $user->phone }}</p>@endif
                </td>
                <td class="px-4 py-3">
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs dark:bg-slate-800">{{ $user->role->label() }}</span>
                </td>
                <td class="px-4 py-3">
                    <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $user->status === \App\Portal\Enums\PortalUserStatus::Active ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                        {{ $user->status->label() }}
                    </span>
                </td>
                <td class="px-4 py-3 text-sm text-slate-500">
                    {{ $user->last_login_at?->format('M j, Y H:i') ?? '—' }}
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                    <button wire:click="edit('{{ $user->uuid }}')" type="button" class="text-emerald-600 hover:underline">Edit</button>
                    @if($user->id !== auth('portal')->id())
                    <button wire:click="delete('{{ $user->uuid }}')" wire:confirm="Remove this user account?" type="button"
                            class="ml-3 text-rose-600 hover:underline">Delete</button>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No users found.</td></tr>
            @endforelse
        </tbody>
    </x-portal.datatable>

    <div class="mt-4 lg:hidden">{{ $users->links() }}</div>
</div>
