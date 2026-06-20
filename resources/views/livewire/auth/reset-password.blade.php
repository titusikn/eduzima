<x-auth-card title="Reset password" subtitle="Choose a strong new password">
    <form wire:submit.prevent="resetPassword" class="space-y-5">
        <input type="hidden" wire:model="token">
        <div>
            <label for="email" class="block text-sm font-medium text-slate-300">Email</label>
            <input id="email" wire:model="email" type="email" readonly
                   class="mt-1.5 w-full rounded-xl border-slate-700 bg-slate-800/50 px-4 py-2.5 text-slate-400">
            @error('email') <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password" class="block text-sm font-medium text-slate-300">New password</label>
            <input id="password" wire:model="password" type="password" autocomplete="new-password"
                   class="mt-1.5 w-full rounded-xl border-slate-700 bg-slate-800 px-4 py-2.5 text-white focus:border-indigo-500 focus:ring-indigo-500">
            @error('password') <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-slate-300">Confirm password</label>
            <input id="password_confirmation" wire:model="password_confirmation" type="password" autocomplete="new-password"
                   class="mt-1.5 w-full rounded-xl border-slate-700 bg-slate-800 px-4 py-2.5 text-white focus:border-indigo-500 focus:ring-indigo-500">
        </div>
        <button type="submit" class="w-full rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white hover:bg-indigo-500">
            Reset password
        </button>
    </form>
</x-auth-card>
