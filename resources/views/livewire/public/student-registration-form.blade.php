<div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-xl dark:border-slate-700 dark:bg-slate-900">
    @if($submitted)
        <div class="text-center">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            </div>
            <h2 class="mt-4 text-xl font-bold">Registration Submitted!</h2>
            <p class="mt-2 text-slate-500">Your application is <strong>pending admin approval</strong>. You will receive your admission number once approved.</p>
        </div>
    @else
        <h2 class="text-xl font-bold">Student Registration — {{ $school->name }}</h2>
        <p class="mt-1 text-sm text-slate-500">Register as a new student</p>

        @error('form') <p class="mt-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-700">{{ $message }}</p> @enderror

        <form wire:submit="submit" class="mt-6 grid gap-4 sm:grid-cols-2">
            <div><label class="text-sm font-medium">First Name *</label><input wire:model="first_name" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800" required></div>
            <div><label class="text-sm font-medium">Last Name *</label><input wire:model="last_name" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800" required></div>
            <div><label class="text-sm font-medium">Email</label><input wire:model="email" type="email" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            <div><label class="text-sm font-medium">Phone</label><input wire:model="phone" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            <div><label class="text-sm font-medium">Section</label><select wire:model="section_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"><option value="">Select section</option>@foreach($sections as $section)<option value="{{ $section->id }}">{{ $section->schoolClass?->name }} - {{ $section->name }}</option>@endforeach</select></div>
            <div><label class="text-sm font-medium">Gender</label><select wire:model="gender" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"><option value="">Select</option><option value="male">Male</option><option value="female">Female</option><option value="other">Other</option></select></div>
            <div class="sm:col-span-2">
                <label class="flex items-center gap-2 text-sm"><input wire:model.live="create_account" type="checkbox" class="rounded"> Create login account</label>
            </div>
            @if($create_account)
            <div class="sm:col-span-2">
                <label class="text-sm font-medium">Password (optional)</label>
                <input wire:model="password" type="password" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800" placeholder="Leave blank to use your email as password">
                <p class="mt-1 text-xs text-slate-400">If left empty, your email will be used as the initial password.</p>
            </div>
            @endif
            <div class="sm:col-span-2">
                <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 font-semibold text-white hover:bg-indigo-700">Register</button>
            </div>
        </form>
    @endif
</div>
