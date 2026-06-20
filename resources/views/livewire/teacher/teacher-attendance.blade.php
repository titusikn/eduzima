<div>
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold">Attendance</h2>
            <p class="text-sm text-slate-500">Mark daily attendance for your class arms</p>
        </div>
    </div>

    <div class="mb-4 flex gap-2">
        <button type="button" wire:click="$set('mode', 'manual')" class="rounded-lg px-3 py-1.5 text-sm font-medium {{ $mode==='manual' ? 'bg-indigo-600 text-white' : 'border dark:border-slate-600' }}">Manual</button>
        <button type="button" wire:click="$set('mode', 'qr')" class="rounded-lg px-3 py-1.5 text-sm font-medium {{ $mode==='qr' ? 'bg-indigo-600 text-white' : 'border dark:border-slate-600' }}">QR check-in</button>
    </div>

    <div class="mb-6 flex flex-wrap gap-3 rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
        <div class="min-w-[12rem] flex-1">
            <label class="text-sm font-medium">Class arm</label>
            <select wire:model.live="section_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                <option value="">Select section…</option>
                @foreach($sections as $section)
                <option value="{{ $section->id }}">{{ $section->schoolClass?->name }} — {{ $section->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="text-sm font-medium">Date</label>
            <input wire:model.live="date" type="date" class="mt-1 rounded-lg border-slate-300 dark:bg-slate-800">
        </div>
        @if($section_id)
        <div class="flex items-end gap-2">
            <button type="button" wire:click="markAllPresent" class="rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-600">All present</button>
            <button wire:click="save" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Save attendance</button>
        </div>
        @endif
    </div>

    @if($mode==='qr' && $section_id)
    <div class="mb-6 grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-sm text-slate-500">Generate a QR code for students to scan and check in with their admission number.</p>
            <button wire:click="createQrSession" class="mt-4 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Generate QR for this class</button>
        </div>
        @if($activeQr)
        <div class="rounded-2xl border border-indigo-200 bg-indigo-50/50 p-6 text-center dark:border-indigo-900">
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data={{ urlencode($activeQr->scanUrl()) }}" alt="QR" class="mx-auto rounded-lg border bg-white p-2">
            <p class="mt-3 break-all text-xs text-slate-500">{{ $activeQr->scanUrl() }}</p>
            <p class="mt-2 text-xs">Expires {{ $activeQr->expires_at->diffForHumans() }} · {{ $activeQr->scan_count }} scans</p>
        </div>
        @endif
    </div>
    @endif

    @if($mode==='manual' && $section_id && $students->isNotEmpty())
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500 dark:bg-slate-800">
                    <tr>
                        <th class="px-4 py-3">Student</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($students as $student)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $student->fullName() }}</td>
                        <td class="px-4 py-3">
                            <select wire:model="records.{{ $student->id }}" class="rounded-lg border-slate-300 text-sm dark:bg-slate-800">
                                @foreach($statuses as $status)
                                <option value="{{ $status->value }}">{{ $status->label() }}</option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @elseif($section_id)
    <p class="text-slate-500">No active students in this section.</p>
    @endif
</div>
