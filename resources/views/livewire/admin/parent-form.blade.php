<div>
    <div class="mb-6">
        <a href="{{ $parent?->exists ? route('admin.parents.show', $parent) : route('admin.parents.index') }}" class="text-sm text-indigo-600 hover:underline">← Back</a>
        <h2 class="mt-2 text-2xl font-bold">{{ $parent?->exists ? 'Edit Parent / Guardian' : 'Add Parent / Guardian' }}</h2>
        <p class="mt-1 text-sm text-slate-500">Portal login credentials and guardian profile for the parent dashboard</p>
    </div>

    <form wire:submit="save" class="space-y-6">
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="font-semibold">Login access</h3>
                <p class="mt-1 text-xs text-slate-500">Used to sign in to the parent portal (results, attendance, fees)</p>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="text-sm font-medium">Full name *</label>
                        <input wire:model="name" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800" autocomplete="name">
                        @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Email address *</label>
                        <input wire:model="email" type="email" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800" autocomplete="email">
                        @error('email')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Phone</label>
                        <input wire:model="phone" type="tel" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800" autocomplete="tel">
                        @error('phone')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">{{ $parent?->exists ? 'New password' : 'Password *' }}</label>
                        <input wire:model="password" type="password" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800" autocomplete="new-password">
                        @if($parent?->exists)<p class="mt-0.5 text-xs text-slate-400">Leave blank to keep the current password</p>@endif
                        @error('password')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Account status</label>
                        <select wire:model="status" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                            <option value="active">Active — can sign in</option>
                            <option value="inactive">Inactive — login disabled</option>
                            <option value="suspended">Suspended</option>
                        </select>
                        @error('status')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    @if(! $parent?->exists)
                    <div class="sm:col-span-2">
                        <label class="flex items-center gap-2 text-sm">
                            <input wire:model="send_verification" type="checkbox" class="rounded border-slate-300">
                            Send email verification link after creation
                        </label>
                    </div>
                    @endif
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="font-semibold">Guardian profile</h3>
                <div class="mt-4 grid gap-4">
                    <div>
                        <label class="text-sm font-medium">Relationship to student(s) *</label>
                        <select wire:model="relation" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800">
                            @foreach($relations as $rel)
                            <option value="{{ $rel->value }}">{{ $rel->label() }}</option>
                            @endforeach
                        </select>
                        @error('relation')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium">Occupation</label>
                        <input wire:model="occupation" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-800" placeholder="e.g. Engineer, Teacher">
                        @error('occupation')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h3 class="font-semibold">Linked students</h3>
                    <p class="mt-1 text-sm text-slate-500">Select the children this parent can monitor in the parent portal</p>
                </div>
                @if($totalStudents > 0)
                <p class="text-sm text-slate-600 dark:text-slate-400">
                    <span class="font-semibold text-indigo-600">{{ $selectedCount }}</span> selected
                    · {{ $totalStudents }} enrolled
                </p>
                @endif
            </div>
            @error('student_ids')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
            @if($totalStudents > 0)
            <div class="relative mt-4">
                <label for="student-search" class="sr-only">Search students</label>
                <input
                    id="student-search"
                    wire:model.live.debounce.300ms="studentSearch"
                    type="search"
                    placeholder="Search by name, admission no., class, or section…"
                    class="w-full rounded-lg border-slate-300 py-2.5 pl-10 pr-4 dark:border-slate-600 dark:bg-slate-800"
                    autocomplete="off"
                />
                <svg class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
            @endif
            <div class="mt-3 max-h-72 space-y-1 overflow-y-auto rounded-xl border border-slate-100 p-2 dark:border-slate-800">
                @forelse($students as $student)
                <label class="flex cursor-pointer items-center gap-3 rounded-lg px-2 py-2 hover:bg-slate-50 dark:hover:bg-slate-800/50" wire:key="link-student-{{ $student->id }}">
                    <input type="checkbox" wire:model="student_ids" value="{{ $student->id }}" class="rounded border-slate-300 text-indigo-600">
                    <span class="min-w-0 flex-1">
                        <span class="font-medium">{{ $student->fullName() }}</span>
                        <span class="block text-xs text-slate-500">
                            {{ $student->section?->schoolClass?->name }} {{ $student->section?->name }}
                            @if($student->admission_number)· {{ $student->admission_number }}@endif
                            @if($student->roll_number)· Roll {{ $student->roll_number }}@endif
                        </span>
                    </span>
                    @if(in_array($student->id, $student_ids, true) && $studentSearch !== '')
                    <span class="shrink-0 rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-medium text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-200">Selected</span>
                    @endif
                </label>
                @empty
                @if($totalStudents === 0)
                <p class="py-6 text-center text-sm text-slate-500">No students enrolled yet. Add students first, then link them here.</p>
                @else
                <p class="py-6 text-center text-sm text-slate-500">No students match “{{ $studentSearch }}”. Try another name, class, or admission number.</p>
                @endif
                @endforelse
            </div>
            @if($studentSearch !== '' && $students->isNotEmpty())
            <p class="mt-2 text-xs text-slate-500">Selected students stay visible while you search. Clear the search to see everyone.</p>
            @endif
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-60">
                <span wire:loading.remove wire:target="save">{{ $parent?->exists ? 'Save changes' : 'Create parent account' }}</span>
                <span wire:loading wire:target="save">Saving…</span>
            </button>
            <a href="{{ $parent?->exists ? route('admin.parents.show', $parent) : route('admin.parents.index') }}" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-medium dark:border-slate-600">Cancel</a>
        </div>
    </form>
</div>
