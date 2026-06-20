<div>
    <div class="mb-8">
        <p class="text-sm font-medium uppercase tracking-wide text-emerald-600">{{ $user->role->label() }}</p>
        <h2 class="text-2xl font-bold">Hello, {{ $user->name }}</h2>
        <p class="mt-1 text-sm text-slate-500">Your exam preparation hub — mock CBT, past questions, results, materials, community &amp; study groups</p>
    </div>

    @if(!empty($announcement))
    <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-100">
        {{ $announcement }}
    </div>
    @endif

    <div class="mb-8 grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase text-slate-500">Exam attempts</p>
            <p class="mt-2 text-3xl font-bold text-emerald-600">{{ $overview['stats']['attempts'] }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase text-slate-500">Active plans</p>
            <p class="mt-2 text-3xl font-bold text-indigo-600">{{ $overview['stats']['entitlements'] }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium uppercase text-slate-500">Target exam</p>
            <p class="mt-2 text-xl font-bold capitalize">{{ str_replace('_', ' ', $user->target_exam ?? '—') }}</p>
        </div>
    </div>

    @if($overview['subscriptions']->isNotEmpty())
    <div class="mb-8">
        <div class="mb-4 flex items-center justify-between gap-3">
            <h3 class="font-semibold">Your subscribed plans</h3>
            <a href="{{ route('learn.billing') }}" class="text-sm font-medium text-emerald-600 hover:underline">Manage billing →</a>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($overview['subscriptions'] as $sub)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-medium uppercase text-emerald-600">{{ $sub['category_name'] ?? 'Plan' }}</p>
                <p class="mt-1 font-semibold">{{ $sub['product_name'] }}</p>
                <div class="mt-4">
                    <div class="flex items-end justify-between gap-2">
                        <p class="text-sm text-slate-500">CBT attempts</p>
                        <p class="text-lg font-bold {{ $sub['remaining'] > 0 ? 'text-emerald-600' : 'text-amber-600' }}">
                            {{ $sub['used'] }}<span class="text-sm font-normal text-slate-400"> / {{ $sub['limit'] }}</span>
                        </p>
                    </div>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                        @php $pct = $sub['limit'] > 0 ? min(100, round(($sub['used'] / $sub['limit']) * 100)) : 0; @endphp
                        <div class="h-full rounded-full {{ $sub['remaining'] > 0 ? 'bg-emerald-500' : 'bg-amber-500' }}" style="width: {{ $pct }}%"></div>
                    </div>
                    <p class="mt-2 text-xs {{ $sub['remaining'] > 0 ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300' }}">
                        @if($sub['remaining'] > 0)
                        {{ $sub['remaining'] }} attempt{{ $sub['remaining'] === 1 ? '' : 's' }} remaining
                        @else
                        All attempts used — <a href="{{ route('learn.billing') }}" class="font-medium underline">buy again</a>
                        @endif
                    </p>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    <h3 class="mb-4 font-semibold">Modules</h3>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach([
            ['route' => 'learn.mock-exams', 'label' => $modules['mock_exam']['label'] ?? 'Mock Exams', 'desc' => $modules['mock_exam']['description'] ?? '', 'link' => 'text-emerald-600'],
            ['route' => 'learn.jamb', 'label' => $modules['jamb_past']['label'] ?? 'JAMB', 'desc' => $modules['jamb_past']['description'] ?? '', 'link' => 'text-indigo-600'],
            ['route' => 'learn.post-utme', 'label' => $modules['post_utme_past']['label'] ?? 'Post-UTME', 'desc' => $modules['post_utme_past']['description'] ?? '', 'link' => 'text-violet-600'],
            ['route' => 'learn.scholarship', 'label' => $modules['scholarship_past']['label'] ?? 'Scholarship Past Questions', 'desc' => $modules['scholarship_past']['description'] ?? 'Prepare for scholarship aptitude tests with past questions.', 'link' => 'text-amber-600'],
            ['route' => 'learn.results', 'label' => 'My results', 'desc' => 'View scores and performance from completed exams.', 'link' => 'text-sky-600'],
            ['route' => 'learn.materials', 'label' => 'Study materials', 'desc' => 'Download notes, guides, and revision packs.', 'link' => 'text-amber-600'],
            ['route' => 'learn.community', 'label' => $modules['community']['label'] ?? 'Community', 'desc' => $modules['community']['description'] ?? '', 'link' => 'text-cyan-600'],
            ['route' => 'learn.study-groups', 'label' => $modules['study_groups']['label'] ?? 'Study Groups', 'desc' => $modules['study_groups']['description'] ?? '', 'link' => 'text-orange-600'],
            ['route' => 'learn.billing', 'label' => 'Plans & Billing', 'desc' => 'Subscribe and pay for exam access.', 'link' => 'text-rose-600'],
        ] as $card)
        @if($user->role->isStudent() || request()->boolean('preview'))
        <a href="{{ route($card['route']) }}" class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-slate-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
            <h4 class="font-semibold">{{ $card['label'] }}</h4>
            <p class="mt-2 text-sm text-slate-500">{{ $card['desc'] }}</p>
            <span class="mt-3 inline-block text-sm font-medium {{ $card['link'] }}">Open →</span>
        </a>
        @endif
        @endforeach
    </div>

    @if($overview['products']->isNotEmpty() && $overview['subscriptions']->isEmpty())
    <div class="mt-10">
        <h3 class="mb-4 font-semibold">Available plans</h3>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($overview['products'] as $product)
            <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                <p class="font-medium">{{ $product->name }}</p>
                @php
                    $plan = $product->plans->first();
                @endphp
                @if($plan)
                <p class="mt-2 text-2xl font-bold">{{ config('cbt_portal.currency_symbol') }}{{ number_format($plan->price, 0) }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $plan->planAttemptLimit() }} CBT attempts</p>
                @endif
                <a href="{{ route('learn.billing') }}" class="mt-3 inline-block text-sm text-emerald-600 hover:underline">View plans</a>
            </div>
            @endforeach
        </div>
    </div>
    @endif
</div>
