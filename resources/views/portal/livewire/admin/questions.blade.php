<div>
    @if(session('status'))
    <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if(session('import_errors'))
    <div class="mb-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900">
        @foreach(session('import_errors') as $err)<p>{{ $err }}</p>@endforeach
    </div>
    @endif

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold">Question bank</h2>
            <p class="text-sm text-slate-500">MCQ with options A–D, explanations, images, formulas (MathJax), bulk import</p>
        </div>
        <div class="flex gap-2">
            <button wire:click="$set('showImport', true)" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium">Bulk upload</button>
            <button wire:click="create" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Add question</button>
        </div>
    </div>

    <div class="mb-4 flex flex-wrap gap-3">
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search questions…" class="rounded-lg border-slate-300">
        <select wire:model.live="filter_subject_id" class="rounded-lg border-slate-300"><option value="">All subjects</option>@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
    </div>

    @if($showImport)
    <form wire:submit="import" class="mb-8 rounded-2xl border border-slate-200 bg-white p-6">
        <h3 class="mb-4 font-semibold">Bulk import (.json or .xlsx)</h3>
        <p class="mb-4 text-sm text-slate-500">Columns: question, option_a, option_b, option_c, option_d, correct_answer, explanation, difficulty, question_type, marks</p>
        <div class="grid gap-4 md:grid-cols-2">
            <div><label class="text-sm font-medium">Subject</label><select wire:model="import_subject_id" class="mt-1 w-full rounded-lg border-slate-300" required><option value="">Select subject</option>@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
            <div><label class="text-sm font-medium">File</label><input wire:model="importFile" type="file" accept=".json,.xlsx,.xls" class="mt-1 w-full text-sm"></div>
        </div>
        <div class="mt-4 flex gap-2">
            <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white" wire:loading.attr="disabled">Import</button>
            <button type="button" wire:click="$set('showImport', false)" class="rounded-lg border px-4 py-2 text-sm">Cancel</button>
        </div>
    </form>
    @endif

    @if($showForm)
    <form wire:submit="save" class="mb-8 rounded-2xl border border-slate-200 bg-white p-6">
        <h3 class="mb-4 font-semibold">{{ $editingUuid ? 'Edit' : 'New' }} question</h3>
        <div class="grid gap-4 md:grid-cols-2">
            <div><label class="text-sm font-medium">Subject</label><select wire:model="subject_id" class="mt-1 w-full rounded-lg border-slate-300" required><option value="">Select</option>@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
            <div><label class="text-sm font-medium">Type</label><select wire:model="question_type" class="mt-1 w-full rounded-lg border-slate-300">@foreach($questionTypes as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach</select></div>
            <div><label class="text-sm font-medium">Difficulty</label><select wire:model="difficulty" class="mt-1 w-full rounded-lg border-slate-300">@foreach($difficulties as $d)<option value="{{ $d->value }}">{{ $d->label() }}</option>@endforeach</select></div>
            <div><label class="text-sm font-medium">Marks</label><input wire:model="marks" type="number" class="mt-1 w-full rounded-lg border-slate-300"></div>
            <div class="md:col-span-2"><label class="text-sm font-medium">Question (use $...$ for inline math)</label><textarea wire:model="body" rows="3" class="mt-1 w-full rounded-lg border-slate-300" required></textarea></div>
            <div class="md:col-span-2"><label class="text-sm font-medium">Image</label><input wire:model="image" type="file" accept="image/*" class="mt-1 w-full text-sm"></div>
            <div><label class="text-sm font-medium">Option A</label><textarea wire:model="option_a" rows="2" class="mt-1 w-full rounded-lg border-slate-300"></textarea></div>
            <div><label class="text-sm font-medium">Option B</label><textarea wire:model="option_b" rows="2" class="mt-1 w-full rounded-lg border-slate-300"></textarea></div>
            <div><label class="text-sm font-medium">Option C</label><textarea wire:model="option_c" rows="2" class="mt-1 w-full rounded-lg border-slate-300"></textarea></div>
            <div><label class="text-sm font-medium">Option D</label><textarea wire:model="option_d" rows="2" class="mt-1 w-full rounded-lg border-slate-300"></textarea></div>
            <div><label class="text-sm font-medium">Correct answer</label><select wire:model="correct_label" class="mt-1 w-full rounded-lg border-slate-300"><option value="A">A</option><option value="B">B</option><option value="C">C</option><option value="D">D</option></select></div>
            <div class="md:col-span-2"><label class="text-sm font-medium">Explanation</label><textarea wire:model="explanation" rows="2" class="mt-1 w-full rounded-lg border-slate-300"></textarea></div>
        </div>
        <div class="mt-4 flex gap-2">
            <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Save</button>
            <button type="button" wire:click="$set('showForm', false)" class="rounded-lg border px-4 py-2 text-sm">Cancel</button>
        </div>
    </form>
    @endif

    <div class="space-y-3">
        @forelse($questions as $q)
        <div class="rounded-2xl border border-slate-200 bg-white p-4">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs">{{ $q->subject?->name }} · {{ $q->difficulty->label() }}</span>
                    <p class="mt-2 text-sm">{{ Str::limit(strip_tags($q->body), 180) }}</p>
                </div>
                <div class="shrink-0">
                    <button wire:click="edit('{{ $q->uuid }}')" class="text-emerald-600 hover:underline">Edit</button>
                    <button wire:click="delete('{{ $q->uuid }}')" wire:confirm="Delete?" class="ml-3 text-rose-600 hover:underline">Delete</button>
                </div>
            </div>
        </div>
        @empty
        <p class="py-8 text-center text-slate-500">No questions yet.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $questions->links() }}</div>
</div>
