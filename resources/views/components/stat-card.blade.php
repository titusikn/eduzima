@props(['label', 'value', 'color' => 'indigo'])

@php
    $colors = [
        'indigo' => 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300',
        'emerald' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
        'violet' => 'bg-violet-50 text-violet-700 dark:bg-violet-950 dark:text-violet-300',
        'amber' => 'bg-amber-50 text-amber-700 dark:bg-amber-950 dark:text-amber-300',
    ];
@endphp

<div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
    <p class="text-sm text-slate-500 dark:text-slate-400">{{ $label }}</p>
    <p class="mt-2 text-3xl font-bold">{{ number_format($value) }}</p>
    <div class="mt-3 inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $colors[$color] ?? $colors['indigo'] }}">
        Live
    </div>
</div>
