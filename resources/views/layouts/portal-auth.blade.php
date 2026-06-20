<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      x-data
      x-init="$store.portalTheme.init()"
      :class="{ 'dark': $store.portalTheme.dark }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Account' }} — {{ config('cbt_portal.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/portal-auth.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">
    <div class="absolute right-4 top-4 z-10 sm:right-6 sm:top-6">
        <button type="button"
                @click="$store.portalTheme.toggle()"
                class="rounded-lg border border-slate-700 bg-slate-900/80 p-2 text-slate-300 backdrop-blur hover:bg-slate-800"
                aria-label="Toggle theme">
            <x-heroicon-o-moon class="h-5 w-5" x-show="!$store.portalTheme.dark" />
            <x-heroicon-o-sun class="h-5 w-5" x-show="$store.portalTheme.dark" x-cloak />
        </button>
    </div>
    <div class="relative flex min-h-screen">
        <div class="relative hidden w-1/2 flex-col justify-between overflow-hidden bg-gradient-to-br from-emerald-600 via-teal-600 to-cyan-800 p-12 lg:flex">
            <div class="pointer-events-none absolute -top-20 -right-16 h-72 w-72 rounded-full bg-white/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-10 h-72 w-72 rounded-full bg-cyan-300/20 blur-3xl"></div>
            <div class="relative">
                <a href="{{ route('learn.home') }}" class="text-2xl font-bold text-white">{{ config('cbt_portal.name') }}</a>
                <p class="mt-2 text-xs font-semibold uppercase tracking-widest text-emerald-100">Exam Preparation Portal</p>
                <p class="mt-5 max-w-sm text-lg text-emerald-50">Prepare for JAMB, Post-UTME, and mock CBT exams with real past questions, smart analytics, and a study community.</p>
            </div>
            <div class="relative space-y-4 text-sm text-emerald-100">
                <p class="flex items-center gap-2"><x-heroicon-o-check-circle class="h-5 w-5 shrink-0" /> Timed CBT mock exams with instant scoring</p>
                <p class="flex items-center gap-2"><x-heroicon-o-check-circle class="h-5 w-5 shrink-0" /> JAMB &amp; Post-UTME past questions</p>
                <p class="flex items-center gap-2"><x-heroicon-o-check-circle class="h-5 w-5 shrink-0" /> Performance analytics &amp; study groups</p>
            </div>
        </div>
        <div class="flex w-full flex-col justify-center px-4 py-12 lg:w-1/2 lg:px-16">
            <div class="mb-8 lg:hidden">
                <a href="{{ route('learn.home') }}" class="text-xl font-bold text-white">{{ config('cbt_portal.name') }}</a>
            </div>
            <div class="mx-auto w-full max-w-md">{{ $slot }}</div>
        </div>
    </div>
    @livewireScripts
</body>
</html>
