<div>
    @if(auth()->user()?->isSuperAdmin() && $schools->isNotEmpty())
        <select wire:model.live="schoolId"
                class="hidden max-w-[11rem] truncate rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-800 sm:block">
            <option value="">All schools</option>
            @foreach($schools as $school)
                <option value="{{ $school->id }}">{{ $school->name }}</option>
            @endforeach
        </select>
    @endif
</div>
