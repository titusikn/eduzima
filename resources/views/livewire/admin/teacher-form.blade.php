<div>
    <div class="mb-6">
        <a href="{{ route('admin.teachers.index') }}" class="text-sm text-indigo-600 hover:underline">← Back to teachers</a>
        <h2 class="mt-2 text-2xl font-bold">{{ $teacher?->exists ? 'Edit Teacher' : 'Add Teacher' }}</h2>
    </div>

    <form wire:submit="save" class="space-y-6">
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="font-semibold">Account</h3>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="text-sm font-medium">Full name *</label>
                        <input wire:model="name" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                        @error('name')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Email *</label>
                        <input wire:model="email" type="email" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                        @error('email')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Phone</label>
                        <input wire:model="phone" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    </div>
                    <div>
                        <label class="text-sm font-medium">{{ $teacher?->exists ? 'New password' : 'Password *' }}</label>
                        <input wire:model="password" type="password" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800" autocomplete="new-password">
                        @if($teacher?->exists)<p class="mt-0.5 text-xs text-slate-400">Leave blank to keep current</p>@endif
                        @error('password')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Status</label>
                        <select wire:model="status" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </div>
                    @if(! $teacher?->exists)
                    <div class="sm:col-span-2">
                        <label class="flex items-center gap-2 text-sm">
                            <input wire:model="send_verification" type="checkbox" class="rounded border-slate-300">
                            Send email verification link
                        </label>
                    </div>
                    @endif
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="font-semibold">Professional details</h3>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="text-sm font-medium">Employee ID</label>
                        <input wire:model="employee_id" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    </div>
                    <div>
                        <label class="text-sm font-medium">Joining date</label>
                        <input wire:model="joining_date" type="date" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-sm font-medium">Qualification</label>
                        <input wire:model="qualification" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800" placeholder="e.g. B.Ed Mathematics">
                    </div>
                    <div>
                        <label class="text-sm font-medium">Salary (optional)</label>
                        <input wire:model="salary" type="number" step="0.01" min="0" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    </div>
                </div>
            </div>
        </div>

        @if($teacher?->exists)
        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="font-semibold">Subject assignments</h3>
                    <p class="text-sm text-slate-500">Assign this teacher to teach subjects in specific class arms</p>
                </div>
                <button type="button" wire:click="addSubjectRow" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium dark:border-slate-600">+ Add subject</button>
            </div>

            @error('subject_assignment_rows')<p class="mb-3 text-sm text-rose-600">{{ $message }}</p>@enderror

            <div class="space-y-3">
                @foreach($subject_assignment_rows as $index => $row)
                <div class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-100 bg-slate-50/80 p-3 dark:border-slate-800 dark:bg-slate-800/50" wire:key="subject-row-{{ $index }}">
                    <div class="min-w-[10rem] flex-1">
                        <label class="text-xs font-medium text-slate-500">Class arm</label>
                        <select wire:model.live="subject_assignment_rows.{{ $index }}.section_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800">
                            <option value="">Select arm…</option>
                            @foreach($sections as $section)
                            <option value="{{ $section->id }}">{{ $section->schoolClass?->name }} — {{ $section->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="min-w-[10rem] flex-1">
                        <label class="text-xs font-medium text-slate-500">Subject</label>
                        <select wire:model="subject_assignment_rows.{{ $index }}.subject_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800" @disabled(empty($row['section_id']))>
                            <option value="">Select subject…</option>
                            @foreach($subjectsByRow[$index] ?? [] as $subject)
                            <option value="{{ $subject->id }}">{{ $subject->name }}@if($subject->code) ({{ $subject->code }})@endif</option>
                            @endforeach
                        </select>
                    </div>
                    @if(count($subject_assignment_rows) > 1)
                    <button type="button" wire:click="removeSubjectRow({{ $index }})" class="pb-2 text-sm text-rose-600 hover:underline">Remove</button>
                    @endif
                </div>
                @endforeach
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-semibold">Class teacher (form teacher)</h3>
            <p class="mt-1 text-sm text-slate-500">Arms where this teacher is the class teacher (full access to all subjects in that arm)</p>
            <div class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($sections as $section)
                <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-100 px-3 py-2 text-sm hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800">
                    <input type="checkbox" wire:model="class_teacher_section_ids" value="{{ $section->id }}" class="rounded border-slate-300">
                    <span>{{ $section->schoolClass?->name }} — {{ $section->name }}</span>
                </label>
                @endforeach
            </div>
            @if($sections->isEmpty())
            <p class="mt-2 text-sm text-slate-500">No class arms yet. Create them in Academic Management.</p>
            @endif
        </div>
        @else
        <p class="rounded-xl border border-dashed border-slate-200 px-4 py-3 text-sm text-slate-500 dark:border-slate-700">
            Save the teacher first, then you can assign subjects and class arms on the next screen.
        </p>
        @endif

        <button type="submit" class="rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
            {{ $teacher?->exists ? 'Save teacher & assignments' : 'Create teacher' }}
        </button>
    </form>
</div>
