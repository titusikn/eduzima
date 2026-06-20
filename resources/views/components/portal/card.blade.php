@props(['title' => null, 'description' => null])

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900']) }}>
    @if($title || $description)
    <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800">
        @if($title)<h3 class="font-semibold text-slate-900 dark:text-slate-100">{{ $title }}</h3>@endif
        @if($description)<p class="mt-0.5 text-sm text-slate-500">{{ $description }}</p>@endif
    </div>
    @endif
    <div class="p-5">{{ $slot }}</div>
</div>
