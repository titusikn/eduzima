<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" x-data="{ dark: localStorage.getItem('theme') === 'dark' }" x-bind:class="{ 'dark': dark }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? ($brandingSchool?->name ?? config('app.name')) }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-50 via-indigo-50 to-slate-100 dark:from-slate-950 dark:via-indigo-950 dark:to-slate-950">
    <div class="flex min-h-screen flex-col items-center justify-center p-4">
        <div class="mb-8 flex flex-col items-center">
            <x-school-brand size="xl" :href="route('home')" class="flex-col items-center !gap-2 text-center" />
            @unless($brandingSchool)
                <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">Modern School Management Platform</p>
            @endunless
        </div>
        <div class="w-full max-w-lg">
            {{ $slot }}
        </div>
    </div>
    @livewireScripts
</body>
</html>
