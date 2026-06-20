<div x-data="{ createOpen: @entangle('showCreate') }">
    @if(session('status'))
    <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if(session('error'))
    <div class="mb-4 rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
    @endif

    <div class="mb-8 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold">Study groups</h2>
            <p class="mt-1 text-sm text-slate-500">Create or join focused groups — share notes, files, and prepare together</p>
        </div>
        <button wire:click="$set('showCreate', true)" class="rounded-xl bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-500">Create group</button>
    </div>

    @if($myGroups->isNotEmpty())
    <div class="mb-8">
        <h3 class="mb-3 font-semibold text-slate-700">My groups</h3>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($myGroups as $g)
            <a href="{{ route('learn.study-groups.show', $g) }}" class="rounded-2xl border border-orange-200 bg-orange-50/50 p-4 hover:shadow-sm">
                <p class="font-semibold text-orange-900">{{ $g->name }}</p>
                <p class="mt-1 text-xs text-orange-700">{{ $g->members_count }} members · {{ $g->resources_count }} resources</p>
            </a>
            @endforeach
        </div>
    </div>
    @endif

    <div class="mb-4 flex flex-wrap gap-3">
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search groups…" class="rounded-lg border-slate-300">
        <select wire:model.live="examFocus" class="rounded-lg border-slate-300">
            <option value="">All focuses</option>
            @foreach($examFocusOptions as $opt)
            <option value="{{ $opt }}">{{ $opt }}</option>
            @endforeach
        </select>
    </div>

    @if($showCreate)
    <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/40 p-4 sm:items-center">
        <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
            <h3 class="mb-4 text-lg font-semibold">Create study group</h3>
            <form wire:submit="createGroup" class="space-y-4">
                <div><label class="text-sm font-medium">Name</label><input wire:model="name" type="text" class="mt-1 w-full rounded-lg border-slate-300" placeholder="e.g. JAMB 2027 Aspirants" required></div>
                <div><label class="text-sm font-medium">Description</label><textarea wire:model="description" rows="3" class="mt-1 w-full rounded-lg border-slate-300" placeholder="What is this group about?"></textarea></div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="text-sm font-medium">Focus</label><select wire:model="exam_focus" class="mt-1 w-full rounded-lg border-slate-300">@foreach($examFocusOptions as $opt)<option value="{{ $opt }}">{{ $opt }}</option>@endforeach</select></div>
                    <div><label class="text-sm font-medium">Visibility</label><select wire:model="visibility" class="mt-1 w-full rounded-lg border-slate-300">@foreach($visibilities as $v)<option value="{{ $v->value }}">{{ $v->label() }}</option>@endforeach</select></div>
                </div>
                <div>
                    <label class="text-sm font-medium">Member limit</label>
                    <label class="mt-1 flex items-center gap-2 text-sm text-slate-600">
                        <input wire:model.live="unlimitedMembers" type="checkbox" class="rounded border-slate-300 text-orange-600">
                        Unlimited members (default)
                    </label>
                    @if(! $unlimitedMembers)
                    <input wire:model="max_members" type="number" min="2" max="5000" placeholder="e.g. 50" class="mt-2 w-full rounded-lg border-slate-300">
                    @endif
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="$set('showCreate', false)" class="rounded-lg border px-4 py-2 text-sm">Cancel</button>
                    <button type="submit" class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white">Create</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse($groups as $group)
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-medium uppercase text-orange-600">{{ $group->exam_focus ?? 'General' }}</p>
            <h3 class="mt-1 text-lg font-semibold">{{ $group->name }}</h3>
            <p class="mt-2 text-sm text-slate-500">{{ Str::limit($group->description, 120) }}</p>
            <p class="mt-3 text-xs text-slate-400">{{ $group->capacityLabel() }} · {{ $group->resources_count }} resources · {{ $group->visibility->label() }}</p>
            <a href="{{ route('learn.study-groups.show', $group) }}" class="mt-4 inline-block rounded-lg bg-orange-600 px-3 py-2 text-sm font-semibold text-white hover:bg-orange-500">View group</a>
        </div>
        @empty
        <p class="col-span-full py-12 text-center text-slate-500">No public groups match your search.</p>
        @endforelse
    </div>
    <div class="mt-6">{{ $groups->links() }}</div>
</div>
