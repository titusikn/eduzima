<div>
    <div class="mb-6">
        <h2 class="text-2xl font-bold">{{ $user ? 'Edit User' : 'Create User' }}</h2>
        <a href="{{ route('admin.users.index') }}" class="text-sm text-indigo-600 hover:underline">← Back to users</a>
    </div>

    <form wire:submit.prevent="save" class="max-w-2xl space-y-6 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label class="text-sm font-medium">Full name</label>
                <input wire:model="name" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                @error('name') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="text-sm font-medium">Email</label>
                <input wire:model="email" type="email" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                @error('email') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="text-sm font-medium">Phone</label>
                <input wire:model="phone" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
            </div>
            <div>
                <label class="text-sm font-medium">{{ $user ? 'New password (optional)' : 'Password' }}</label>
                <input wire:model="password" type="password" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                @error('password') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="text-sm font-medium">Status</label>
                <select wire:model="status" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                    <option value="suspended">Suspended</option>
                </select>
            </div>
            @if($schools->isNotEmpty())
                <div class="sm:col-span-2">
                    <label class="text-sm font-medium">School</label>
                    <select wire:model="school_id" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                        <option value="">— Select school —</option>
                        @foreach($schools as $school)
                            <option value="{{ $school->id }}">{{ $school->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="sm:col-span-2">
                <label class="text-sm font-medium">Roles</label>
                <div class="mt-2 flex flex-wrap gap-3">
                    @foreach($roleOptions as $role)
                        @if($role->value !== 'super-admin' || auth()->user()->isSuperAdmin())
                            <label class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm dark:border-slate-700">
                                <input type="checkbox" wire:model="roles" value="{{ $role->value }}" class="rounded text-indigo-600">
                                {{ $role->label() }}
                            </label>
                        @endif
                    @endforeach
                </div>
                @error('roles') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>
            @if(!$user)
                <div class="sm:col-span-2">
                    <label class="flex items-center gap-2 text-sm">
                        <input wire:model="send_verification" type="checkbox" class="rounded">
                        Send email verification link
                    </label>
                </div>
            @endif
        </div>
        <button type="submit" class="rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
            {{ $user ? 'Update user' : 'Create user' }}
        </button>
    </form>
</div>
