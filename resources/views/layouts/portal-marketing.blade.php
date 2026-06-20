<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      x-data
      x-init="$store.portalTheme.init()"
      :class="{ 'dark': $store.portalTheme.dark }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('cbt_portal.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/portal-auth.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">
    {{ $slot }}
    @livewireScripts
</body>
</html>
