<div>
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold">Academic Management</h2>
            <p class="text-sm text-slate-500">Classes, arms, subjects, departments, calendar, assignments & timetables</p>
        </div>
        @if($canManage && !in_array($tab, ['assignments', 'timetable']))
        <button wire:click="openCreate" type="button" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Add new</button>
        @endif
    </div>

    <div class="mb-6 flex flex-wrap gap-2 border-b border-slate-200 pb-2 dark:border-slate-700">
        @foreach([
            'classes' => 'Classes',
            'sections' => 'Arms / Sections',
            'subjects' => 'Subjects',
            'departments' => 'Departments',
            'years' => 'Academic Years',
            'sessions' => 'Day Sessions',
            'terms' => 'Terms / Semesters',
            'assignments' => 'Assignments',
            'timetable' => 'Timetable',
        ] as $key => $label)
            <button wire:click="$set('tab', '{{ $key }}')" type="button"
                    class="rounded-lg px-3 py-1.5 text-sm font-medium transition {{ $tab === $key ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if($showForm && !in_array($tab, ['assignments', 'timetable']))
    <div class="mb-6 rounded-2xl border border-indigo-200 bg-indigo-50/50 p-6 dark:border-indigo-900 dark:bg-indigo-950/30">
        <h3 class="font-semibold">{{ $editingUuid ? 'Edit' : 'Create' }} {{ ucfirst(rtrim($tab, 's')) }}</h3>
        <form wire:submit="save" class="mt-4 grid gap-4 sm:grid-cols-2">
            <div><label class="text-sm font-medium">Name *</label><input wire:model="form_name" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">@error('form_name')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror</div>
            @if(in_array($tab, ['departments','subjects','classes']))
            <div><label class="text-sm font-medium">Code</label><input wire:model="form_code" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            @endif
            @if($tab === 'years' || $tab === 'terms')
            <div><label class="text-sm font-medium">Start date *</label><input wire:model="form_start_date" type="date" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">@error('form_start_date')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror</div>
            <div><label class="text-sm font-medium">End date *</label><input wire:model="form_end_date" type="date" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">@error('form_end_date')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror</div>
            @endif
            @if($tab === 'years' || $tab === 'terms')
            <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" wire:model="form_is_current" class="rounded"> Mark as current</label>
            @endif
            @if($tab === 'terms')
            <div><label class="text-sm font-medium">Academic year *</label>
                <select wire:model="form_academic_year_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    <option value="">Select year</option>@foreach($years as $y)<option value="{{ $y->id }}">{{ $y->name }}</option>@endforeach
                </select>@error('form_academic_year_id')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror</div>
            @endif
            @if($tab === 'sessions')
            <div><label class="text-sm font-medium">Start time</label><input wire:model="form_start_time" type="time" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            <div><label class="text-sm font-medium">End time</label><input wire:model="form_end_time" type="time" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            @endif
            @if($tab === 'subjects')
            <div><label class="text-sm font-medium">Department</label>
                <select wire:model="form_department_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    <option value="">None</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
                </select></div>
            <div class="sm:col-span-2">
                <label class="text-sm font-medium">Classes *</label>
                <p class="text-xs text-slate-500">Select which class levels offer this subject.</p>
                <div class="mt-2 flex flex-wrap gap-3">
                    @foreach($classes as $c)
                    <label class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm dark:border-slate-700">
                        <input type="checkbox" wire:model="form_class_ids" value="{{ $c->id }}" class="rounded border-slate-300">
                        {{ $c->name }}
                    </label>
                    @endforeach
                </div>
                @error('form_class_ids')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            @if($form_class_ids !== [])
            <div class="sm:col-span-2 rounded-xl border border-slate-200 bg-white/80 p-4 dark:border-slate-700 dark:bg-slate-900/50">
                <h4 class="text-sm font-semibold">Teacher assignments</h4>
                <p class="mt-1 text-xs text-slate-500">Assign teachers to this subject per class arm. Only existing teachers in your school are listed.</p>
                @error('subject_teacher_rows')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
                @if($subjectAssignmentSections->isEmpty())
                <p class="mt-3 text-sm text-amber-700 dark:text-amber-300">No arms/sections exist for the selected classes yet. Create sections under Arms / Sections first.</p>
                @else
                <div class="mt-4 space-y-3">
                    @foreach($subject_teacher_rows as $i => $row)
                    <div class="flex flex-wrap items-end gap-3 rounded-lg border border-slate-100 p-3 dark:border-slate-800" wire:key="sub-teacher-{{ $i }}">
                        <div class="min-w-[200px] flex-1">
                            <label class="text-xs text-slate-500">Arm / Section</label>
                            <select wire:model="subject_teacher_rows.{{ $i }}.section_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800">
                                <option value="">Select arm</option>
                                @foreach($subjectAssignmentSections as $sec)
                                <option value="{{ $sec->id }}">{{ $sec->schoolClass?->name }} — {{ $sec->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="min-w-[200px] flex-1">
                            <label class="text-xs text-slate-500">Teacher</label>
                            <select wire:model="subject_teacher_rows.{{ $i }}.teacher_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800">
                                <option value="">None</option>
                                @foreach($teachers as $t)
                                <option value="{{ $t->id }}">{{ $t->user?->name ?? $t->employee_id }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if($canManage)
                        <button type="button" wire:click="removeSubjectTeacherRow({{ $i }})" class="text-sm text-rose-600">Remove</button>
                        @endif
                    </div>
                    @endforeach
                    @if($canManage)
                    <button type="button" wire:click="addSubjectTeacherRow" class="text-sm text-indigo-600 hover:underline">+ Add arm assignment</button>
                    @endif
                </div>
                @endif
            </div>
            @endif
            @endif
            @if($tab === 'sections')
            <div><label class="text-sm font-medium">Class *</label>
                <select wire:model="form_class_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    <option value="">Select class</option>@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                </select></div>
            <div><label class="text-sm font-medium">Class teacher</label>
                <select wire:model="form_class_teacher_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    <option value="">None</option>@foreach($teachers as $t)<option value="{{ $t->id }}">{{ $t->user?->name ?? $t->employee_id }}</option>@endforeach
                </select></div>
            <div><label class="text-sm font-medium">Room</label><input wire:model="form_room" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            @endif
            @if(in_array($tab, ['classes','sections']))
            <div><label class="text-sm font-medium">Capacity</label><input wire:model="form_capacity" type="number" min="1" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            @endif
            @if(in_array($tab, ['departments','subjects','sessions']))
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="form_is_active" class="rounded"> Active</label>
            @endif
            @if(in_array($tab, ['sessions','terms','departments','classes']))
            <div class="sm:col-span-2"><label class="text-sm font-medium">Description</label><textarea wire:model="form_description" rows="2" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></textarea></div>
            @endif
            <div class="flex gap-3 sm:col-span-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Save</button>
                <button type="button" wire:click="resetForm" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Cancel</button>
            </div>
        </form>
    </div>
    @endif

    @if($tab === 'assignments')
        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-semibold">Subject & class teacher assignment</h3>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="text-sm font-medium">Arm / Section</label>
                    <select wire:model.live="assignment_section_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                        <option value="">Select section</option>
                        @foreach($sections as $s)
                            <option value="{{ $s->id }}">{{ $s->schoolClass?->name }} — {{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @if($assignment_section_id)
            @if($assignmentSubjects->isEmpty())
            <p class="mt-4 text-sm text-amber-700 dark:text-amber-300">No subjects are linked to this section’s class yet. Add subjects under the Subjects tab and assign them to this class.</p>
            @else
            <div class="mt-6 space-y-3">
                @foreach($assignment_rows as $i => $row)
                <div class="flex flex-wrap items-end gap-3 rounded-lg border border-slate-100 p-3 dark:border-slate-800" wire:key="assign-{{ $i }}">
                    <div class="min-w-[200px] flex-1">
                        <label class="text-xs text-slate-500">Subject</label>
                        <select wire:model="assignment_rows.{{ $i }}.subject_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800">
                            <option value="">Select</option>
                            @foreach($assignmentSubjects as $sub)<option value="{{ $sub->id }}">{{ $sub->name }}@if($sub->code) ({{ $sub->code }})@endif</option>@endforeach
                        </select>
                    </div>
                    <div class="min-w-[200px] flex-1">
                        <label class="text-xs text-slate-500">Teacher</label>
                        <select wire:model="assignment_rows.{{ $i }}.teacher_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800">
                            <option value="">None</option>
                            @foreach($teachers as $t)<option value="{{ $t->id }}">{{ $t->user?->name ?? $t->employee_id }}</option>@endforeach
                        </select>
                    </div>
                    @if($canManage)
                    <button type="button" wire:click="removeAssignmentRow({{ $i }})" class="text-sm text-rose-600">Remove</button>
                    @endif
                </div>
                @endforeach
                @if($canManage)
                <div class="flex gap-3">
                    <button type="button" wire:click="addAssignmentRow" class="text-sm text-indigo-600 hover:underline">+ Add subject row</button>
                    <button type="button" wire:click="saveAssignments" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Save assignments</button>
                </div>
                @endif
            </div>
            @endif
            @endif
        </div>
    @elseif($tab === 'timetable')
        <div class="space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="font-semibold">Generate timetable</h3>
                <p class="mt-1 text-sm text-slate-500">Assign subjects first, then use the <a href="{{ route('admin.timetable') }}" class="font-medium text-indigo-600 hover:underline">Smart Timetable Builder</a> for clash-free scheduling, classrooms, drag-and-drop & PDF export.</p>
                @error('timetable')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="text-sm font-medium">Section *</label>
                        <select wire:model="timetable_section_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                            <option value="">Select</option>
                            @foreach($sections as $s)<option value="{{ $s->id }}">{{ $s->schoolClass?->name }} — {{ $s->name }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm font-medium">Term (optional)</label>
                        <select wire:model="timetable_term_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                            <option value="">All / none</option>
                            @foreach($terms as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm font-medium">Day session (optional)</label>
                        <select wire:model="timetable_session_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                            <option value="">Any</option>
                            @foreach($sessions as $sess)<option value="{{ $sess->id }}">{{ $sess->name }}</option>@endforeach
                        </select>
                    </div>
                </div>
                @if($canManage)
                <div class="mt-4 flex gap-3">
                    <button type="button" wire:click="generateTimetable" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Generate timetable</button>
                    <button type="button" wire:click="clearTimetable" class="rounded-lg border border-rose-300 px-4 py-2 text-sm text-rose-600">Clear</button>
                </div>
                @endif
            </div>
            @if($timetable_section_id && $timetable->isNotEmpty())
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                    <thead class="bg-slate-50 dark:bg-slate-800">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Day</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Period</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Subject</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Teacher</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Room</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                        @foreach($timetable as $slot)
                        <tr>
                            <td class="px-4 py-3 text-sm">{{ $slot->dayLabel() }}</td>
                            <td class="px-4 py-3 text-sm">{{ $slot->period }}</td>
                            <td class="px-4 py-3 text-sm font-medium">{{ $slot->subject?->name }}</td>
                            <td class="px-4 py-3 text-sm">{{ $slot->teacher?->user?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm">{{ $slot->room ?? '—' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @elseif($timetable_section_id)
            <p class="text-sm text-slate-500">No timetable entries yet. Generate one above.</p>
            @endif
        </div>
    @else
        <div class="mb-4 flex flex-wrap items-center gap-3">
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search…" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800 sm:w-64">
            @if($tab === 'terms' && $years->isNotEmpty())
            <select wire:model.live="filterYear" class="rounded-lg border-slate-300 dark:bg-slate-800 text-sm">
                <option value="">All years</option>@foreach($years as $y)<option value="{{ $y->id }}">{{ $y->name }}</option>@endforeach
            </select>
            @endif
            @if($tab === 'sections' && $classes->isNotEmpty())
            <select wire:model.live="filterClass" class="rounded-lg border-slate-300 dark:bg-slate-800 text-sm">
                <option value="">All classes</option>@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
            </select>
            @endif
            @if($tab === 'subjects' && $classes->isNotEmpty())
            <select wire:model.live="filterClass" class="rounded-lg border-slate-300 dark:bg-slate-800 text-sm">
                <option value="">All classes</option>@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
            </select>
            @endif
            @if($tab === 'subjects' && $departments->isNotEmpty())
            <select wire:model.live="filterDepartment" class="rounded-lg border-slate-300 dark:bg-slate-800 text-sm">
                <option value="">All departments</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
            </select>
            @endif
            @if($tab === 'departments')
            <select wire:model.live="filterActive" class="rounded-lg border-slate-300 dark:bg-slate-800 text-sm">
                <option value="">All</option><option value="1">Active</option><option value="0">Inactive</option>
            </select>
            @endif
            @if($canManage && count($selected) > 0)
            <button wire:click="bulkDelete" wire:confirm="Delete selected records?" type="button" class="rounded-lg bg-rose-600 px-3 py-1.5 text-sm font-medium text-white">Delete selected ({{ count($selected) }})</button>
            @endif
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            @if($records && $records->count())
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                <thead class="bg-slate-50 dark:bg-slate-800">
                    <tr>
                        @if($canManage)<th class="px-4 py-3 w-10"></th>@endif
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Name</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Details</th>
                        @if($canManage)<th class="px-4 py-3 text-right text-xs font-semibold uppercase">Actions</th>@endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                    @foreach($records as $row)
                    <tr wire:key="{{ $row->uuid }}">
                        @if($canManage)
                        <td class="px-4 py-3"><input type="checkbox" wire:model.live="selected" value="{{ $row->uuid }}"></td>
                        @endif
                        <td class="px-4 py-3 font-medium">{{ $row->name }}</td>
                        <td class="px-4 py-3 text-sm text-slate-500">
                            @if($tab === 'classes'){{ $row->sections_count ?? $row->sections?->count() ?? 0 }} arm(s) · cap {{ $row->capacity }}@if($row->code) · {{ $row->code }}@endif
                            @elseif($tab === 'sections'){{ $row->schoolClass?->name }} · {{ $row->classTeacher?->user?->name ?? 'No class teacher' }}
                            @elseif($tab === 'subjects'){{ $row->schoolClasses->pluck('name')->join(', ') ?: 'No classes' }} · {{ $row->department?->name ?? 'No dept' }}@if($row->code) · {{ $row->code }}@endif
                            @elseif($tab === 'years'){{ $row->start_date?->format('M Y') }} – {{ $row->end_date?->format('M Y') }}@if($row->is_current) · <span class="text-emerald-600">Current</span>@endif
                            @elseif($tab === 'terms'){{ $row->academicYear?->name }} · {{ $row->start_date?->format('M d') }} – {{ $row->end_date?->format('M d') }}
                            @elseif($tab === 'sessions'){{ $row->formattedStartTime() }}–{{ $row->formattedEndTime() }}
                            @else{{ $row->code ?? '' }}@if(isset($row->is_active)) · {{ $row->is_active ? 'Active' : 'Inactive' }}@endif
                            @endif
                        </td>
                        @if($canManage)
                        <td class="px-4 py-3 text-right text-sm">
                            <button wire:click="openEdit('{{ $row->uuid }}')" class="text-indigo-600 hover:underline">Edit</button>
                            <button wire:click="delete('{{ $row->uuid }}')" wire:confirm="Delete this record?" class="ml-2 text-rose-600 hover:underline">Delete</button>
                        </td>
                        @endif
                    </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-700">{{ $records->links() }}</div>
            @else
            <p class="px-4 py-8 text-center text-slate-500">No records found.</p>
            @endif
        </div>
    @endif
</div>
