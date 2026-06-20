@props(['title', 'subtitle' => null])

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-slate-800 bg-slate-900/80 p-8 shadow-2xl backdrop-blur']) }}>
    <h1 class="text-2xl font-bold tracking-tight text-white">{{ $title }}</h1>
    @if($subtitle)
        <p class="mt-2 text-sm text-slate-400">{{ $subtitle }}</p>
    @endif

    @if ($errors->any())
        <div class="mt-4 rounded-xl border border-rose-500/30 bg-rose-500/10 p-4">
            <p class="text-sm font-medium text-rose-300">Please fix the following:</p>
            <ul class="mt-2 list-inside list-disc text-sm text-rose-200">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(session('status'))
        <div class="mt-4 rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-4 text-sm text-emerald-300">
            {{ session('status') }}
        </div>
    @endif

    <div class="mt-6">
        {{ $slot }}
    </div>
</div>
