<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $landing['page_title'] }}</title>
    <meta name="description" content="{{ $landing['meta_description'] }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">
    <div class="relative min-h-screen overflow-hidden">
        {{-- Decorative background --}}
        <div class="pointer-events-none absolute inset-0 -z-10">
            <div class="absolute -top-32 -left-24 h-96 w-96 rounded-full bg-indigo-600/20 blur-3xl"></div>
            <div class="absolute top-1/3 -right-24 h-96 w-96 rounded-full bg-emerald-500/20 blur-3xl"></div>
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_center,_rgba(255,255,255,0.04)_1px,_transparent_1px)] [background-size:32px_32px]"></div>
        </div>

        <div class="mx-auto flex min-h-screen max-w-6xl flex-col px-5 py-10 sm:px-8">
            {{-- Brand header (no auth nav) --}}
            <header class="flex items-center justify-center sm:justify-start">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-emerald-500 text-lg font-black text-white shadow-lg">
                        {{ $school?->brandInitial() ?? 'S' }}
                    </div>
                    <div class="leading-tight">
                        <p class="text-sm font-semibold text-white">{{ $school?->name ?? config('app.name', 'SchoolSaaS') }}</p>
                        <p class="text-xs text-slate-400">Education Platform Suite</p>
                    </div>
                </div>
            </header>

            {{-- Hero --}}
            <section class="mx-auto mt-16 max-w-3xl text-center sm:mt-24">
                <span class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-4 py-1.5 text-xs font-medium text-slate-300 backdrop-blur">
                    <span class="relative flex h-2 w-2">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
                    </span>
                    Two powerful platforms, one ecosystem
                </span>
                <h1 class="mt-6 text-4xl font-extrabold leading-tight tracking-tight text-white sm:text-6xl">
                    Run your school.<br>
                    <span class="bg-gradient-to-r from-indigo-400 via-violet-400 to-emerald-400 bg-clip-text text-transparent">Prepare every student.</span>
                </h1>
                <p class="mx-auto mt-6 max-w-2xl text-base text-slate-400 sm:text-lg">
                    Choose where you want to go. Manage your entire institution with our School Management SaaS, or sharpen exam readiness with the CBT Learning Portal.
                </p>
                <p class="mt-4 text-sm text-slate-500">Select a platform below to sign in.</p>
            </section>

            {{-- Product cards --}}
            <section class="mx-auto mt-14 grid w-full max-w-4xl gap-6 sm:mt-16 md:grid-cols-2">
                {{-- School Management SaaS --}}
                <a href="{{ route('login') }}"
                   class="group relative flex flex-col overflow-hidden rounded-3xl border border-white/10 bg-slate-900/60 p-8 backdrop-blur transition duration-300 hover:-translate-y-1 hover:border-indigo-400/40 hover:bg-slate-900 hover:shadow-2xl hover:shadow-indigo-900/40">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-indigo-500 to-violet-500"></div>
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-500/15 text-indigo-300 ring-1 ring-inset ring-indigo-400/30">
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-4a3 3 0 0 1 6 0v4M9 10h.01M15 10h.01"/>
                        </svg>
                    </div>
                    <h2 class="mt-6 text-xl font-bold text-white">School Management SaaS</h2>
                    <p class="mt-2 text-sm leading-relaxed text-slate-400">
                        The complete operating system for your institution — admissions, students, attendance, fees, and staff with role-based access.
                    </p>
                    <ul class="mt-5 space-y-2.5 text-sm text-slate-300">
                        <li class="flex items-center gap-2.5">
                            <svg class="h-4 w-4 shrink-0 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                            Admissions, fees &amp; attendance
                        </li>
                        <li class="flex items-center gap-2.5">
                            <svg class="h-4 w-4 shrink-0 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                            Admins, teachers, parents &amp; students
                        </li>
                        <li class="flex items-center gap-2.5">
                            <svg class="h-4 w-4 shrink-0 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                            RBAC security &amp; audit logs
                        </li>
                    </ul>
                    <div class="mt-8 flex items-center justify-between border-t border-white/5 pt-5">
                        <span class="text-xs font-medium uppercase tracking-wide text-slate-500">For schools &amp; staff</span>
                        <span class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition group-hover:bg-indigo-500">
                            Sign in
                            <svg class="h-4 w-4 transition-transform group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5-5 5M6 12h12"/></svg>
                        </span>
                    </div>
                </a>

                {{-- CBT Learning Portal --}}
                <a href="{{ route('learn.login') }}"
                   class="group relative flex flex-col overflow-hidden rounded-3xl border border-white/10 bg-slate-900/60 p-8 backdrop-blur transition duration-300 hover:-translate-y-1 hover:border-emerald-400/40 hover:bg-slate-900 hover:shadow-2xl hover:shadow-emerald-900/40">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-500 to-cyan-500"></div>
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-500/15 text-emerald-300 ring-1 ring-inset ring-emerald-400/30">
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 14 3 9l9-5 9 5-9 5Zm0 0v6m6-9v4.5a6 6 0 0 1-12 0V11"/>
                        </svg>
                    </div>
                    <h2 class="mt-6 text-xl font-bold text-white">{{ config('cbt_portal.name', 'CBT Learning Portal') }}</h2>
                    <p class="mt-2 text-sm leading-relaxed text-slate-400">
                        Exam prep that works — timed CBT mock exams, JAMB &amp; Post-UTME past questions, performance analytics, and a study community.
                    </p>
                    <ul class="mt-5 space-y-2.5 text-sm text-slate-300">
                        <li class="flex items-center gap-2.5">
                            <svg class="h-4 w-4 shrink-0 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                            Timed mock CBT exams
                        </li>
                        <li class="flex items-center gap-2.5">
                            <svg class="h-4 w-4 shrink-0 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                            JAMB &amp; Post-UTME past questions
                        </li>
                        <li class="flex items-center gap-2.5">
                            <svg class="h-4 w-4 shrink-0 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                            Analytics &amp; study groups
                        </li>
                    </ul>
                    <div class="mt-8 flex items-center justify-between border-t border-white/5 pt-5">
                        <span class="text-xs font-medium uppercase tracking-wide text-slate-500">For exam candidates</span>
                        <span class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition group-hover:bg-emerald-500">
                            Sign in
                            <svg class="h-4 w-4 transition-transform group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5-5 5M6 12h12"/></svg>
                        </span>
                    </div>
                </a>
            </section>

            {{-- New to CBT portal --}}
            <p class="mt-10 text-center text-sm text-slate-500">
                New to the learning portal?
                <a href="{{ route('learn.register') }}" class="font-medium text-emerald-400 hover:text-emerald-300 hover:underline">Create a student account →</a>
            </p>

            <footer class="mt-auto pt-16 text-center text-xs text-slate-600">
                &copy; {{ date('Y') }} {{ config('app.name', 'SchoolSaaS') }}. All rights reserved.
            </footer>
        </div>
    </div>
</body>
</html>
