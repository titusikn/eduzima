<div>
    <h2 class="mb-6 text-2xl font-bold">My Profile</h2>

    <div class="mb-6 flex gap-2 border-b border-slate-200 dark:border-slate-700">
        <button wire:click="$set('activeTab', 'profile')" class="border-b-2 px-4 py-2 text-sm font-medium {{ $activeTab === 'profile' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500' }}">Profile</button>
        <button wire:click="$set('activeTab', 'password')" class="border-b-2 px-4 py-2 text-sm font-medium {{ $activeTab === 'password' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500' }}">Password</button>
        <button wire:click="$set('activeTab', 'assignments')" class="border-b-2 px-4 py-2 text-sm font-medium {{ $activeTab === 'assignments' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500' }}">My assignments</button>
    </div>

    @if($activeTab === 'profile')
    <form wire:submit="updateProfile" class="max-w-xl space-y-4 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        <div>
            <label class="text-sm font-medium">Full name</label>
            <input wire:model="name" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
        </div>
        <div>
            <label class="text-sm font-medium">Email</label>
            <input wire:model="email" type="email" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
        </div>
        <div>
            <label class="text-sm font-medium">Phone</label>
            <input wire:model="phone" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
        </div>
        @if($teacher)
        <hr class="border-slate-200 dark:border-slate-700">
        <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">Professional details</p>
        <div>
            <label class="text-sm font-medium">Employee ID</label>
            <input wire:model="employee_id" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
        </div>
        <div>
            <label class="text-sm font-medium">Qualification</label>
            <input wire:model="qualification" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
        </div>
        <div>
            <label class="text-sm font-medium">Joining date</label>
            <input wire:model="joining_date" type="date" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
        </div>
        @endif
        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Save profile</button>
    </form>
    @endif

    @if($activeTab === 'password')
    <form wire:submit="updatePassword" class="max-w-xl space-y-4 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        <div>
            <label class="text-sm font-medium">Current password</label>
            <input wire:model="current_password" type="password" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
            @error('current_password')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="text-sm font-medium">New password</label>
            <input wire:model="password" type="password" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
        </div>
        <div>
            <label class="text-sm font-medium">Confirm password</label>
            <input wire:model="password_confirmation" type="password" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
        </div>
        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Change password</button>
    </form>
    @endif

    @if($activeTab === 'assignments')
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="mb-3 font-semibold">Subject assignments</h3>
            @forelse($subjectAssignments as $row)
            <p class="border-b border-slate-100 py-2 text-sm last:border-0 dark:border-slate-800">{{ $row->subject_name }} — {{ $row->class_name }} {{ $row->section_name }}</p>
            @empty
            <p class="text-sm text-slate-500">None assigned.</p>
            @endforelse
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="mb-3 font-semibold">Class arms</h3>
            @foreach($sections as $section)
            <p class="border-b border-slate-100 py-2 text-sm last:border-0 dark:border-slate-800">{{ $section->schoolClass?->name }} — {{ $section->name }}</p>
            @endforeach
        </div>
    </div>
    @endif
</div>
