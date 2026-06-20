<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      x-data
      x-init="$store.portalTheme.init()"
      :class="{ 'dark': $store.portalTheme.dark }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @auth('portal')
    <meta name="portal-user-uuid" content="{{ auth('portal')->user()->uuid }}">
    @endauth
    <title>{{ $title ?? 'Dashboard' }} — {{ config('cbt_portal.name') }}</title>
    @vite(['resources/css/app.css', 'resources/css/portal-ui.css', 'resources/js/portal.js'])
    @livewireStyles
</head>
<body class="portal-shell min-h-screen bg-slate-50 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    <div class="flex min-h-screen"
         x-data
         x-effect="document.body.classList.toggle('overflow-hidden', $store.layout.sidebarOpen && window.matchMedia('(max-width: 1023px)').matches)"
         @keydown.escape.window="$store.layout.closeSidebar()">

        <div x-show="$store.layout.sidebarOpen"
             x-transition:enter="transition-opacity ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="$store.layout.closeSidebar()"
             class="fixed inset-0 z-40 bg-slate-900/60 lg:hidden"
             x-cloak
             aria-hidden="true"></div>

        @include('portal.components.sidebar')

        <div class="flex min-w-0 flex-1 flex-col lg:pl-64">
            <x-portal.topbar :title="$title ?? null" />

            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                <x-portal.flash />
                {{ $slot }}
            </main>
        </div>
    </div>

    @livewireScripts
</body>
</html>
