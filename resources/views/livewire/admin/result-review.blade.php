<div>
    <a href="{{ \App\Support\ResultRoutes::route('index') }}" class="text-sm text-indigo-600 hover:underline">← Results</a>
    <div class="mt-2 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold">{{ $batch->title }}</h2>
            <p class="text-sm text-slate-500">{{ $batch->section?->schoolClass?->name }} — {{ $batch->section?->name }} · {{ $batch->academicTerm?->name }}</p>
        </div>
        <span class="rounded-full px-3 py-1 text-sm font-medium bg-{{ $batch->status->color() }}-100">{{ $batch->status->label() }}</span>
    </div>

    <div class="mt-6 flex flex-wrap gap-3">
        <a href="{{ \App\Support\ResultRoutes::scores($batch) }}" class="rounded-lg border px-3 py-2 text-sm">Score entry</a>
        <a href="{{ \App\Support\ResultRoutes::broadsheet($batch) }}" class="rounded-lg border px-3 py-2 text-sm">Broadsheet</a>
        <a href="{{ \App\Support\ResultRoutes::analytics($batch) }}" class="rounded-lg border px-3 py-2 text-sm">Analytics</a>
    </div>

    @if($canApprove || $canManage)
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-semibold">Approval workflow</h3>

            @if($canManage)
            <div class="mt-4 rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                <h4 class="text-sm font-semibold text-slate-800 dark:text-slate-200">Publication</h4>
                @if($canPublish)
                <p class="mt-1 text-xs text-slate-500">Not published — parents and students cannot see this result yet.</p>
                @if($batch->isLockedPendingPublish())
                <p class="mt-2 text-xs text-indigo-700 dark:text-indigo-300">Scores are locked and ready to release.</p>
                @elseif($batch->status->value === 'draft')
                <p class="mt-2 text-xs text-amber-700 dark:text-amber-300">Still in draft — you can publish directly or run the normal submit → approve flow first.</p>
                @endif
                <button wire:click="publish" wire:confirm="Publish this result for parents and students?" class="mt-3 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Publish result</button>
                @else
                <p class="mt-1 text-xs text-emerald-700 dark:text-emerald-300">Published — visible on parent and student portals.</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <button wire:click="revokePublish" wire:confirm="Revoke publication? Parents and students will no longer see this result." class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-800 hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-950 dark:text-rose-200">Revoke publish</button>
                </div>
                <div class="mt-4 flex flex-wrap items-center justify-between gap-4 border-t border-slate-200 pt-4 dark:border-slate-700">
                    <div>
                        <p class="text-sm font-medium">Lock result</p>
                        <p class="text-xs text-slate-500">Freeze score edits while keeping the result published.</p>
                    </div>
                    <button type="button"
                            wire:click="toggleLock"
                            role="switch"
                            aria-checked="{{ $batch->is_locked ? 'true' : 'false' }}"
                            class="relative inline-flex h-7 w-12 shrink-0 rounded-full transition {{ $batch->is_locked ? 'bg-indigo-600' : 'bg-slate-300 dark:bg-slate-600' }}">
                        <span class="inline-block h-5 w-5 translate-y-1 rounded-full bg-white shadow transition {{ $batch->is_locked ? 'translate-x-6' : 'translate-x-1' }}"></span>
                    </button>
                </div>
                @endif
            </div>
            @endif

            @if($canApprove && ($canPrincipalApprove || $isInternallyApproved))
            <div class="mt-4 rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h4 class="text-sm font-semibold text-slate-800 dark:text-slate-200">Principal approval</h4>
                        <p class="mt-1 text-xs text-slate-500">
                            @if($isInternallyApproved)
                                Approved internally{{ $batch->approver ? ' by '.$batch->approver->name : '' }}{{ $batch->approved_at ? ' · '.$batch->approved_at->format('M d, Y') : '' }}.
                                @if($batch->is_published)
                                <span class="block text-amber-700 dark:text-amber-300">Turning off will revoke publish first, then withdraw approval.</span>
                                @endif
                            @else
                                Awaiting principal approval after teacher submission.
                            @endif
                        </p>
                    </div>
                    <button type="button"
                            wire:click="toggleApproval"
                            wire:confirm="{{ $isInternallyApproved
                                ? ($batch->is_published
                                    ? 'Revoke publication and withdraw principal approval? Parents will lose access and the result returns to submitted status.'
                                    : 'Withdraw principal approval? The result will return to submitted status.')
                                : 'Grant principal approval for this result?' }}"
                            role="switch"
                            aria-checked="{{ $isInternallyApproved ? 'true' : 'false' }}"
                            class="relative inline-flex h-7 w-12 shrink-0 rounded-full transition {{ $isInternallyApproved ? 'bg-emerald-600' : 'bg-slate-300 dark:bg-slate-600' }}">
                        <span class="inline-block h-5 w-5 translate-y-1 rounded-full bg-white shadow transition {{ $isInternallyApproved ? 'translate-x-6' : 'translate-x-1' }}"></span>
                    </button>
                </div>
                @if($canPrincipalApprove)
                <label class="mt-3 flex items-center gap-2 text-sm"><input type="checkbox" wire:model="lock_on_approve" class="rounded"> Lock scores when approving (until published)</label>
                <button wire:click="reject" wire:confirm="Return this result to draft for score corrections?" class="mt-3 rounded-lg border border-amber-300 px-3 py-1.5 text-xs font-medium text-amber-800 hover:bg-amber-50">Return to draft</button>
                @endif
            </div>
            @endif

            @if($canManage && !$batch->is_published && !$batch->isLockedPendingPublish() && in_array($batch->status->value, ['approved', 'draft', 'submitted']))
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <span class="text-sm text-slate-600">Prevent score edits:</span>
                <button type="button"
                        wire:click="toggleLock"
                        role="switch"
                        aria-checked="{{ $batch->is_locked ? 'true' : 'false' }}"
                        class="relative inline-flex h-7 w-12 shrink-0 rounded-full transition {{ $batch->is_locked ? 'bg-indigo-600' : 'bg-slate-300 dark:bg-slate-600' }}">
                    <span class="inline-block h-5 w-5 translate-y-1 rounded-full bg-white shadow transition {{ $batch->is_locked ? 'translate-x-6' : 'translate-x-1' }}"></span>
                </button>
                <span class="text-xs text-slate-500">{{ $batch->is_locked ? 'Locked' : 'Unlocked' }}</span>
            </div>
            @endif

            <textarea wire:model="workflow_comment" rows="2" class="mt-4 w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800" placeholder="Workflow comment…"></textarea>
            <button wire:click="addComment" class="mt-2 text-sm text-indigo-600 hover:underline">Add internal note</button>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-semibold">Audit trail</h3>
            <ul class="mt-3 max-h-64 space-y-2 overflow-y-auto text-sm">
                @forelse($batch->comments as $c)
                <li class="rounded-lg bg-slate-50 p-2 dark:bg-slate-800">{{ $c->body }}<span class="mt-1 block text-xs text-slate-400">{{ $c->author?->name }} · {{ $c->created_at->diffForHumans() }}</span></li>
                @empty
                <li class="text-slate-500">No comments.</li>
                @endforelse
            </ul>
        </div>
    </div>
    @endif

    @if($summaries->isNotEmpty())
    <div class="mt-8 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h3 class="font-semibold">Student result comments</h3>
            <button wire:click="saveStudentComments" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Save comments</button>
        </div>
        <div class="mt-4 max-h-96 space-y-4 overflow-y-auto">
            @foreach($summaries as $summary)
            <div class="rounded-lg border border-slate-100 p-3 dark:border-slate-800">
                <p class="text-sm font-medium">{{ $summary->student?->fullName() }} <span class="text-slate-400">(#{{ $summary->position }})</span></p>
                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                    <textarea wire:model="studentComments.{{ $summary->student_id }}.teacher" rows="2" class="w-full rounded-lg border-slate-300 text-xs dark:bg-slate-800" placeholder="Teacher comment…"></textarea>
                    <textarea wire:model="studentComments.{{ $summary->student_id }}.principal" rows="2" class="w-full rounded-lg border-slate-300 text-xs dark:bg-slate-800" placeholder="Principal comment…"></textarea>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif
</div>
