<div>
    <a href="{{ route('home') }}" class="mb-8 inline-flex items-center gap-1.5 text-sm text-slate-400 transition hover:text-slate-200">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 17l-5-5 5-5M18 12H6"/></svg>
        Back to platform selection
    </a>

    <div class="mb-6 flex items-center gap-3">
        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-500/15 text-emerald-300 ring-1 ring-inset ring-emerald-400/30">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 14 3 9l9-5 9 5-9 5Zm0 0v6m6-9v4.5a6 6 0 0 1-12 0V11"/>
            </svg>
        </div>
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-400">CBT Learning Portal</p>
            <p class="text-sm text-slate-400">Exam prep &amp; mock CBT</p>
        </div>
    </div>

    <h2 class="text-2xl font-bold text-white">Welcome back</h2>
    <p class="mt-1 text-sm text-slate-400">Sign in to continue preparing for your exams.</p>

    @if(session('status'))
    <div class="mt-4 rounded-lg bg-emerald-900/40 px-4 py-3 text-sm text-emerald-300">{{ session('status') }}</div>
    @endif

    @if(session('error'))
    <div class="mt-4 rounded-lg bg-rose-900/40 px-4 py-3 text-sm text-rose-300">{{ session('error') }}</div>
    @endif

    <form wire:submit="login" class="mt-8 space-y-5">
        <div>
            <label class="text-sm font-medium text-slate-300">Email</label>
            <input wire:model="email" type="email" autocomplete="email" required class="mt-1 w-full rounded-lg border-slate-700 bg-slate-900 px-3 py-2.5 text-white placeholder-slate-500 focus:border-emerald-500 focus:ring-emerald-500">
            @error('email')<p class="mt-1 text-xs text-rose-400">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="text-sm font-medium text-slate-300">Password</label>
            <input wire:model="password" type="password" autocomplete="current-password" required class="mt-1 w-full rounded-lg border-slate-700 bg-slate-900 px-3 py-2.5 text-white focus:border-emerald-500 focus:ring-emerald-500">
            @error('password')<p class="mt-1 text-xs text-rose-400">{{ $message }}</p>@enderror
        </div>
        <label class="flex items-center gap-2 text-sm text-slate-400">
            <input wire:model="remember" type="checkbox" class="rounded border-slate-600 bg-slate-900 text-emerald-600 focus:ring-emerald-500">
            Remember me
        </label>
        <button type="submit" wire:loading.attr="disabled" wire:target="login" class="w-full rounded-lg bg-emerald-600 py-2.5 font-semibold text-white transition hover:bg-emerald-500 disabled:opacity-60">
            <span wire:loading.remove wire:target="login">Sign in to start studying</span>
            <span wire:loading wire:target="login">Signing in…</span>
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-400">
        New here? <a href="{{ route('learn.register') }}" class="font-medium text-emerald-400 hover:underline">Create an account</a>
    </p>

    <div class="mt-6 rounded-xl border border-white/5 bg-white/5 px-4 py-3 text-center text-sm text-slate-400">
        School staff member?
        <a href="{{ route('login') }}" class="font-medium text-indigo-400 hover:text-indigo-300 hover:underline">Go to the School Management login →</a>
    </div>
</div>
