<div>
    @if(session('status'))
    <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold">Mock exams</h2>
            <p class="text-sm text-slate-500">Schedule, duration, attempts, pass mark, and anti-cheat settings</p>
        </div>
        <button wire:click="create" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">Create exam</button>
    </div>

    <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search exams…" class="mb-4 w-full max-w-md rounded-lg border-slate-300">

    @if($showForm)
    <form wire:submit="save" class="mb-8 space-y-6 rounded-2xl border border-slate-200 bg-white p-6">
        <h3 class="font-semibold">{{ $editingUuid ? 'Edit' : 'New' }} exam</h3>

        @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <p class="font-semibold">Please fix the following:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <div class="grid gap-4 md:grid-cols-2">
            <div class="md:col-span-2">
                <label class="text-sm font-medium">Title</label>
                <input wire:model="title" class="mt-1 w-full rounded-lg border-slate-300" required>
                @error('title')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-sm font-medium">Year</label>
                <input wire:model="year" type="number" min="1990" max="2100" class="mt-1 w-full rounded-lg border-slate-300" placeholder="e.g. 2025 (optional — inferred from title)">
                @error('year')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-sm font-medium">Category</label>
                <select wire:model.live="category_id" class="mt-1 w-full rounded-lg border-slate-300"><option value="">—</option>@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
                @error('category_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            @if($this->isPostUtmeMockCategory())
            <div>
                <label class="text-sm font-medium">University <span class="text-rose-600">*</span></label>
                <select wire:model.live="university_id" class="mt-1 w-full rounded-lg border-slate-300" required>
                    <option value="">Select university</option>
                    @foreach($universities as $u)
                    <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->code }})</option>
                    @endforeach
                </select>
                @error('university_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                <p class="mt-1 text-xs text-slate-500">Required for Post-UTME mock exams so they appear on the correct university past-question page.</p>
            </div>
            <div>
                <label class="text-sm font-medium">Faculty</label>
                <select wire:model.live="faculty_id" class="mt-1 w-full rounded-lg border-slate-300" @disabled($university_id === '')>
                    <option value="">—</option>
                    @foreach($faculties as $f)
                    <option value="{{ $f->id }}">{{ $f->name }}</option>
                    @endforeach
                </select>
                @error('faculty_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-sm font-medium">Department</label>
                <select wire:model="department_id" class="mt-1 w-full rounded-lg border-slate-300" @disabled($faculty_id === '')>
                    <option value="">—</option>
                    @foreach($departments as $d)
                    <option value="{{ $d->id }}">{{ $d->name }}</option>
                    @endforeach
                </select>
                @error('department_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            @endif
            <div>
                <label class="text-sm font-medium">Subject (question pool)</label>
                <select wire:model="subject_id" class="mt-1 w-full rounded-lg border-slate-300"><option value="">—</option>@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
                @error('subject_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div class="md:col-span-2"><label class="text-sm font-medium">Instructions</label><textarea wire:model="instructions" rows="2" class="mt-1 w-full rounded-lg border-slate-300"></textarea></div>
            <div><label class="text-sm font-medium">Start date</label><input wire:model="starts_at" type="datetime-local" class="mt-1 w-full rounded-lg border-slate-300"></div>
            <div><label class="text-sm font-medium">End date</label><input wire:model="ends_at" type="datetime-local" class="mt-1 w-full rounded-lg border-slate-300"></div>
            <div><label class="text-sm font-medium">Duration (minutes)</label><input wire:model="duration_minutes" type="number" class="mt-1 w-full rounded-lg border-slate-300"></div>
            <div><label class="text-sm font-medium">Questions to serve</label><input wire:model="questions_to_serve" type="number" min="1" class="mt-1 w-full rounded-lg border-slate-300" placeholder="All in pool"></div>
            <div><label class="text-sm font-medium">Max attempts</label><input wire:model="max_attempts" type="number" class="mt-1 w-full rounded-lg border-slate-300"></div>
            <div><label class="text-sm font-medium">Retake period (hours)</label><input wire:model="retake_period_hours" type="number" class="mt-1 w-full rounded-lg border-slate-300"></div>
            <div><label class="text-sm font-medium">Pass mark (%)</label><input wire:model="pass_mark" type="number" class="mt-1 w-full rounded-lg border-slate-300"></div>
            <div><label class="text-sm font-medium">Warning limit</label><input wire:model="warning_limit" type="number" class="mt-1 w-full rounded-lg border-slate-300"></div>
        </div>
        <div class="flex flex-wrap gap-4 text-sm">
            <label class="flex items-center gap-2"><input wire:model="auto_submit_on_warnings" type="checkbox"> Auto-submit after warnings</label>
            <label class="flex items-center gap-2"><input wire:model="require_fullscreen" type="checkbox"> Require fullscreen</label>
            <label class="flex items-center gap-2"><input wire:model="shuffle_questions" type="checkbox"> Randomize questions</label>
            <label class="flex items-center gap-2"><input wire:model="shuffle_options" type="checkbox"> Randomize options</label>
            <label class="flex items-center gap-2"><input wire:model="is_published" type="checkbox"> Published</label>
            <label class="flex items-center gap-2"><input wire:model="requires_entitlement" type="checkbox"> Requires payment</label>
        </div>
        <div class="flex gap-2">
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">
                <span wire:loading.remove wire:target="save">Save exam</span>
                <span wire:loading wire:target="save">Saving…</span>
            </button>
            <button type="button" wire:click="$set('showForm', false)" class="rounded-lg border px-4 py-2 text-sm">Cancel</button>
        </div>
    </form>
    @endif

    <x-portal.datatable :paging="false" :search="false">
            <thead class="bg-slate-50"><tr>
                <th class="px-4 py-3 text-left">Exam</th><th class="px-4 py-3 text-left">Category</th><th class="px-4 py-3 text-left">Duration</th><th class="px-4 py-3 text-left">Questions</th><th class="px-4 py-3 text-left">Status</th><th class="px-4 py-3"></th>
            </tr></thead>
            <tbody class="divide-y">
                @forelse($packs as $pack)
                <tr>
                    <td class="px-4 py-3"><p class="font-medium">{{ $pack->title }}</p><p class="text-xs text-slate-500">{{ $pack->subject?->name }}</p></td>
                    <td class="px-4 py-3">{{ $pack->category?->name ?? '—' }}</td>
                    <td class="px-4 py-3">{{ $pack->duration_minutes }} min</td>
                    <td class="px-4 py-3">{{ $pack->questions_to_serve ?: $pack->question_count }}</td>
                    <td class="px-4 py-3">{{ $pack->is_published ? 'Published' : 'Draft' }}</td>
                    <td class="px-4 py-3 text-right">
                        <button wire:click="edit('{{ $pack->uuid }}')" class="text-emerald-600 hover:underline">Edit</button>
                        <button wire:click="delete('{{ $pack->uuid }}')" wire:confirm="Delete?" class="ml-3 text-rose-600 hover:underline">Delete</button>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No exams yet.</td></tr>
                @endforelse
            </tbody>
    </x-portal.datatable>
    <div class="mt-4">{{ $packs->links() }}</div>
</div>
