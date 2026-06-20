@props(['children', 'selected' => null])

@if($children->count() > 0)
<div class="mb-6 rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Select child</p>
            <p class="mt-0.5 text-sm text-slate-600 dark:text-slate-400">View attendance, results, and performance for one child at a time</p>
        </div>
        @if($children->count() > 1)
        <select wire:model.live="selectedStudentUuid" class="w-full max-w-xs rounded-lg border-slate-300 text-sm dark:border-slate-600 dark:bg-slate-800">
            <option value="">All children (summary)</option>
            @foreach($children as $child)
                <option value="{{ $child->uuid }}">{{ $child->fullName() }}@if($child->section) — {{ $child->section->schoolClass?->name }} {{ $child->section->name }}@endif</option>
            @endforeach
        </select>
        @endif
    </div>
    @if($children->count() > 1)
    <div class="mt-3 flex flex-wrap gap-2">
        <button type="button"
                wire:click="$set('selectedStudentUuid', null)"
                class="rounded-full px-4 py-2 text-sm font-medium transition {{ ! $selected ? 'bg-indigo-600 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}">
            All children
        </button>
        @foreach($children as $child)
        <button type="button"
                wire:click="$set('selectedStudentUuid', '{{ $child->uuid }}')"
                class="rounded-full px-4 py-2 text-sm font-medium transition {{ $selected === $child->uuid ? 'bg-indigo-600 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}">
            {{ $child->fullName() }}
        </button>
        @endforeach
    </div>
    @elseif($children->count() === 1)
    <p class="mt-2 text-sm font-medium text-slate-800 dark:text-slate-200">{{ $children->first()->fullName() }}</p>
    @endif
</div>
@endif
