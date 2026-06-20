<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" x-data="{ dark: localStorage.getItem('theme') === 'dark' }" x-bind:class="{ 'dark': dark }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Authentication' }} — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">
    <div class="relative flex min-h-screen">
        <div class="relative hidden w-1/2 flex-col justify-between overflow-hidden bg-gradient-to-br from-indigo-600 via-indigo-700 to-violet-900 p-12 lg:flex">
            <div class="pointer-events-none absolute -top-20 -right-16 h-72 w-72 rounded-full bg-white/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-10 h-72 w-72 rounded-full bg-violet-400/20 blur-3xl"></div>
            <div class="relative">
                <x-school-brand size="lg" variant="light" :href="route('home')" />
                <p class="mt-2 text-xs font-semibold uppercase tracking-widest text-indigo-200">School Management Suite</p>
                <p class="mt-5 max-w-sm text-lg text-indigo-100">Everything you need to run your institution — admissions, attendance, fees, and people — in one secure platform.</p>
            </div>
            <div class="relative space-y-4 text-sm text-indigo-100">
                <p class="flex items-center gap-3"><span class="flex h-7 w-7 items-center justify-center rounded-lg bg-white/15">✓</span> Role-based access &amp; audit logs</p>
                <p class="flex items-center gap-3"><span class="flex h-7 w-7 items-center justify-center rounded-lg bg-white/15">✓</span> Admissions, fees &amp; attendance</p>
                <p class="flex items-center gap-3"><span class="flex h-7 w-7 items-center justify-center rounded-lg bg-white/15">✓</span> Admins, teachers, parents &amp; students</p>
            </div>
        </div>

        <div class="flex w-full flex-col justify-center px-4 py-12 lg:w-1/2 lg:px-16">
            <div class="mb-8 flex items-center justify-between lg:hidden">
                <x-school-brand size="md" :href="route('home')" />
                <button type="button" @click="dark = !dark; localStorage.setItem('theme', dark ? 'dark' : 'light')"
                        class="rounded-lg p-2 text-slate-400 hover:bg-slate-800">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                </button>
            </div>
            <div class="mx-auto w-full max-w-md">
                {{ $slot }}
            </div>
        </div>
    </div>
    @livewireScripts
</body>
</html>
