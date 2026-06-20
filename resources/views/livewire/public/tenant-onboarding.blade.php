<div class="mx-auto max-w-lg py-12">
    @if($completed)
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-8 text-center dark:border-emerald-900 dark:bg-emerald-950">
            <h2 class="text-2xl font-bold text-emerald-900 dark:text-emerald-100">Welcome to SchoolSaaS!</h2>
            <p class="mt-2 text-emerald-800 dark:text-emerald-200">Your school is ready. Start your {{ config('saas.trial_days') }}-day trial.</p>
            <a href="{{ route('admin.dashboard') }}" class="mt-6 inline-block rounded-lg bg-indigo-600 px-6 py-2 font-semibold text-white">Go to dashboard</a>
        </div>
    @else
        <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h1 class="text-2xl font-bold">Start your free trial</h1>
            <p class="mt-1 text-sm text-slate-500">Create your school tenant in minutes — isolated data, subscription trial included.</p>

            <form wire:submit="register" class="mt-6 space-y-4">
                <fieldset class="space-y-3">
                    <legend class="text-sm font-semibold text-slate-700 dark:text-slate-300">School</legend>
                    <input wire:model="school_name" placeholder="School name" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                    @error('school_name') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
                    <input wire:model="school_email" type="email" placeholder="School email" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                    @error('school_email') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
                </fieldset>

                <fieldset class="space-y-3">
                    <legend class="text-sm font-semibold text-slate-700 dark:text-slate-300">Administrator account</legend>
                    <input wire:model="admin_name" placeholder="Your name" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                    <input wire:model="admin_email" type="email" placeholder="Your email" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                    <input wire:model="password" type="password" placeholder="Password" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                    <input wire:model="password_confirmation" type="password" placeholder="Confirm password" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                    @error('admin_email') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
                    @error('password') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
                </fieldset>

                <button type="submit" class="w-full rounded-lg bg-indigo-600 py-2.5 font-semibold text-white hover:bg-indigo-700" wire:loading.attr="disabled">
                    <span wire:loading.remove>Create school & start trial</span>
                    <span wire:loading>Setting up…</span>
                </button>
            </form>

            <p class="mt-4 text-center text-sm text-slate-500">Already have an account? <a href="{{ route('login') }}" class="text-indigo-600 hover:underline">Sign in</a></p>
        </div>
    @endif
</div>
