@props(['title', 'description' => null, 'badge' => null])

<div {{ $attributes->merge(['class' => 'mb-8']) }}>
    @if($badge)
    <p class="text-sm font-medium uppercase tracking-wide text-emerald-600 dark:text-emerald-400">{{ $badge }}</p>
    @endif
    <h2 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $title }}</h2>
    @if($description)
    <p class="mt-1 max-w-2xl text-sm text-slate-500 dark:text-slate-400">{{ $description }}</p>
    @endif
    @if(isset($actions))
    <div class="mt-4 flex flex-wrap gap-2">{{ $actions }}</div>
    @endif
</div>
