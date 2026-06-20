<x-auth-card title="Forgot password?" subtitle="We'll email you a reset link">
    @if($sent)
        <p class="text-sm text-slate-300">If an account exists for that email, you will receive a password reset link shortly.</p>
        <a href="{{ route('login') }}" class="mt-6 inline-block text-sm font-medium text-indigo-400 hover:text-indigo-300" wire:navigate>← Back to sign in</a>
    @else
        <form wire:submit.prevent="sendResetLink" class="space-y-5">
            <div>
                <label for="email" class="block text-sm font-medium text-slate-300">Email address</label>
                <input id="email" wire:model="email" type="email" autocomplete="email"
                       class="mt-1.5 w-full rounded-xl border-slate-700 bg-slate-800 px-4 py-2.5 text-white focus:border-indigo-500 focus:ring-indigo-500">
                @error('email') <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror
            </div>
            <button type="submit" wire:loading.attr="disabled"
                    class="w-full rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white hover:bg-indigo-500">
                <span wire:loading.remove>Send reset link</span>
                <span wire:loading>Sending…</span>
            </button>
        </form>
        <a href="{{ route('login') }}" class="mt-6 inline-block text-sm text-indigo-400 hover:text-indigo-300" wire:navigate>← Back to sign in</a>
    @endif
</x-auth-card>
