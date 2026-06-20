<div>
    <nav class="flex items-center justify-between px-4 py-5 sm:px-8">
        <a href="{{ route('learn.home') }}" class="text-xl font-bold tracking-tight text-white">{{ config('cbt_portal.name') }}</a>
        <div class="flex items-center gap-3">
            @auth('portal')
            <a href="{{ route('learn.dashboard') }}" class="rounded-lg bg-white/10 px-4 py-2 text-sm font-medium hover:bg-white/20">Dashboard</a>
            @else
            <a href="{{ route('learn.login') }}" class="rounded-lg px-4 py-2 text-sm font-medium hover:bg-white/10">Sign in</a>
            <a href="{{ route('learn.register') }}" class="rounded-lg bg-emerald-500 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-400">Get started</a>
            @endauth
        </div>
    </nav>

    <section class="mx-auto max-w-6xl px-4 pb-20 pt-12 text-center sm:px-8 sm:pt-20">
        <p class="mb-4 inline-block rounded-full border border-emerald-400/30 bg-emerald-500/10 px-4 py-1 text-sm text-emerald-200">Independent exam prep platform</p>
        <h1 class="text-4xl font-extrabold tracking-tight sm:text-6xl">Master JAMB &amp; Post-UTME with confidence</h1>
        <p class="mx-auto mt-6 max-w-2xl text-lg text-slate-300">CBT mock exams, verified past questions, study groups, and a student community — on a dedicated platform built for exam success.</p>
        <div class="mt-10 flex flex-wrap justify-center gap-4">
            <a href="{{ route('learn.register') }}" class="rounded-xl bg-emerald-500 px-8 py-3 font-semibold text-white shadow-lg shadow-emerald-900/30 hover:bg-emerald-400">Create free account</a>
            <a href="{{ route('learn.login') }}" class="rounded-xl border border-white/20 px-8 py-3 font-semibold hover:bg-white/10">Sign in</a>
        </div>
    </section>

    <section class="mx-auto grid max-w-6xl gap-6 px-4 pb-16 sm:grid-cols-2 lg:grid-cols-3 sm:px-8">
        @foreach($modules as $key => $module)
        <div class="rounded-2xl border border-white/10 bg-white/5 p-6 backdrop-blur">
            <h3 class="text-lg font-semibold text-white">{{ $module['label'] }}</h3>
            <p class="mt-2 text-sm text-slate-300">{{ $module['description'] }}</p>
        </div>
        @endforeach
    </section>

    <section class="border-t border-white/10 bg-black/20 py-12 text-center">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-emerald-400 transition hover:text-emerald-300">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 17l-5-5 5-5M18 12H6"/></svg>
            Back to Home page
        </a>
    </section>
</div>
