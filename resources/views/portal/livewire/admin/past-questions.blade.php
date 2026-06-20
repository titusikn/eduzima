<div>
    @if(session('status'))
    <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if(session('error'))
    <div class="mb-4 rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
    @endif

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold">Past questions</h2>
            <p class="text-sm text-slate-500">Manage JAMB, Post-UTME, and Scholarship past questions by year and subject</p>
        </div>
        @if($subject_id)
        <div class="flex gap-2">
            <button wire:click="$set('showImport', true)" class="rounded-lg border px-4 py-2 text-sm">Bulk import</button>
            <div class="relative" x-data="{ open: false }">
                <button type="button" @click="open = !open" @click.outside="open = false" class="flex items-center gap-1 rounded-lg border px-4 py-2 text-sm">
                    Export
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                </button>
                <div x-show="open" x-cloak @click="open = false" class="absolute right-0 z-10 mt-1 w-40 rounded-lg border border-slate-200 bg-white py-1 shadow-lg">
                    <button type="button" wire:click="export('xlsx')" class="block w-full px-4 py-2 text-left text-sm hover:bg-slate-50">Excel (.xlsx)</button>
                    <button type="button" wire:click="export('json')" class="block w-full px-4 py-2 text-left text-sm hover:bg-slate-50">JSON (.json)</button>
                </div>
            </div>
            <button wire:click="create" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Add question</button>
        </div>
        @endif
    </div>

    <div class="mb-4 flex flex-wrap gap-2">
        @foreach($examTypes as $type)
        <button wire:click="$set('examType', '{{ $type->value }}')"
                class="rounded-full px-4 py-1.5 text-sm font-medium {{ $examType === $type->value ? 'bg-emerald-600 text-white' : 'bg-white border border-slate-200' }}">
            {{ $type->label() }}
        </button>
        @endforeach
    </div>

    <div class="mb-4 flex flex-wrap gap-3">
        <select wire:model.live="year" class="rounded-lg border-slate-300">
            @foreach($years as $y)
            <option value="{{ $y }}">{{ $examTypeLabel }} {{ $y }}</option>
            @endforeach
        </select>
        <select wire:model.live="subject_id" class="rounded-lg border-slate-300">
            <option value="">Select subject</option>
            @foreach($subjects as $s)
            <option value="{{ $s->id }}">{{ $s->name }}</option>
            @endforeach
        </select>
        @if($subject_id)
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search…" class="rounded-lg border-slate-300">
        @endif
    </div>

    @if($showImport && $subject_id)
    <form wire:submit="import" class="mb-8 rounded-2xl border bg-white p-6">
        <h3 class="mb-4 font-semibold">Import for {{ $examTypeLabel }} {{ $year }} — {{ $subjects->firstWhere('id', $subject_id)?->name }}</h3>
        <input wire:model="importFile" type="file" accept=".json,.xlsx,.xls" class="text-sm">
        <div class="mt-4 flex gap-2">
            <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm text-white">Import</button>
            <button type="button" wire:click="$set('showImport', false)" class="rounded-lg border px-4 py-2 text-sm">Cancel</button>
        </div>
    </form>
    @endif

    @if($showForm && $subject_id)
    <form wire:submit="save" class="mb-8 rounded-2xl border bg-white p-6">
        <h3 class="mb-4 font-semibold">{{ $editingUuid ? 'Edit' : 'New' }} question — {{ $examTypeLabel }} {{ $year }}</h3>
        <div class="grid gap-4">
            <div><label class="text-sm font-medium">Question</label><textarea wire:model="body" rows="3" class="mt-1 w-full rounded-lg border-slate-300" required></textarea></div>
            <div class="grid gap-4 md:grid-cols-2">
                <div><label class="text-sm font-medium">Option A</label><textarea wire:model="option_a" rows="2" class="mt-1 w-full rounded-lg border-slate-300"></textarea></div>
                <div><label class="text-sm font-medium">Option B</label><textarea wire:model="option_b" rows="2" class="mt-1 w-full rounded-lg border-slate-300"></textarea></div>
                <div><label class="text-sm font-medium">Option C</label><textarea wire:model="option_c" rows="2" class="mt-1 w-full rounded-lg border-slate-300"></textarea></div>
                <div><label class="text-sm font-medium">Option D</label><textarea wire:model="option_d" rows="2" class="mt-1 w-full rounded-lg border-slate-300"></textarea></div>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <div><label class="text-sm font-medium">Correct answer</label><select wire:model="correct_label" class="mt-1 w-full rounded-lg border-slate-300"><option value="A">A</option><option value="B">B</option><option value="C">C</option><option value="D">D</option></select></div>
                <div><label class="text-sm font-medium">Difficulty</label><select wire:model="difficulty" class="mt-1 w-full rounded-lg border-slate-300">@foreach($difficulties as $d)<option value="{{ $d->value }}">{{ $d->label() }}</option>@endforeach</select></div>
            </div>
            <div><label class="text-sm font-medium">Explanation</label><textarea wire:model="explanation" rows="2" class="mt-1 w-full rounded-lg border-slate-300"></textarea></div>
        </div>
        <div class="mt-4 flex gap-2">
            <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm text-white">Save</button>
            <button type="button" wire:click="$set('showForm', false)" class="rounded-lg border px-4 py-2 text-sm">Cancel</button>
        </div>
    </form>
    @endif

    @if(!$subject_id)
    <p class="py-12 text-center text-slate-500">Select a year and subject to manage past questions.</p>
    @elseif($questions)
    <div class="space-y-3">
        @forelse($questions as $q)
        <div class="rounded-2xl border bg-white p-4">
            <p class="text-sm">{{ Str::limit(strip_tags($q->body), 200) }}</p>
            <p class="mt-2 text-xs text-slate-500">Correct: {{ $q->options->firstWhere('is_correct', true)?->label ?? '—' }}</p>
            <div class="mt-2">
                <button wire:click="edit('{{ $q->uuid }}')" class="text-sm text-emerald-600 hover:underline">Edit</button>
                <button wire:click="delete('{{ $q->uuid }}')" wire:confirm="Delete?" class="ml-3 text-sm text-rose-600 hover:underline">Delete</button>
            </div>
        </div>
        @empty
        <p class="py-8 text-center text-slate-500">No questions for {{ $examTypeLabel }} {{ $year }} yet.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $questions->links() }}</div>
    @endif
</div>
