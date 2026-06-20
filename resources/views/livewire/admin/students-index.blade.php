<div>
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold">Student Management</h2>
            <p class="text-sm text-slate-500">
                @if($isTeacher)
                    Students in classes where you are the form master (class teacher).
                @else
                    Register, manage, promote, and export students
                @endif
            </p>
            @if($pendingCount > 0)
                <p class="mt-1 text-sm font-medium text-amber-600">{{ $pendingCount }} registration(s) awaiting approval</p>
            @endif
            @if($archivedCount > 0)
                <p class="mt-1 text-sm text-slate-500">{{ $archivedCount }} archived student(s) — use <strong>Make active</strong> to restore</p>
            @endif
        </div>
        <div class="flex flex-wrap gap-2">
            @can('create', App\Models\Student::class)
                @if($routePrefix === 'admin')
                    <a href="{{ route('admin.students.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">+ Add Student</a>
                    <button wire:click="$set('showImportModal', true)" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50 dark:border-slate-600 dark:hover:bg-slate-800">Import CSV</button>
                    <a href="{{ route('admin.students.export') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50 dark:border-slate-600 dark:hover:bg-slate-800">Export CSV</a>
                @endif
            @endcan
        </div>
    </div>

    <div class="mb-4 flex flex-wrap gap-3">
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search name, email, admission #…"
               class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800 sm:min-w-[220px]">
        <select wire:model.live="statusFilter" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
            <option value="">All statuses</option>
            @foreach($statuses as $status)
                <option value="{{ $status->value }}">{{ $status->label() }}</option>
            @endforeach
        </select>
        <select wire:model.live="classFilter" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
            <option value="">All classes</option>
            @foreach($classes as $class)
                <option value="{{ $class->id }}">{{ $class->name }}</option>
            @endforeach
        </select>
        <select wire:model.live="sectionFilter" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
            <option value="">All sections</option>
            @foreach($sections as $section)
                <option value="{{ $section->id }}">{{ $section->schoolClass?->name }} — {{ $section->name }}</option>
            @endforeach
        </select>
        <select wire:model.live="genderFilter" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
            <option value="">All genders</option>
            <option value="male">Male</option>
            <option value="female">Female</option>
            <option value="other">Other</option>
        </select>
    </div>

    @if($canBulkActions && count($selected) > 0)
    <div class="mb-4 flex flex-wrap items-center gap-2 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3 dark:border-indigo-900 dark:bg-indigo-950/40">
        <span class="text-sm font-medium text-indigo-900 dark:text-indigo-200">{{ count($selected) }} selected</span>
        @if($canBulkPromoteDemote)
        <button wire:click="bulkPromote" wire:confirm="Promote selected active students to the next class?" class="rounded-lg border border-emerald-300 bg-white px-3 py-1.5 text-xs font-medium text-emerald-800 dark:bg-slate-900">Promote</button>
        <button wire:click="bulkDemote" wire:confirm="Demote selected active students to the previous class?" class="rounded-lg border border-violet-300 bg-white px-3 py-1.5 text-xs font-medium text-violet-800 dark:bg-slate-900">Demote</button>
        @endif
        @if($canBulkAdminActions && auth()->user()?->can('students.edit'))
        <button wire:click="bulkSuspend" wire:confirm="Suspend selected active students?" class="rounded-lg border border-amber-300 bg-white px-3 py-1.5 text-xs font-medium text-amber-800 dark:bg-slate-900">Suspend</button>
        <button wire:click="bulkGraduate" wire:confirm="Mark selected active students as graduated?" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white">Graduate</button>
        @endif
        @if($canBulkAdminActions && auth()->user()?->can('students.delete'))
        <button wire:click="bulkDelete" wire:confirm="Permanently delete selected students? This cannot be undone." class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white">Delete</button>
        @endif
        <button type="button" wire:click="$set('selected', [])" class="ml-auto text-xs text-slate-600 hover:underline">Clear</button>
    </div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                <thead class="bg-slate-50 dark:bg-slate-800">
                    <tr>
                        @if($canBulkActions)
                        <th class="w-10 px-3 py-3">
                            <input type="checkbox" wire:model.live="selectPage" class="rounded border-slate-300" title="Select all on this page">
                        </th>
                        @endif
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Student</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Admission #</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Class / Section</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Status</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-slate-500">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                    @forelse($students as $student)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50" wire:key="student-{{ $student->uuid }}">
                            @if($canBulkActions)
                            <td class="px-3 py-3">
                                <input type="checkbox" wire:model.live="selected" value="{{ $student->uuid }}" class="rounded border-slate-300">
                            </td>
                            @endif
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if($student->passportUrl())
                                        <img src="{{ $student->passportUrl() }}" class="h-10 w-10 rounded-full object-cover">
                                    @else
                                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-indigo-600 text-xs font-bold text-white">{{ $student->initials() }}</div>
                                    @endif
                                    <div>
                                        <a href="{{ route($routePrefix.'.students.show', $student) }}" class="font-medium text-indigo-600 hover:underline">{{ $student->fullName() }}</a>
                                        <p class="text-xs text-slate-500">{{ $student->email ?? $student->phone ?? '—' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-sm font-mono">{{ $student->admission_number ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm">
                                @if($student->section)
                                    {{ $student->section->schoolClass?->name }} / {{ $student->section->name }}
                                @else
                                    <span class="text-slate-400">Unassigned</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @php
                                    $badgeClass = match($student->status) {
                                        App\Enums\StudentStatus::Active => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-200',
                                        App\Enums\StudentStatus::PendingApproval => 'bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-200',
                                        App\Enums\StudentStatus::Suspended => 'bg-rose-100 text-rose-800 dark:bg-rose-900 dark:text-rose-200',
                                        App\Enums\StudentStatus::Transferred => 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
                                        App\Enums\StudentStatus::Graduated => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900 dark:text-indigo-200',
                                        App\Enums\StudentStatus::Archived => 'bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-200',
                                    };
                                @endphp
                                <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $badgeClass }}">{{ $student->status->label() }}</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex flex-wrap justify-end gap-2 text-sm">
                                    <a href="{{ route($routePrefix.'.students.show', $student) }}" class="text-indigo-600 hover:underline">Profile</a>
                                    @if($routePrefix === 'admin' && $student->admission_number)
                                        <a href="{{ route('admin.students.id-card', $student) }}" target="_blank" class="text-slate-600 hover:underline">ID Card</a>
                                    @endif
                                    @can('promoteDemote', $student)
                                        @if($student->status === App\Enums\StudentStatus::Active && $student->section_id)
                                            <button wire:click="promoteStudent('{{ $student->uuid }}')" wire:confirm="Promote {{ $student->fullName() }} to the next class?" class="text-emerald-600 hover:underline">Promote</button>
                                            <button wire:click="demoteStudent('{{ $student->uuid }}')" wire:confirm="Demote {{ $student->fullName() }} to the previous class?" class="text-violet-600 hover:underline">Demote</button>
                                        @endif
                                    @endcan
                                    @if(! $isTeacher)
                                    @if($student->status === App\Enums\StudentStatus::PendingApproval)
                                        @can('update', $student)
                                            <button wire:click="approveRegistration('{{ $student->uuid }}')" class="text-emerald-600 hover:underline">Approve</button>
                                            <button wire:click="rejectRegistration('{{ $student->uuid }}')" wire:confirm="Reject this registration?" class="text-rose-600 hover:underline">Reject</button>
                                        @endcan
                                    @endif
                                    @if($student->status === App\Enums\StudentStatus::Archived)
                                        @can('update', $student)
                                            <button wire:click="restoreFromArchive('{{ $student->uuid }}')" wire:confirm="Restore this student and mark as active?" class="font-medium text-emerald-600 hover:underline">Make active</button>
                                        @endcan
                                    @elseif($student->status === App\Enums\StudentStatus::Graduated)
                                        @can('update', $student)
                                            <button wire:click="restoreFromGraduation('{{ $student->uuid }}')" wire:confirm="Undo graduation and mark this student as active again?" class="font-medium text-emerald-600 hover:underline">Make active</button>
                                        @endcan
                                    @else
                                        @can('update', $student)
                                            @if($student->status === App\Enums\StudentStatus::Active)
                                                <button wire:click="suspend('{{ $student->uuid }}')" wire:confirm="Suspend student?" class="text-amber-600 hover:underline">Suspend</button>
                                                <button wire:click="graduate('{{ $student->uuid }}')" wire:confirm="Mark as graduated?" class="text-indigo-600 hover:underline">Graduate</button>
                                            @elseif($student->status === App\Enums\StudentStatus::Suspended)
                                                <button wire:click="reactivate('{{ $student->uuid }}')" class="text-emerald-600 hover:underline">Reactivate</button>
                                            @endif
                                        @endcan
                                        @can('delete', $student)
                                            <button wire:click="archive('{{ $student->uuid }}')" wire:confirm="Archive this student?" class="text-slate-500 hover:underline">Archive</button>
                                            <button wire:click="deleteStudent('{{ $student->uuid }}')" wire:confirm="Permanently delete this student and all related records? This cannot be undone." class="font-medium text-rose-600 hover:underline">Delete</button>
                                        @endcan
                                    @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canBulkActions ? 6 : 5 }}" class="px-4 py-8 text-center text-slate-500">No students found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-700">{{ $students->links() }}</div>
    </div>

    @if($showImportModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 dark:bg-slate-900">
                <h3 class="font-semibold">Import students (CSV)</h3>
                <p class="mt-1 text-sm text-slate-500">Columns: first_name, other_name, last_name, email, phone, gender, date_of_birth, section, roll_number, address, blood_group</p>
                <input type="file" wire:model="importFile" accept=".csv" class="mt-4 block w-full text-sm">
                @error('importFile') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
                <div class="mt-4 flex gap-2">
                    <button wire:click="importStudents" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Upload</button>
                    <button wire:click="$set('showImportModal', false)" class="rounded-lg border px-4 py-2 text-sm">Cancel</button>
                </div>
            </div>
        </div>
    @endif
</div>
