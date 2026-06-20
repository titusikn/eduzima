<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" x-data="{ dark: localStorage.getItem('theme') === 'dark' }" x-bind:class="{ 'dark': dark }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} — {{ $brandingSchool?->name ?? config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    <div class="flex min-h-screen"
         x-data
         x-effect="document.body.classList.toggle('overflow-hidden', $store.layout.sidebarOpen && window.matchMedia('(max-width: 1023px)').matches)"
         @keydown.escape.window="$store.layout.closeSidebar()">
        {{-- Mobile sidebar backdrop --}}
        <div x-show="$store.layout.sidebarOpen"
             x-transition:enter="transition-opacity ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="$store.layout.closeSidebar()"
             class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden"
             x-cloak
             aria-hidden="true"></div>

        @include('components.sidebar')

        <div class="flex flex-1 flex-col lg:pl-64">
            @include('components.topbar')

            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                @if(session('status'))
                    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">
                        {{ session('status') }}
                    </div>
                @endif
                @if(session('error'))
                    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-200">
                        {{ session('error') }}
                    </div>
                @endif
                {{ $slot }}
            </main>
        </div>
    </div>

    <div x-data="{ show: false, message: '', type: 'success' }"
         @toast.window="show = true; message = $event.detail.message; type = $event.detail.type || 'success'; setTimeout(() => show = false, 4000)"
         x-show="show" x-transition
         class="fixed bottom-4 right-4 z-50 rounded-xl px-4 py-3 text-sm font-medium text-white shadow-lg"
         :class="type === 'success' ? 'bg-emerald-600' : 'bg-rose-600'"
         x-cloak>
        <span x-text="message"></span>
    </div>

    @livewireScripts
</body>
</html>
