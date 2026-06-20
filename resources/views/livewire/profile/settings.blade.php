<div>
    <div class="mb-8">
        <h2 class="text-2xl font-bold">Account Settings</h2>
        <p class="text-sm text-slate-500">Manage your profile, password, and avatar</p>
    </div>

    <div class="flex flex-col gap-8 lg:flex-row">
        <div class="flex gap-2 overflow-x-auto border-b border-slate-200 pb-2 dark:border-slate-800 lg:flex-col lg:border-b-0 lg:pb-0">
            @foreach(['profile' => 'Profile', 'password' => 'Password', 'avatar' => 'Avatar'] as $tab => $label)
                <button wire:click="$set('activeTab', '{{ $tab }}')"
                        class="whitespace-nowrap rounded-lg px-4 py-2 text-sm font-medium transition {{ $activeTab === $tab ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <div class="flex-1">
            @if($activeTab === 'profile')
                <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <div class="mb-6 flex items-center gap-4 rounded-xl bg-slate-50 p-4 dark:bg-slate-800">
                        @if($user->avatarUrl())
                            <img src="{{ $user->avatarUrl() }}" alt="" class="h-16 w-16 rounded-full object-cover">
                        @else
                            <div class="flex h-16 w-16 items-center justify-center rounded-full bg-indigo-600 text-lg font-bold text-white">{{ $user->initials() }}</div>
                        @endif
                        <div>
                            <p class="font-semibold">{{ $user->name }}</p>
                            <p class="text-sm text-slate-500">{{ $user->roles->first()?->name ?? 'No role' }}</p>
                            @if($user->last_login_at)
                                <p class="text-xs text-slate-400">Last login: {{ $user->last_login_at->diffForHumans() }} @if($user->last_login_ip) ({{ $user->last_login_ip }}) @endif</p>
                            @endif
                        </div>
                    </div>
                    <form wire:submit.prevent="updateProfile" class="grid gap-4 sm:grid-cols-2">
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
                        <div class="sm:col-span-2">
                            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Save profile</button>
                        </div>
                    </form>
                </div>
            @endif

            @if($activeTab === 'password')
                <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <form wire:submit.prevent="updatePassword" class="max-w-md space-y-4">
                        <div>
                            <label class="text-sm font-medium">Current password</label>
                            <input wire:model="current_password" type="password" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                            @error('current_password') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-sm font-medium">New password</label>
                            <input wire:model="password" type="password" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                            @error('password') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-sm font-medium">Confirm new password</label>
                            <input wire:model="password_confirmation" type="password" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                        </div>
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Update password</button>
                    </form>
                </div>
            @endif

            @if($activeTab === 'avatar')
                <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex flex-col items-center gap-6 sm:flex-row sm:items-start">
                        @if($user->avatarUrl())
                            <img src="{{ $user->avatarUrl() }}" class="h-24 w-24 rounded-full object-cover ring-4 ring-indigo-100 dark:ring-indigo-900">
                        @else
                            <div class="flex h-24 w-24 items-center justify-center rounded-full bg-indigo-600 text-2xl font-bold text-white">{{ $user->initials() }}</div>
                        @endif
                        <div class="flex-1 space-y-4">
                            <input type="file" wire:model="avatarUpload" accept="image/*" class="text-sm text-slate-500">
                            @error('avatarUpload') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
                            <div class="flex gap-2">
                                <button wire:click="uploadAvatar" wire:loading.attr="disabled" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Upload</button>
                                @if($user->avatar)
                                    <button wire:click="removeAvatar" type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-sm dark:border-slate-600">Remove</button>
                                @endif
                            </div>
                            <p class="text-xs text-slate-500">JPG, PNG or GIF. Max 2MB.</p>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
