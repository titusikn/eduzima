<div>
    <a href="{{ route('home') }}" wire:navigate class="mb-8 inline-flex items-center gap-1.5 text-sm text-slate-400 transition hover:text-slate-200">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 17l-5-5 5-5M18 12H6"/></svg>
        Back to platform selection
    </a>

    <div class="mb-6 flex items-center gap-3">
        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-500/15 text-indigo-300 ring-1 ring-inset ring-indigo-400/30">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-4a3 3 0 0 1 6 0v4M9 10h.01M15 10h.01"/>
            </svg>
        </div>
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-400">School Management Suite</p>
            <p class="text-sm text-slate-400">Staff &amp; administrator portal</p>
        </div>
    </div>

    <x-auth-card title="Welcome back" subtitle="Sign in to manage your school">
        <form wire:submit.prevent="login" class="space-y-5">
            <div>
                <label for="email" class="block text-sm font-medium text-slate-300">Email address</label>
                <input id="email" wire:model="email" type="email" autocomplete="email" autofocus
                       class="mt-1.5 w-full rounded-xl border-slate-700 bg-slate-800 px-4 py-2.5 text-white placeholder-slate-500 focus:border-indigo-500 focus:ring-indigo-500">
                @error('email') <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <div class="flex items-center justify-between">
                    <label for="password" class="block text-sm font-medium text-slate-300">Password</label>
                    <a href="{{ route('password.request') }}" class="text-sm text-indigo-400 hover:text-indigo-300" wire:navigate>Forgot password?</a>
                </div>
                <input id="password" wire:model="password" type="password" autocomplete="current-password"
                       class="mt-1.5 w-full rounded-xl border-slate-700 bg-slate-800 px-4 py-2.5 text-white focus:border-indigo-500 focus:ring-indigo-500">
                @error('password') <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-400">
                <input wire:model="remember" type="checkbox" class="rounded border-slate-600 bg-slate-800 text-indigo-600 focus:ring-indigo-500">
                Remember me for 30 days
            </label>
            <button type="submit" wire:loading.attr="disabled" wire:target="login"
                    class="w-full rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-indigo-500 disabled:opacity-50">
                <span wire:loading.remove wire:target="login">Sign in to dashboard</span>
                <span wire:loading wire:target="login">Signing in…</span>
            </button>
        </form>
        <p class="mt-6 text-center text-xs text-slate-500">
            Demo: <span class="text-slate-400">admin@demoacademy.edu</span> / <span class="text-slate-400">password</span>
        </p>
    </x-auth-card>

    <div class="mt-6 rounded-xl border border-white/5 bg-white/5 px-4 py-3 text-center text-sm text-slate-400">
        Studying for an exam?
        <a href="{{ route('learn.login') }}" class="font-medium text-emerald-400 hover:text-emerald-300 hover:underline">Go to the CBT Learning Portal →</a>
    </div>
</div>
