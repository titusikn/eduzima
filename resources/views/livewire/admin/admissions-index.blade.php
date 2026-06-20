<div>
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold">Admissions</h2>
            <p class="text-sm text-slate-500">Review applications, workflow, and offer letters</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('admin.admissions.settings') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50 dark:border-slate-600 dark:hover:bg-slate-800">Settings</a>
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search applications..."
                   class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800 sm:w-64">
            <select wire:model.live="statusFilter" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                <option value="">All statuses</option>
                @foreach(App\Enums\AdmissionStatus::cases() as $status)
                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
    </div>

    @if($canManage && count($selected) > 0)
    <div class="mb-4 space-y-3 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3 dark:border-indigo-900 dark:bg-indigo-950/40">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-sm font-medium text-indigo-900 dark:text-indigo-200">{{ count($selected) }} selected</span>
            <button wire:click="bulkMarkUnderReview" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium dark:bg-slate-900">Mark under review</button>
            <button wire:click="bulkApprove" wire:confirm="Approve selected applications and enroll students where applicable?" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Approve</button>
            <button type="button" wire:click="$set('selected', [])" class="ml-auto text-xs text-slate-600 hover:underline">Clear</button>
        </div>
        <div class="flex flex-wrap items-end gap-2 border-t border-indigo-200/80 pt-3 dark:border-indigo-800">
            <div class="min-w-[200px] flex-1">
                <label class="text-xs font-medium text-slate-600 dark:text-slate-400">Rejection reason (for bulk reject)</label>
                <input wire:model="bulkRejectionReason" type="text" placeholder="Required when rejecting…"
                       class="mt-1 w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800">
                @error('bulkRejectionReason')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <button wire:click="bulkReject" wire:confirm="Reject selected applications?" class="rounded-lg bg-rose-600 px-4 py-2 text-xs font-semibold text-white">Reject selected</button>
        </div>
    </div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                <thead class="bg-slate-50 dark:bg-slate-800">
                    <tr>
                        @if($canManage)
                        <th class="w-10 px-3 py-3">
                            <input type="checkbox" wire:model.live="selectPage" class="rounded border-slate-300" title="Select all on this page">
                        </th>
                        @endif
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Application</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Applicant</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Class</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Status</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                    @forelse($admissions as $admission)
                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50" wire:key="admission-{{ $admission->uuid }}">
                        @if($canManage)
                        <td class="px-3 py-3">
                            <input type="checkbox" wire:model.live="selected" value="{{ $admission->uuid }}" class="rounded border-slate-300">
                        </td>
                        @endif
                        <td class="px-4 py-3 text-sm font-mono">{{ $admission->application_number }}</td>
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $admission->fullName() }}</p>
                            <p class="text-xs text-slate-500">{{ $admission->email }}</p>
                        </td>
                        <td class="px-4 py-3 text-sm">{{ $admission->schoolClass?->name ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-medium bg-{{ $admission->status->color() }}-100 text-{{ $admission->status->color() }}-800 dark:bg-{{ $admission->status->color() }}-900/30 dark:text-{{ $admission->status->color() }}-200">
                                {{ $admission->status->label() }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <a href="{{ route('admin.admissions.show', $admission) }}" class="text-sm font-medium text-indigo-600 hover:underline">Review</a>
                            @if($admission->student)
                            <a href="{{ route('admin.students.show', $admission->student) }}" class="ml-2 text-sm text-slate-500 hover:underline">Student</a>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="{{ $canManage ? 6 : 5 }}" class="px-4 py-8 text-center text-slate-500">No applications yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($admissions, 'links'))
        <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-700">{{ $admissions->links() }}</div>
        @endif
    </div>
</div>
