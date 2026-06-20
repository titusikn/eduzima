<div>
    <x-portal.page-header title="My profile" description="Update your account details and password." />

    <form wire:submit="save" class="max-w-2xl space-y-6">
        <x-portal.card>
            <div class="mb-4 flex items-center gap-4">
                <div class="flex h-14 w-14 items-center justify-center rounded-full bg-emerald-600 text-lg font-bold text-white">
                    {{ $user->initials() }}
                </div>
                <div>
                    <p class="font-semibold">{{ $user->role->label() }}</p>
                    <p class="text-sm text-slate-500">Member since {{ $user->created_at?->format('M Y') }}</p>
                    @if($user->last_login_at)
                    <p class="text-xs text-slate-400">Last login {{ $user->last_login_at->diffForHumans() }}</p>
                    @endif
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div class="md:col-span-2">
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

                @if($user->role === \App\Portal\Enums\PortalUserRole::Student)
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
                    <input wire:model="institution_interest" type="text" class="mt-1 w-full rounded-lg border-slate-300" placeholder="e.g. UNILAG, UNN">
                </div>
                @endif

                <div class="md:col-span-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                    <p class="text-sm font-medium text-slate-700 dark:text-slate-300">Change password</p>
                    <p class="text-xs text-slate-500">Leave blank to keep your current password.</p>
                </div>
                <div>
                    <label class="text-sm font-medium">New password</label>
                    <input wire:model="password" type="password" class="mt-1 w-full rounded-lg border-slate-300" autocomplete="new-password">
                    @error('password')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="text-sm font-medium">Confirm password</label>
                    <input wire:model="password_confirmation" type="password" class="mt-1 w-full rounded-lg border-slate-300" autocomplete="new-password">
                </div>
            </div>
        </x-portal.card>

        <button type="submit" class="rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-500">
            Save profile
        </button>
    </form>
</div>
