<div>
    @if($mode === 'list')
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold">Assignments</h2>
            <p class="text-sm text-slate-500">Create and manage homework for your classes</p>
        </div>
        @if($teacher)
        <button wire:click="openCreate" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">New assignment</button>
        @endif
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        @forelse($assignments as $hw)
        <article class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-start justify-between gap-2">
                <h3 class="font-semibold">{{ $hw->title }}</h3>
                <span class="shrink-0 rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-medium text-indigo-800 dark:bg-indigo-950 dark:text-indigo-200">
                    {{ $hw->submission_count ?? 0 }} submitted
                </span>
            </div>
            <p class="mt-1 text-xs text-slate-500">{{ $hw->section?->schoolClass?->name }} — {{ $hw->section?->name }} · {{ $hw->subject?->name }}</p>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">{{ Str::limit($hw->description, 120) }}</p>
            <p class="mt-2 text-sm font-medium text-indigo-600">Due {{ $hw->due_date->format('M j, Y') }} · Max {{ $hw->max_score }} pts</p>
            <div class="mt-4 flex flex-wrap gap-2">
                <button wire:click="openView('{{ $hw->uuid }}')" class="rounded-lg border border-indigo-200 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-50 dark:border-indigo-800 dark:text-indigo-300 dark:hover:bg-indigo-950">View submissions</button>
                <button wire:click="openEdit('{{ $hw->uuid }}')" class="rounded-lg border px-3 py-1.5 text-xs font-semibold hover:bg-slate-50 dark:border-slate-600 dark:hover:bg-slate-800">Edit</button>
                <button wire:click="delete('{{ $hw->uuid }}')" wire:confirm="Delete this assignment and all submissions?" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-rose-600 hover:underline">Delete</button>
            </div>
        </article>
        @empty
        <p class="col-span-full py-8 text-center text-slate-500">No assignments yet.</p>
        @endforelse
    </div>

    @elseif($mode === 'form')
    <div class="mb-4">
        <button type="button" wire:click="backToList" class="text-sm text-indigo-600 hover:underline dark:text-indigo-400">← Back to assignments</button>
    </div>
    <form wire:submit="save" class="rounded-2xl border border-indigo-200 bg-indigo-50/40 p-5 dark:border-indigo-900 dark:bg-indigo-950/30">
        <h3 class="mb-4 font-semibold">{{ $editingUuid ? 'Edit assignment' : 'New assignment' }}</h3>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="text-sm font-medium">Class arm</label>
                <select wire:model.live="section_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    <option value="">Select…</option>
                    @foreach($sections as $section)
                    <option value="{{ $section->id }}">{{ $section->schoolClass?->name }} — {{ $section->name }}</option>
                    @endforeach
                </select>
                @error('section_id')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-sm font-medium">Subject</label>
                <select wire:model.live="subject_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800" @disabled(! $section_id)>
                    <option value="">Select…</option>
                    @foreach($subjects as $subject)
                    <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                    @endforeach
                </select>
                @error('subject_id')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label class="text-sm font-medium">Title</label>
                <input wire:model.live="title" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                @error('title')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label class="text-sm font-medium">Description</label>
                <textarea wire:model.live="description" rows="3" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></textarea>
            </div>
            <div>
                <label class="text-sm font-medium">Due date</label>
                <input wire:model.live="due_date" type="date" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                @error('due_date')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-sm font-medium">Maximum score</label>
                <input wire:model.live="max_score" type="number" min="1" max="1000" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                @error('max_score')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div class="flex items-end sm:col-span-2">
                <label class="flex items-center gap-2 text-sm">
                    <input wire:model.live="is_published" type="checkbox" class="rounded border-slate-300">
                    Visible to students & parents
                </label>
            </div>
        </div>
        <div class="mt-4 flex gap-2">
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-60">
                <span wire:loading.remove wire:target="save">Save</span>
                <span wire:loading wire:target="save">Saving…</span>
            </button>
            <button type="button" wire:click="backToList" class="rounded-lg border px-4 py-2 text-sm dark:border-slate-600">Cancel</button>
        </div>
    </form>

    @elseif($mode === 'view' && $viewHomework)
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <button type="button" wire:click="backToList" class="text-sm text-indigo-600 hover:underline dark:text-indigo-400">← Back to assignments</button>
            <h2 class="mt-2 text-2xl font-bold">{{ $viewHomework->title }}</h2>
            <p class="text-sm text-slate-500">
                {{ $viewHomework->section?->schoolClass?->name }} — {{ $viewHomework->section?->name }}
                · {{ $viewHomework->subject?->name }}
                · Due {{ $viewHomework->due_date->format('M j, Y') }}
                · Max score {{ $viewHomework->max_score }}
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button
                wire:click="exportSubmissions('{{ $viewHomework->uuid }}')"
                class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800"
            >
                Export submissions (CSV)
            </button>
            <button wire:click="openEdit('{{ $viewHomework->uuid }}')" class="rounded-lg border px-4 py-2 text-sm font-semibold dark:border-slate-600">Edit assignment</button>
        </div>
    </div>

    @if($viewHomework->description)
    <p class="mb-4 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm dark:border-slate-800 dark:bg-slate-900">{{ $viewHomework->description }}</p>
    @endif

    <div class="mb-3 flex items-center justify-between">
        <h3 class="font-semibold">Student submissions ({{ $viewSubmissions->count() }})</h3>
        <span wire:loading wire:target="autoSaveScore" class="text-xs text-slate-500">Saving…</span>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <table class="min-w-full text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-left text-xs uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-950">
                <tr>
                    <th class="px-4 py-3">Student</th>
                    <th class="px-4 py-3">Admission no.</th>
                    <th class="px-4 py-3">Submitted</th>
                    <th class="px-4 py-3 min-w-[200px]">Answer</th>
                    <th class="px-4 py-3 w-28">Score</th>
                    <th class="px-4 py-3 min-w-[160px]">Feedback</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($viewSubmissions as $submission)
                <tr wire:key="sub-{{ $submission->uuid }}">
                    <td class="px-4 py-3 font-medium">{{ $submission->student?->fullName() }}</td>
                    <td class="px-4 py-3 text-slate-500">{{ $submission->student?->admission_number ?? '—' }}</td>
                    <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ $submission->submitted_at?->format('M j, Y H:i') }}</td>
                    <td class="px-4 py-3 text-slate-600 dark:text-slate-400">
                        <p class="max-w-xs whitespace-pre-wrap">{{ Str::limit($submission->content, 200) }}</p>
                    </td>
                    <td class="px-4 py-3">
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            max="{{ $viewHomework->max_score }}"
                            wire:model="scores.{{ $submission->uuid }}.score"
                            wire:blur="autoSaveScore('{{ $submission->uuid }}')"
                            placeholder="—"
                            class="w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800"
                        >
                    </td>
                    <td class="px-4 py-3">
                        <textarea
                            rows="2"
                            wire:model="scores.{{ $submission->uuid }}.feedback"
                            wire:blur="autoSaveScore('{{ $submission->uuid }}')"
                            placeholder="Optional feedback"
                            class="w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800"
                        ></textarea>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-4 py-10 text-center text-slate-500">No students have submitted this assignment yet.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="mt-2 text-xs text-slate-500">Scores and feedback auto-save when you leave each field (blur). Export includes submission dates for all students who attempted.</p>
    @endif
</div>
