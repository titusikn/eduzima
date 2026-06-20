<div
    x-data="{ dragging: @entangle('drag_uuid') }"
    @dragend.window="dragging = null"
>
    <div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h2 class="text-2xl font-bold">Smart Timetable Builder</h2>
            <p class="text-sm text-slate-500">Auto scheduling, clash prevention, classrooms & drag-and-drop</p>
        </div>
        @if($section_id)
        <a href="{{ route('admin.timetable.pdf', ['section' => $section_id, 'term' => $term_id]) }}" target="_blank" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50 dark:border-slate-600">Export PDF</a>
        @endif
    </div>

    <div class="mb-6 flex flex-wrap gap-2 border-b border-slate-200 pb-2 dark:border-slate-700">
        @foreach(['builder'=>'Builder','classrooms'=>'Classrooms','availability'=>'Teacher availability','settings'=>'Settings'] as $k=>$l)
        <button wire:click="$set('tab', '{{ $k }}')" type="button" class="rounded-lg px-3 py-1.5 text-sm font-medium {{ $tab===$k ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100 dark:hover:bg-slate-800' }}">{{ $l }}</button>
        @endforeach
    </div>

    @if($tab==='builder')
    <div class="mb-6 flex flex-wrap gap-3 rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
        <div class="min-w-[10rem] flex-1">
            <label class="text-sm font-medium">Class arm *</label>
            <select wire:model.live="section_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                <option value="">Select…</option>
                @foreach($sections as $sec)
                <option value="{{ $sec->id }}">{{ $sec->schoolClass?->name }} — {{ $sec->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="text-sm font-medium">Term</label>
            <select wire:model.live="term_id" class="mt-1 rounded-lg border-slate-300 dark:bg-slate-800">
                <option value="">Any</option>
                @foreach($terms as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
            </select>
        </div>
        @if($section_id)
        <div class="flex items-end gap-2">
            <button wire:click="generateSmart" type="button" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Smart generate</button>
            <button wire:click="clearTimetable" type="button" wire:confirm="Clear this timetable?" class="rounded-lg border border-rose-300 px-4 py-2 text-sm text-rose-600">Clear</button>
        </div>
        @endif
    </div>
    @error('generate')<p class="mb-4 text-sm text-rose-600">{{ $message }}</p>@enderror

    @if($section_id && !empty($grid['days']))
    <p class="mb-3 text-xs text-slate-500">Drag a lesson card onto another cell to reschedule. Clashes are blocked automatically.</p>
    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <table class="min-w-full border-collapse text-xs sm:text-sm">
            <thead>
                <tr class="bg-slate-50 dark:bg-slate-800">
                    <th class="border-b border-r px-2 py-2 text-left dark:border-slate-700">Period</th>
                    @foreach($grid['days'] as $day)
                    <th class="border-b border-r px-2 py-2 capitalize dark:border-slate-700">{{ $day }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($grid['periods'] as $period)
                <tr>
                    <td class="border-b border-r bg-slate-50 px-2 py-2 font-medium dark:border-slate-700 dark:bg-slate-800">P{{ $period }}</td>
                    @foreach($grid['days'] as $day)
                    @php $cell = $grid['grid'][$day][$period] ?? null; @endphp
                    <td class="min-w-[8rem] border-b border-r align-top dark:border-slate-700"
                        @dragover.prevent
                        @drop.prevent="$wire.dropOnCell('{{ $day }}', {{ $period }})">
                        @if($cell)
                        <div draggable="true"
                             @dragstart="$wire.startDrag('{{ $cell->uuid }}'); dragging = '{{ $cell->uuid }}'"
                             class="cursor-grab rounded-lg border border-indigo-200 bg-indigo-50/80 p-2 active:cursor-grabbing dark:border-indigo-800 dark:bg-indigo-950/50 {{ $drag_uuid === $cell->uuid ? 'ring-2 ring-indigo-500' : '' }}">
                            <p class="font-medium text-indigo-800 dark:text-indigo-200">{{ $cell->subject?->name }}</p>
                            <p class="text-[10px] text-slate-500">{{ $cell->teacher?->user?->name ?? 'No teacher' }}</p>
                            <p class="text-[10px] text-slate-400">{{ $cell->classroom?->name ?? $cell->room ?? '—' }}</p>
                            @if($cell->start_time)<p class="text-[10px] text-slate-400">{{ \Carbon\Carbon::parse($cell->start_time)->format('H:i') }}–{{ \Carbon\Carbon::parse($cell->end_time)->format('H:i') }}</p>@endif
                        </div>
                        @else
                        <div class="min-h-[3rem] rounded border border-dashed border-slate-200 dark:border-slate-700"></div>
                        @endif
                    </td>
                    @endforeach
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @elseif($section_id)
    <p class="text-slate-500">No timetable yet. Click <strong>Smart generate</strong>.</p>
    @endif
    @endif

    @if($tab==='classrooms')
    <div class="mb-4">
        <button wire:click="$set('showClassroomForm', true)" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white">Add classroom</button>
    </div>
    @if($showClassroomForm)
    <form wire:submit="saveClassroom" class="mb-6 grid gap-3 rounded-2xl border p-4 sm:grid-cols-2 dark:border-slate-800">
        <input wire:model="room_name" placeholder="Room name *" class="rounded-lg border-slate-300 dark:bg-slate-800">
        <input wire:model="room_code" placeholder="Code" class="rounded-lg border-slate-300 dark:bg-slate-800">
        <input wire:model="room_capacity" type="number" placeholder="Capacity" class="rounded-lg border-slate-300 dark:bg-slate-800">
        <input wire:model="room_building" placeholder="Building" class="rounded-lg border-slate-300 dark:bg-slate-800">
        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white sm:col-span-2">Save</button>
    </form>
    @endif
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($classrooms as $room)
        <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-800">
            <p class="font-semibold">{{ $room->name }}</p>
            <p class="text-xs text-slate-500">{{ $room->code }} · {{ $room->building }} · cap {{ $room->capacity ?? '—' }}</p>
        </div>
        @empty
        <p class="text-slate-500 sm:col-span-3">No classrooms. Add rooms for automatic allocation.</p>
        @endforelse
    </div>
    @endif

    @if($tab==='availability' && $availability)
    <p class="mb-4 text-sm text-slate-500">Click a cell to mark a teacher unavailable (clash prevention respects this).</p>
    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <table class="min-w-full text-xs">
            <thead><tr class="bg-slate-50 dark:bg-slate-800"><th class="px-2 py-2 text-left">Teacher</th>
                @foreach($availability['settings']->dayList() as $day)<th colspan="{{ $availability['settings']->periods_per_day }}" class="border-l px-1 py-2 capitalize">{{ $day }}</th>@endforeach
            </tr></thead>
            <tbody>
                @foreach($availability['teachers'] as $teacher)
                <tr class="border-t dark:border-slate-800">
                    <td class="px-2 py-1 font-medium whitespace-nowrap">{{ $teacher->user?->name }}</td>
                    @foreach($availability['settings']->dayList() as $day)
                    @for($p = 1; $p <= $availability['settings']->periods_per_day; $p++)
                    @php $avail = $availability['matrix'][$teacher->id][$day][$p] ?? true; @endphp
                    <td class="px-0.5 py-0.5">
                        <button type="button" wire:click="toggleAvailability({{ $teacher->id }}, '{{ $day }}', {{ $p }})"
                            class="h-7 w-7 rounded {{ $avail ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950' : 'bg-rose-200 text-rose-800 dark:bg-rose-950' }}"> </button>
                    </td>
                    @endfor
                    @endforeach
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    @if($tab==='settings')
    <form wire:submit="saveSettings" class="max-w-md space-y-4 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        <div><label class="text-sm">Periods per day</label><input wire:model="periods_per_day" type="number" min="1" max="12" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
        <div><label class="text-sm">Day starts</label><input wire:model="day_start_time" type="time" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
        <div><label class="text-sm">Period length (minutes)</label><input wire:model="period_minutes" type="number" min="30" max="120" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white">Save settings</button>
    </form>
    @endif
</div>
