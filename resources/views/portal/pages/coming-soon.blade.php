<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Module' }} — {{ config('cbt_portal.name') }}</title>
    @vite(['resources/css/app.css', 'resources/css/portal-ui.css', 'resources/js/portal.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <div class="flex min-h-screen">
        @include('portal.components.sidebar')
        <div class="flex flex-1 flex-col lg:pl-64">
            <header class="border-b border-slate-200 bg-white px-6 py-4">
                @php
                    $backUrl = request()->routeIs('learn.admin.*')
                        ? route('learn.admin.dashboard')
                        : (auth('portal')->user()?->role->isStaff()
                            ? route('learn.dashboard').'?preview=1'
                            : route('learn.dashboard'));
                @endphp
                <a href="{{ $backUrl }}" class="text-sm text-emerald-600 hover:underline">← Back</a>
            </header>
            <main class="flex flex-1 flex-col items-center justify-center p-8 text-center">
                <h1 class="text-2xl font-bold">{{ $title ?? 'Coming soon' }}</h1>
                <p class="mt-2 max-w-md text-slate-500">This module is part of the CBT Learning Portal foundation. Full features will be enabled in the next development phase.</p>
                <a href="{{ $backUrl }}" class="mt-6 rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-500">Back to dashboard</a>
            </main>
        </div>
    </div>
</body>
</html>
