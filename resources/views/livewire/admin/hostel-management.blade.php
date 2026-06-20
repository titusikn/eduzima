<div>
    @if($activeSchool)
    <p class="mb-4 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm text-indigo-900 dark:border-indigo-900 dark:bg-indigo-950/50 dark:text-indigo-100">
        Managing hostels for <strong>{{ $activeSchool->name }}</strong>.
    </p>
    @endif

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold">Hostel Management</h2>
            <p class="text-sm text-slate-500">Hostels, rooms, beds & student allocations</p>
        </div>
        @if($canManage && in_array($tab, ['hostels', 'rooms', 'allocations']))
        <button wire:click="openCreateForm" type="button" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
            {{ $tab === 'allocations' ? 'Allocate student' : 'Add new' }}
        </button>
        @endif
    </div>

    <div class="mb-6 flex flex-wrap gap-2 border-b border-slate-200 pb-2 dark:border-slate-700">
        @foreach(['overview' => 'Overview', 'hostels' => 'Hostels', 'rooms' => 'Rooms', 'allocations' => 'Allocations'] as $key => $label)
        <button wire:click="$set('tab', '{{ $key }}')" type="button"
            class="rounded-lg px-3 py-1.5 text-sm font-medium {{ $tab === $key ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800' }}">{{ $label }}</button>
        @endforeach
    </div>

    @if($showForm && $canManage)
    <div class="mb-6 rounded-2xl border border-indigo-200 bg-indigo-50/50 p-6 dark:border-indigo-900 dark:bg-indigo-950/30">
        <h3 class="mb-4 font-semibold">{{ $editingUuid ? 'Edit' : 'Add' }}
            @if($tab === 'hostels') hostel @elseif($tab === 'rooms') room @else allocation @endif
        </h3>
        <form wire:submit="save" class="grid gap-4 sm:grid-cols-2">
            @if($tab === 'hostels')
            <div><label class="text-sm font-medium">Name *</label><input wire:model.live="hst_name" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800 @error('hst_name') border-red-500 @enderror">@error('hst_name')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
            <div><label class="text-sm font-medium">Code *</label><input wire:model.live="hst_code" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800 @error('hst_code') border-red-500 @enderror">@error('hst_code')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
            <div><label class="text-sm font-medium">Gender</label><select wire:model.live="hst_gender" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">@foreach($genders as $g)<option value="{{ $g->value }}">{{ $g->label() }}</option>@endforeach</select></div>
            <div><label class="text-sm font-medium">Warden name</label><input wire:model.live="hst_warden_name" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            <div><label class="text-sm font-medium">Warden phone</label><input wire:model.live="hst_warden_phone" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            <div class="sm:col-span-2"><label class="text-sm font-medium">Address</label><input wire:model.live="hst_address" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            <div class="sm:col-span-2"><label class="text-sm font-medium">Description</label><textarea wire:model.live="hst_description" rows="2" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></textarea></div>
            <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" wire:model.live="hst_active" class="rounded"> Active</label>
            @elseif($tab === 'rooms')
            <div class="sm:col-span-2"><label class="text-sm font-medium">Hostel *</label><select wire:model.live="rm_hostel_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800 @error('rm_hostel_id') border-red-500 @enderror"><option value="">Select hostel</option>@foreach($hostelsList as $h)<option value="{{ $h->id }}">{{ $h->name }} ({{ $h->code }})</option>@endforeach</select>@error('rm_hostel_id')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
            <div><label class="text-sm font-medium">Room number *</label><input wire:model.live="rm_room_number" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800 @error('rm_room_number') border-red-500 @enderror">@error('rm_room_number')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
            <div><label class="text-sm font-medium">Floor</label><input wire:model.live="rm_floor" type="text" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800" placeholder="e.g. Ground, 1st"></div>
            <div><label class="text-sm font-medium">Room type</label><select wire:model.live="rm_type" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">@foreach($roomTypes as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach</select></div>
            <div><label class="text-sm font-medium">Bed capacity *</label><input wire:model.live="rm_capacity" type="number" min="1" max="50" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800 @error('rm_capacity') border-red-500 @enderror"><p class="mt-1 text-xs text-slate-500">Beds are auto-created (Bed 1, Bed 2, …)</p>@error('rm_capacity')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
            <div class="sm:col-span-2"><label class="text-sm font-medium">Notes</label><textarea wire:model.live="rm_notes" rows="2" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></textarea></div>
            <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" wire:model.live="rm_active" class="rounded"> Active</label>
            @elseif($tab === 'allocations')
            <div class="sm:col-span-2"><label class="text-sm font-medium">Student *</label><select wire:model.live="alloc_student_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800 @error('alloc_student_id') border-red-500 @enderror"><option value="">Select student</option>@foreach($allocationStudents as $st)<option value="{{ $st->id }}">{{ $st->fullName() }} — {{ $st->admission_number }} ({{ $st->section?->schoolClass?->name }} {{ $st->section?->name }})</option>@endforeach</select>@error('alloc_student_id')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
            <div class="sm:col-span-2"><label class="text-sm font-medium">Bed *</label><select wire:model.live="alloc_bed_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800 @error('alloc_bed_id') border-red-500 @enderror"><option value="">Select bed</option>@foreach($allocationBeds as $bed)<option value="{{ $bed->id }}">{{ $bed->room?->hostel?->name }} — Room {{ $bed->room?->room_number }} — {{ $bed->label }}@if($bed->status !== \App\Enums\HostelBedStatus::Available) (current)@endif</option>@endforeach</select>@error('alloc_bed_id')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
            <div><label class="text-sm font-medium">Allocation date *</label><input wire:model.live="alloc_date" type="date" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            @if($editingUuid)
            <div>
                <label class="text-sm font-medium">Status</label>
                <select wire:model.live="alloc_status" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    @foreach($allocationStatuses as $st)<option value="{{ $st->value }}">{{ $st->label() }}</option>@endforeach
                </select>
            </div>
            @if($alloc_status === 'vacated')
            <div>
                <label class="text-sm font-medium">Vacated date *</label>
                <input wire:model.live="alloc_vacated_date" type="date" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800 @error('alloc_vacated_date') border-red-500 @enderror">
                @error('alloc_vacated_date')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            @endif
            @endif
            <div class="sm:col-span-2"><label class="text-sm font-medium">Notes</label><textarea wire:model.live="alloc_notes" rows="2" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></textarea></div>
            @endif
            <div class="flex gap-3 sm:col-span-2">
                <button type="submit" wire:loading.attr="disabled" wire:target="save" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">
                    <span wire:loading.remove wire:target="save">
                        @if($tab === 'allocations' && $editingUuid) Update allocation @else Save @endif
                    </span>
                    <span wire:loading wire:target="save">Saving…</span>
                </button>
                <button type="button" wire:click="cancelForm" class="rounded-lg border px-4 py-2 text-sm dark:border-slate-600">Cancel</button>
            </div>
        </form>
    </div>
    @endif

    @if($tab === 'overview' && !empty($overview))
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach([['Hostels', $overview['hostels']], ['Rooms', $overview['rooms']], ['Total beds', $overview['beds']], ['Available beds', $overview['available_beds']], ['Occupied beds', $overview['occupied_beds']], ['Students in hostel', $overview['allocated_students']]] as [$label, $val])
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-sm text-slate-500">{{ $label }}</p>
            <p class="mt-1 text-2xl font-bold">{{ $val }}</p>
        </div>
        @endforeach
    </div>
    @endif

    @if($tab === 'hostels' && $hostels?->count())
    <table class="min-w-full rounded-2xl border border-slate-200 bg-white text-sm dark:border-slate-800 dark:bg-slate-900">
        <thead class="bg-slate-50 dark:bg-slate-800"><tr><th class="px-4 py-3 text-left">Name</th><th class="px-4 py-3 text-left">Code</th><th class="px-4 py-3 text-left">Gender</th><th class="px-4 py-3 text-left">Rooms</th><th class="px-4 py-3 text-left">Status</th>@if($canManage)<th class="px-4 py-3 text-right">Actions</th>@endif</tr></thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
            @foreach($hostels as $h)
            <tr wire:key="hostel-{{ $h->uuid }}">
                <td class="px-4 py-3 font-medium">{{ $h->name }}</td>
                <td class="px-4 py-3">{{ $h->code }}</td>
                <td class="px-4 py-3">{{ $h->gender->label() }}</td>
                <td class="px-4 py-3">{{ $h->rooms_count }}</td>
                <td class="px-4 py-3">@if($h->is_active)<span class="text-emerald-600">Active</span>@else<span class="text-slate-400">Inactive</span>@endif</td>
                @if($canManage)
                <td class="px-4 py-3 text-right whitespace-nowrap">
                    <button type="button" wire:click="$set('hostelFilter', {{ $h->id }}); $set('tab', 'rooms')" class="text-xs text-indigo-600 hover:underline">Rooms</button>
                    <span class="mx-1 text-slate-300">|</span>
                    <button type="button" wire:click="editHostel('{{ $h->uuid }}')" class="text-xs text-indigo-600 hover:underline">Edit</button>
                    <span class="mx-1 text-slate-300">|</span>
                    <button type="button" wire:click="deleteHostel('{{ $h->uuid }}')" wire:confirm="Delete this hostel?" class="text-xs text-red-600 hover:underline">Delete</button>
                </td>
                @endif
            </tr>
            @endforeach
        </tbody>
    </table>
    <div class="mt-4">{{ $hostels->links() }}</div>
    @elseif($tab === 'hostels')<p class="text-slate-500">No hostels yet. Add your first hostel building.</p>@endif

    @if($tab === 'rooms')
    <div class="mb-4 flex flex-wrap items-end gap-3">
        <div>
            <label class="text-sm font-medium text-slate-600">Filter by hostel</label>
            <select wire:model.live="hostelFilter" class="mt-1 rounded-lg border-slate-300 text-sm dark:bg-slate-800">
                <option value="">All hostels</option>
                @foreach($hostelsList as $h)
                <option value="{{ $h->id }}">{{ $h->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    @if($viewingRoom)
    <div class="mb-6 rounded-2xl border border-indigo-200 bg-white p-6 dark:border-indigo-900 dark:bg-slate-900">
        <button type="button" wire:click="closeRoomBeds" class="text-sm text-indigo-600 hover:underline">← Back to rooms</button>
        <h3 class="mt-2 text-lg font-bold">Room {{ $viewingRoom->room_number }} — {{ $viewingRoom->hostel?->name }}</h3>
        <p class="text-sm text-slate-500">Floor {{ $viewingRoom->floor ?? '—' }} · {{ $viewingRoom->room_type->label() }} · Capacity {{ $viewingRoom->capacity }}</p>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($viewingRoom->beds as $bed)
            <div wire:key="bed-{{ $bed->uuid }}" class="rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                <p class="font-medium">{{ $bed->label }}</p>
                <p class="mt-1 text-xs">
                    @php $bedBadge = match($bed->status) {
                        \App\Enums\HostelBedStatus::Available => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
                        \App\Enums\HostelBedStatus::Occupied => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-950 dark:text-indigo-200',
                        default => 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-200',
                    }; @endphp
                    <span class="rounded-full px-2 py-0.5 {{ $bedBadge }}">{{ $bed->status->label() }}</span>
                </p>
                @if($canManage && $bed->status !== \App\Enums\HostelBedStatus::Occupied)
                <div class="mt-2 flex flex-wrap gap-1">
                    @if($bed->status !== \App\Enums\HostelBedStatus::Available)
                    <button type="button" wire:click="setBedStatus('{{ $bed->uuid }}', 'available')" class="text-xs text-emerald-600 hover:underline">Available</button>
                    @endif
                    @if($bed->status !== \App\Enums\HostelBedStatus::Maintenance)
                    <button type="button" wire:click="setBedStatus('{{ $bed->uuid }}', 'maintenance')" class="text-xs text-amber-600 hover:underline">Maintenance</button>
                    @endif
                </div>
                @endif
            </div>
            @endforeach
        </div>
    </div>
    @elseif($rooms?->count())
    <table class="min-w-full rounded-2xl border border-slate-200 bg-white text-sm dark:border-slate-800 dark:bg-slate-900">
        <thead class="bg-slate-50 dark:bg-slate-800"><tr><th class="px-4 py-3 text-left">Room</th><th class="px-4 py-3 text-left">Hostel</th><th class="px-4 py-3 text-left">Type</th><th class="px-4 py-3 text-left">Beds</th><th class="px-4 py-3 text-left">Capacity</th>@if($canManage)<th class="px-4 py-3 text-right">Actions</th>@endif</tr></thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
            @foreach($rooms as $room)
            <tr wire:key="room-{{ $room->uuid }}">
                <td class="px-4 py-3 font-medium">{{ $room->room_number }} @if($room->floor)<span class="text-xs text-slate-500">({{ $room->floor }})</span>@endif</td>
                <td class="px-4 py-3">{{ $room->hostel?->name }}</td>
                <td class="px-4 py-3">{{ $room->room_type->label() }}</td>
                <td class="px-4 py-3">{{ $room->beds_count }}</td>
                <td class="px-4 py-3">{{ $room->capacity }}</td>
                @if($canManage)
                <td class="px-4 py-3 text-right whitespace-nowrap">
                    <button type="button" wire:click="viewRoomBeds('{{ $room->uuid }}')" class="text-xs font-semibold text-indigo-600 hover:underline">Manage beds</button>
                    <span class="mx-1 text-slate-300">|</span>
                    <button type="button" wire:click="editRoom('{{ $room->uuid }}')" class="text-xs text-indigo-600 hover:underline">Edit</button>
                    <span class="mx-1 text-slate-300">|</span>
                    <button type="button" wire:click="deleteRoom('{{ $room->uuid }}')" wire:confirm="Delete this room and its beds?" class="text-xs text-red-600 hover:underline">Delete</button>
                </td>
                @endif
            </tr>
            @endforeach
        </tbody>
    </table>
    <div class="mt-4">{{ $rooms->links() }}</div>
    @else
    <p class="text-slate-500">No rooms yet.@if(!$hostelsList->count()) Create a hostel first.@endif</p>
    @endif
    @endif

    @if($tab === 'allocations')
    <div class="mb-4 flex flex-wrap items-end gap-3">
        <div>
            <label class="text-sm font-medium">Hostel</label>
            <select wire:model.live="hostelFilter" class="mt-1 rounded-lg border-slate-300 text-sm dark:bg-slate-800">
                <option value="">All hostels</option>
                @foreach($hostelsList as $h)<option value="{{ $h->id }}">{{ $h->name }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="text-sm font-medium">Status</label>
            <select wire:model.live="allocationStatusFilter" class="mt-1 rounded-lg border-slate-300 text-sm dark:bg-slate-800">
                <option value="active">Active</option>
                <option value="vacated">Vacated</option>
            </select>
        </div>
        <div class="flex-1 min-w-[200px]">
            <label class="text-sm font-medium">Search student</label>
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="Name or admission no." class="mt-1 w-full rounded-lg border-slate-300 text-sm dark:bg-slate-800">
        </div>
    </div>

    @if($allocations?->count())
    <table class="min-w-full rounded-2xl border border-slate-200 bg-white text-sm dark:border-slate-800 dark:bg-slate-900">
        <thead class="bg-slate-50 dark:bg-slate-800">
            <tr>
                <th class="px-4 py-3 text-left">Student</th>
                <th class="px-4 py-3 text-left">Hostel / Room / Bed</th>
                <th class="px-4 py-3 text-left">Allocated</th>
                <th class="px-4 py-3 text-left">Status</th>
                @if($canManage)<th class="px-4 py-3 text-right">Actions</th>@endif
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
            @foreach($allocations as $alloc)
            <tr wire:key="alloc-{{ $alloc->uuid }}">
                <td class="px-4 py-3">
                    <p class="font-medium">{{ $alloc->student?->fullName() }}</p>
                    <p class="text-xs text-slate-500">{{ $alloc->student?->admission_number }}</p>
                </td>
                <td class="px-4 py-3">
                    {{ $alloc->bed?->room?->hostel?->name }} — Room {{ $alloc->bed?->room?->room_number }} — {{ $alloc->bed?->label }}
                </td>
                <td class="px-4 py-3">{{ $alloc->allocated_at->format('M d, Y') }}@if($alloc->vacated_at)<br><span class="text-xs text-slate-500">Vacated {{ $alloc->vacated_at->format('M d, Y') }}</span>@endif</td>
                <td class="px-4 py-3">{{ $alloc->status->label() }}</td>
                @if($canManage)
                <td class="px-4 py-3 text-right whitespace-nowrap">
                    <button type="button" wire:click="editAllocation('{{ $alloc->uuid }}')" class="text-xs text-indigo-600 hover:underline">Edit</button>
                    @if($alloc->status === \App\Enums\HostelAllocationStatus::Active)
                    <span class="mx-1 text-slate-300">|</span>
                    <button type="button" wire:click="vacateAllocation('{{ $alloc->uuid }}')" wire:confirm="Vacate this student from the hostel?" class="text-xs text-amber-600 hover:underline">Vacate</button>
                    @endif
                    <span class="mx-1 text-slate-300">|</span>
                    <button type="button" wire:click="deleteAllocation('{{ $alloc->uuid }}')" wire:confirm="Delete this allocation record? The bed will be freed if currently occupied." class="text-xs text-red-600 hover:underline">Delete</button>
                </td>
                @endif
            </tr>
            @endforeach
        </tbody>
    </table>
    <div class="mt-4">{{ $allocations->links() }}</div>
    @else
    <p class="text-slate-500">No allocations found.</p>
    @endif
    @endif
</div>
