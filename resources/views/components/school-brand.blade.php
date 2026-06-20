@props([
    'school' => null,
    'size' => 'md',
    'showName' => true,
    'showSubtitle' => false,
    'subtitle' => null,
    'href' => null,
    'variant' => 'default',
])

@php
    $school = $school ?? ($brandingSchool ?? null);
    $platformName = config('app.name', 'SchoolSaaS');

    $sizes = [
        'sm' => ['box' => 'h-8 w-8 text-xs', 'img' => 'h-8 w-8', 'name' => 'text-sm'],
        'md' => ['box' => 'h-9 w-9 text-sm', 'img' => 'h-9 w-9', 'name' => 'text-sm'],
        'lg' => ['box' => 'h-12 w-12 text-lg', 'img' => 'h-12 w-12', 'name' => 'text-base'],
        'xl' => ['box' => 'h-16 w-16 text-xl', 'img' => 'h-16 w-16', 'name' => 'text-lg'],
    ];
    $s = $sizes[$size] ?? $sizes['md'];
    $displayName = $school?->name ?? $platformName;
    $link = $href ?? (auth()->check() ? route(auth()->user()->dashboardRoute()) : route('home'));
    $nameClass = $variant === 'light' ? 'text-white' : 'text-slate-900 dark:text-white';
    $subClass = $variant === 'light' ? 'text-indigo-200' : 'text-slate-500 dark:text-slate-400';
@endphp

<div {{ $attributes->merge(['class' => 'flex min-w-0 items-center gap-3']) }}>
    <a href="{{ $link }}" class="shrink-0">
        @if($school?->logoUrl())
            <img src="{{ $school->logoUrl() }}" alt="{{ $displayName }} logo"
                 class="{{ $s['img'] }} rounded-lg border border-slate-200 object-contain bg-white p-0.5 dark:border-slate-700 dark:bg-slate-800">
        @else
            <div class="{{ $s['box'] }} flex items-center justify-center rounded-lg bg-indigo-600 font-bold text-white">
                {{ $school?->brandInitial() ?? 'S' }}
            </div>
        @endif
    </a>
    @if($showName)
        <div class="min-w-0">
            <p class="{{ $s['name'] }} truncate font-semibold {{ $nameClass }}">{{ $displayName }}</p>
            @if($showSubtitle)
                <p class="truncate text-xs {{ $subClass }}">{{ $subtitle ?? $platformName }}</p>
            @elseif($school)
                <p class="truncate text-xs {{ $subClass }}">{{ $platformName }}</p>
            @endif
        </div>
    @endif
</div>
