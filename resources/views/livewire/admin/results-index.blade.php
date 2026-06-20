<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold">Result Management</h2>
            <p class="text-sm text-slate-500">CA & exam entry, grading, approval, broadsheet & analytics</p>
        </div>
        @if($canManage || $canEnter)
        <button wire:click="openCreate" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">New result sheet</button>
        @endif
    </div>

    @if($showCreate)
    <form wire:submit="createBatch" class="mb-6 rounded-2xl border border-indigo-200 bg-indigo-50/40 p-6 dark:border-indigo-900 dark:bg-indigo-950/30">
        <h3 class="font-semibold">Create result sheet</h3>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><label class="text-sm font-medium">Title *</label><input wire:model="title" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800" placeholder="First Term 2025/2026"></div>
            <div><label class="text-sm font-medium">Classes / Arms *</label>
                <select wire:model="section_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    <option value="">Select class / arm</option>@foreach($sections as $s)<option value="{{ $s->id }}">{{ $s->schoolClass?->name }} — {{ $s->name }}</option>@endforeach
                </select></div>
            <div><label class="text-sm font-medium">Term *</label>
                <select wire:model="academic_term_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    <option value="">Select</option>@foreach($terms as $t)<option value="{{ $t->id }}">{{ $t->name }} ({{ $t->academicYear?->name }})</option>@endforeach
                </select></div>
            <div><label class="text-sm font-medium">CA max</label><input wire:model="ca_max" type="number" min="1" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            <div><label class="text-sm font-medium">Exam max</label><input wire:model="exam_max" type="number" min="1" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
        </div>
        <div class="mt-4 flex gap-3">
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Create & enter scores</button>
            <button type="button" wire:click="cancelForm" class="text-sm text-slate-600">Cancel</button>
        </div>
    </form>
    @endif

    @if($showEdit)
    <form wire:submit="updateBatch" class="mb-6 rounded-2xl border border-amber-200 bg-amber-50/40 p-6 dark:border-amber-900 dark:bg-amber-950/30">
        <h3 class="font-semibold">Edit result sheet</h3>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><label class="text-sm font-medium">Title *</label><input wire:model="title" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800" placeholder="First Term 2025/2026"></div>
            <div><label class="text-sm font-medium">Classes / Arms *</label>
                <select wire:model="section_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    <option value="">Select class / arm</option>@foreach($sections as $s)<option value="{{ $s->id }}">{{ $s->schoolClass?->name }} — {{ $s->name }}</option>@endforeach
                </select></div>
            <div><label class="text-sm font-medium">Term *</label>
                <select wire:model="academic_term_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    <option value="">Select</option>@foreach($terms as $t)<option value="{{ $t->id }}">{{ $t->name }} ({{ $t->academicYear?->name }})</option>@endforeach
                </select></div>
            <div><label class="text-sm font-medium">CA max</label><input wire:model="ca_max" type="number" min="1" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            <div><label class="text-sm font-medium">Exam max</label><input wire:model="exam_max" type="number" min="1" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
        </div>
        <div class="mt-4 flex gap-3">
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Save changes</button>
            <button type="button" wire:click="cancelForm" class="text-sm text-slate-600">Cancel</button>
        </div>
    </form>
    @endif

    <div class="mb-4 flex flex-wrap gap-3">
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search sheets…" class="rounded-lg border-slate-300 dark:bg-slate-800 sm:w-64">
        <select wire:model.live="statusFilter" class="rounded-lg border-slate-300 dark:bg-slate-800 text-sm">
            <option value="">All statuses</option>
            @foreach(App\Enums\ResultBatchStatus::cases() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
        </select>
    </div>

    @if(count($selected) > 0 && ($canManage || $canApprove))
    <div class="mb-4 flex flex-wrap items-center gap-2 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3 dark:border-indigo-900 dark:bg-indigo-950/40">
        <span class="text-sm font-medium text-indigo-900 dark:text-indigo-200">{{ count($selected) }} selected</span>
        @if($canManage)
        @if($selectionSummary['allPublishable'])
        <button wire:click="bulkPublish" wire:confirm="Publish selected results for parents and students?" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white">Publish</button>
        @elseif($selectionSummary['allReturnToDraftEligible'])
        <button wire:click="bulkReturnToDraft" wire:confirm="Return selected results to draft?" class="rounded-lg border border-amber-300 px-3 py-1.5 text-xs font-medium text-amber-800">Return to draft</button>
        @endif
        <button wire:click="bulkLock" class="rounded-lg border border-indigo-300 bg-white px-3 py-1.5 text-xs font-medium text-indigo-800 dark:bg-slate-900">Lock</button>
        <button wire:click="bulkUnlock" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium dark:bg-slate-900">Unlock</button>
        @endif
        @if($canApprove)
        <button wire:click="bulkApprove" wire:confirm="Approve selected submitted results?" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Approve</button>
        @endif
        <button type="button" wire:click="$set('selected', [])" class="ml-auto text-xs text-slate-600 hover:underline">Clear</button>
    </div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800">
                    <tr>
                        @if($canManage || $canApprove)
                        <th class="w-10 px-3 py-3">
                            <input type="checkbox" wire:model.live="selectPage" class="rounded border-slate-300" title="Select all on this page">
                        </th>
                        @endif
                        <th class="px-4 py-3 text-left font-semibold">Title</th>
                        <th class="px-4 py-3 text-left">Classes / Arms</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                    @forelse($batches as $batch)
                    <tr wire:key="batch-{{ $batch->uuid }}">
                        @if($canManage || $canApprove)
                        <td class="px-3 py-3">
                            <input type="checkbox" wire:model.live="selected" value="{{ $batch->uuid }}" class="rounded border-slate-300">
                        </td>
                        @endif
                        <td class="px-4 py-3 font-medium">{{ $batch->title }}</td>
                        <td class="px-4 py-3">{{ $batch->section?->schoolClass?->name }} — {{ $batch->section?->name }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2 py-0.5 text-xs font-medium bg-{{ $batch->status->color() }}-100 text-{{ $batch->status->color() }}-800">{{ $batch->status->label() }}</span>
                            @if($batch->isLockedPendingPublish())<span class="ml-1 text-xs text-rose-600">Locked</span>@endif
                            @if($batch->is_published && $batch->is_locked)<span class="ml-1 text-xs text-amber-600">Scores locked</span>@endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @if($batch->isEditable() && $canEnter)
                            <a href="{{ \App\Support\ResultRoutes::scores($batch) }}" class="text-indigo-600 hover:underline">Scores</a>
                            @endif
                            @if($canEditSheet && $batch->status->value === 'draft')
                            <button type="button" wire:click="openEdit('{{ $batch->uuid }}')" class="ml-2 text-amber-700 hover:underline">Edit</button>
                            @endif
                            <a href="{{ \App\Support\ResultRoutes::review($batch) }}" class="ml-2 text-slate-600 hover:underline">Review</a>
                            <a href="{{ \App\Support\ResultRoutes::broadsheet($batch) }}" class="ml-2 text-slate-600 hover:underline">Broadsheet</a>
                            <a href="{{ \App\Support\ResultRoutes::analytics($batch) }}" class="ml-2 text-slate-600 hover:underline">Analytics</a>
                            @if($canManage && $batch->canPublishFromIndex())
                            <button type="button" wire:click="publish('{{ $batch->uuid }}')" wire:confirm="Publish this result for parents and students?" class="ml-2 text-indigo-600 hover:underline">Publish</button>
                            @elseif(($canManage || $canApprove) && $batch->canReturnToDraftFromIndex())
                            <button type="button" wire:click="returnToDraft('{{ $batch->uuid }}')" wire:confirm="Return this result to draft for score corrections?" class="ml-2 text-amber-700 hover:underline">Return to draft</button>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="{{ ($canManage || $canApprove) ? 5 : 4 }}" class="px-4 py-8 text-center text-slate-500">No result sheets yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($batches, 'links'))<div class="border-t px-4 py-3">{{ $batches->links() }}</div>@endif
    </div>
</div>
