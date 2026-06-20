<div>
    @if(session('error'))
    <div class="mb-4 rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
    @endif

    <div class="mb-8">
        <h2 class="text-2xl font-bold">Post-UTME past questions</h2>
        <p class="mt-1 text-sm text-slate-500">Study university-specific past questions — access is included with the Post-UTME mock exam plan.</p>
    </div>

    @if($hasAccess)
    <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
        ✓ Your Post-UTME subscription is active
        @if(! empty($accessViaMock))
        <span class="text-indigo-700">(included with your mock exam plan)</span>
        @endif
        @if($accessExpiresAt ?? null) — until {{ $accessExpiresAt->format('M j, Y') }} @endif
    </div>
    @else
    <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        Get a Post-UTME mock exam plan to unlock past questions with answers.
        <a href="{{ route('learn.billing') }}" class="ml-1 font-semibold underline">View mock plans →</a>
    </div>
    @endif

    <div class="mb-6 flex flex-wrap gap-3">
        <select wire:model.live="universityId" class="rounded-lg border-slate-300">
            <option value="">All universities</option>
            @foreach($universities as $u)
            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->code }})</option>
            @endforeach
        </select>
        <select wire:model.live="facultyId" class="rounded-lg border-slate-300" @disabled(!$universityId)>
            <option value="">All faculties</option>
            @foreach($faculties as $f)
            <option value="{{ $f->id }}">{{ $f->name }}</option>
            @endforeach
        </select>
        <select wire:model.live="departmentId" class="rounded-lg border-slate-300" @disabled(!$facultyId)>
            <option value="">All departments</option>
            @foreach($departments as $d)
            <option value="{{ $d->id }}">{{ $d->name }}</option>
            @endforeach
        </select>
        <select wire:model.live="year" class="rounded-lg border-slate-300">
            @foreach($years as $y)
            <option value="{{ $y }}">{{ $y }}</option>
            @endforeach
        </select>
        <select wire:model.live="subjectId" class="rounded-lg border-slate-300">
            <option value="">All subjects</option>
            @foreach($subjects as $s)
            <option value="{{ $s->id }}">{{ $s->name }}</option>
            @endforeach
        </select>
    </div>

    @if($recommendations !== [])
    <div class="mb-8 rounded-2xl border border-violet-200 bg-gradient-to-br from-violet-50 to-white p-5">
        <div class="mb-4 flex items-center gap-2">
            <span class="rounded-full bg-violet-600 px-2 py-0.5 text-xs font-semibold text-white">Smart picks</span>
            <h3 class="font-semibold text-violet-900">Recommended for you</h3>
        </div>
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            @foreach($recommendations as $rec)
            @php $pack = $rec['pack']; @endphp
            <div class="rounded-xl border border-violet-100 bg-white p-4">
                <p class="text-xs font-medium uppercase text-violet-600">{{ $pack->university?->code }} · {{ $pack->year }}</p>
                <h4 class="mt-1 font-semibold">{{ $pack->subject?->name }}</h4>
                <p class="text-xs text-slate-500">{{ $pack->department?->name ?? $pack->faculty?->name }}</p>
                <p class="mt-2 text-xs text-violet-700">{{ implode(' · ', $rec['reasons']) }}</p>
                @if($hasAccess)
                <a href="{{ route('learn.past.study', $pack) }}" wire:navigate class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Study now</a>
                @else
                <a href="{{ route('learn.billing') }}" class="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white">Subscribe</a>
                @endif
            </div>
            @endforeach
        </div>
    </div>
    @endif

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse($packs as $pack)
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-medium uppercase text-violet-600">
                {{ $pack->university?->code ?? 'General' }} · {{ $pack->effectiveYear() ?? '—' }}
            </p>
            <h3 class="mt-1 text-lg font-semibold">{{ $pack->title }}</h3>
            @if($pack->subject)
            <p class="text-xs text-slate-500">{{ $pack->subject->name }}</p>
            @endif
            <p class="mt-1 text-sm text-slate-500">{{ $pack->department?->name ?? $pack->faculty?->name ?? 'General' }}</p>
            <p class="mt-2 text-sm text-slate-500">{{ $pack->question_count }} questions</p>
            @if($hasAccess)
            <a href="{{ route('learn.past.study', $pack) }}" wire:navigate class="mt-4 inline-block rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">Study now →</a>
            @else
            <a href="{{ route('learn.billing') }}" class="mt-4 inline-block rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-500">Subscribe to unlock</a>
            @endif
        </div>
        @empty
        <p class="col-span-full py-12 text-center text-slate-500">No Post-UTME papers match your filters yet.</p>
        @endforelse
    </div>
</div>
