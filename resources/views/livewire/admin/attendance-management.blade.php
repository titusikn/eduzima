<div>
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold">Attendance Management</h2>
            <p class="text-sm text-slate-500">Student & teacher attendance, QR check-in, reports, parent alerts & biometric devices</p>
        </div>
    </div>

    <div class="mb-6 flex flex-wrap gap-2 border-b border-slate-200 pb-2 dark:border-slate-700">
        @foreach(['overview'=>'Overview','students'=>'Students','teachers'=>'Teachers','qr'=>'QR sessions','reports'=>'Reports','analytics'=>'Analytics','biometric'=>'Biometric','settings'=>'Settings'] as $k=>$l)
        <button wire:click="$set('tab', '{{ $k }}')" type="button" class="rounded-lg px-3 py-1.5 text-sm font-medium {{ $tab===$k ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100 dark:hover:bg-slate-800' }}">{{ $l }}</button>
        @endforeach
    </div>

    @if($tab==='overview' && !empty($overview))
    <div class="mb-4">
        <label class="text-sm font-medium">Overview date</label>
        <input wire:model.live="date" type="date" class="mt-1 rounded-lg border-slate-300 dark:bg-slate-800">
    </div>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach([['Marked today',$overview['students_marked'].' / '.$overview['students_total']],['Present',$overview['present']],['Absent',$overview['absent']],['Late',$overview['late']],['Teachers marked',$overview['teachers_marked']],['Active QR',$overview['qr_sessions_active']],['Biometric devices',$overview['biometric_devices']]] as [$label,$val])
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"><p class="text-sm text-slate-500">{{ $label }}</p><p class="mt-1 text-2xl font-bold">{{ $val }}</p></div>
        @endforeach
    </div>
    @endif

    @if($tab==='students')
    <div class="mb-4 flex flex-wrap gap-3 rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
        <div class="min-w-[12rem] flex-1">
            <label class="text-sm font-medium">Class arm</label>
            <select wire:model.live="section_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">
                <option value="">Select…</option>
                @foreach($sections as $sec)<option value="{{ $sec->id }}">{{ $sec->schoolClass?->name }} — {{ $sec->name }}</option>@endforeach
            </select>
        </div>
        <div><label class="text-sm font-medium">Date</label><input wire:model.live="date" type="date" class="mt-1 rounded-lg border-slate-300 dark:bg-slate-800"></div>
        @if($canManage && $section_id)
        <div class="flex items-end gap-2">
            <button type="button" wire:click="markAllPresent" class="rounded-lg border px-3 py-2 text-sm dark:border-slate-600">All present</button>
            <button wire:click="saveStudents" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Save</button>
        </div>
        @endif
    </div>
    @if($section_id && $students->isNotEmpty())
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <table class="min-w-full text-sm"><thead class="bg-slate-50 dark:bg-slate-800"><tr><th class="px-4 py-3 text-left">Student</th><th class="px-4 py-3 text-left">Status</th></tr></thead>
        <tbody class="divide-y dark:divide-slate-800">
            @foreach($students as $student)
            <tr><td class="px-4 py-3 font-medium">{{ $student->fullName() }}</td>
            <td class="px-4 py-3">@if($canManage)<select wire:model="studentRecords.{{ $student->id }}" class="rounded-lg border-slate-300 text-sm dark:bg-slate-800">@foreach($statuses as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach</select>@endif</td></tr>
            @endforeach
        </tbody></table>
    </div>
    @elseif($section_id)<p class="text-slate-500">No active students.</p>@endif
    @endif

    @if($tab==='teachers')
    <div class="mb-4 flex gap-3"><label class="text-sm font-medium">Date</label><input wire:model.live="date" type="date" class="rounded-lg border-slate-300 dark:bg-slate-800">@if($canManage)<button wire:click="saveTeachers" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white">Save teacher attendance</button>@endif</div>
    @if($teachers->isNotEmpty())
    <div class="rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <table class="min-w-full text-sm"><thead class="bg-slate-50 dark:bg-slate-800"><tr><th class="px-4 py-3 text-left">Teacher</th><th class="px-4 py-3 text-left">Status</th></tr></thead>
        <tbody class="divide-y dark:divide-slate-800">
            @foreach($teachers as $t)
            <tr><td class="px-4 py-3">{{ $t->user?->name ?? 'Teacher #'.$t->id }}</td>
            <td class="px-4 py-3">@if($canManage)<select wire:model="teacherRecords.{{ $t->id }}" class="rounded-lg border-slate-300 text-sm dark:bg-slate-800">@foreach($statuses as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach</select>@endif</td></tr>
            @endforeach
        </tbody></table>
    </div>
    @endif
    @endif

    @if($tab==='qr')
    <div class="grid gap-6 lg:grid-cols-2">
        @if($canManage)
        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-semibold">Create QR session</h3>
            <form wire:submit="createQrSession" class="mt-4 space-y-3">
                <div><label class="text-sm">Class arm *</label><select wire:model="qr_section_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"><option value="">Select</option>@foreach($sections as $sec)<option value="{{ $sec->id }}">{{ $sec->schoolClass?->name }} — {{ $sec->name }}</option>@endforeach</select></div>
                <div><label class="text-sm">Date *</label><input wire:model="qr_date" type="date" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
                <div><label class="text-sm">Label</label><input wire:model="qr_label" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800" placeholder="Morning roll call"></div>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white">Generate QR</button>
            </form>
        </div>
        @endif
        @if($activeQr)
        <div class="rounded-2xl border border-indigo-200 bg-indigo-50/50 p-6 text-center dark:border-indigo-900">
            <h3 class="font-semibold">{{ $activeQr->label }}</h3>
            <p class="mt-1 text-sm text-slate-600">{{ $activeQr->section->schoolClass?->name }} — {{ $activeQr->section->name }} · {{ $activeQr->date->format('M j, Y') }}</p>
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=220x220&data={{ urlencode($activeQr->scanUrl()) }}" alt="QR" class="mx-auto mt-4 rounded-lg border bg-white p-2">
            <p class="mt-3 break-all text-xs text-slate-500">{{ $activeQr->scanUrl() }}</p>
            <p class="mt-2 text-xs">Expires {{ $activeQr->expires_at->diffForHumans() }}</p>
        </div>
        @endif
    </div>
    @if($qrSessions?->count())
    <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <table class="min-w-full text-sm"><thead class="bg-slate-50 dark:bg-slate-800"><tr><th class="px-4 py-3 text-left">Session</th><th class="px-4 py-3 text-left">Class</th><th class="px-4 py-3 text-left">Scans</th><th class="px-4 py-3 text-left">Expires</th></tr></thead>
        <tbody class="divide-y dark:divide-slate-800">
            @foreach($qrSessions as $s)
            <tr><td class="px-4 py-3">{{ $s->label }}</td><td class="px-4 py-3">{{ $s->section->schoolClass?->name }} — {{ $s->section->name }}</td><td class="px-4 py-3">{{ $s->scan_count }}</td><td class="px-4 py-3">{{ $s->expires_at->format('M j, H:i') }}</td></tr>
            @endforeach
        </tbody></table>
        <div class="border-t px-4 py-2">{{ $qrSessions->links() }}</div>
    </div>
    @endif
    @endif

    @if($tab==='reports')
    <div class="mb-4 flex flex-wrap gap-3 rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
        <div><label class="text-sm">From</label><input wire:model.live="report_from" type="date" class="mt-1 rounded-lg border-slate-300 dark:bg-slate-800"></div>
        <div><label class="text-sm">To</label><input wire:model.live="report_to" type="date" class="mt-1 rounded-lg border-slate-300 dark:bg-slate-800"></div>
        <div><label class="text-sm">Class</label><select wire:model.live="report_section_id" class="mt-1 rounded-lg border-slate-300 dark:bg-slate-800"><option value="">All</option>@foreach($sections as $sec)<option value="{{ $sec->id }}">{{ $sec->schoolClass?->name }} — {{ $sec->name }}</option>@endforeach</select></div>
        <div><label class="text-sm">Status</label><select wire:model.live="report_status" class="mt-1 rounded-lg border-slate-300 dark:bg-slate-800"><option value="">All</option>@foreach($statuses as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach</select></div>
        <div class="flex items-end"><button wire:click="exportReport" class="rounded-lg border px-4 py-2 text-sm dark:border-slate-600">Export CSV</button></div>
    </div>
    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($sectionSummary as $row)
        <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-800"><p class="font-medium">{{ $row['section']->schoolClass?->name }} — {{ $row['section']->name }}</p><p class="mt-1 text-2xl font-bold">{{ $row['rate'] ?? '—' }}%</p><p class="text-xs text-slate-500">{{ $row['present'] }} present · {{ $row['absent'] }} absent</p></div>
        @endforeach
    </div>
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900 max-h-96 overflow-y-auto">
        <table class="min-w-full text-sm"><thead class="sticky top-0 bg-slate-50 dark:bg-slate-800"><tr><th class="px-4 py-2 text-left">Date</th><th class="px-4 py-2 text-left">Student</th><th class="px-4 py-2 text-left">Status</th><th class="px-4 py-2 text-left">Method</th></tr></thead>
        <tbody class="divide-y dark:divide-slate-800">
            @forelse($reportRows as $r)
            <tr><td class="px-4 py-2">{{ $r->date->format('Y-m-d') }}</td><td class="px-4 py-2">{{ $r->student?->fullName() }}</td><td class="px-4 py-2">{{ $r->status->label() }}</td><td class="px-4 py-2">{{ $r->method->label() }}</td></tr>
            @empty<tr><td colspan="4" class="px-4 py-6 text-slate-500">No records in range.</td></tr>@endforelse
        </tbody></table>
    </div>
    @endif

    @if($tab==='analytics' && $analytics)
    <div class="mb-4 flex gap-3"><input wire:model.live="analytics_from" type="date" class="rounded-lg border-slate-300 dark:bg-slate-800"><input wire:model.live="analytics_to" type="date" class="rounded-lg border-slate-300 dark:bg-slate-800"></div>
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border p-5 dark:border-slate-800"><p class="text-sm text-slate-500">Overall rate</p><p class="text-3xl font-bold">{{ $analytics['overall_rate'] }}%</p></div>
        <div class="rounded-2xl border p-5 dark:border-slate-800"><p class="text-sm text-slate-500">Total records</p><p class="text-3xl font-bold">{{ $analytics['total_records'] }}</p></div>
        <div class="rounded-2xl border p-5 dark:border-slate-800"><p class="text-sm text-slate-500">By method</p><p class="mt-2 text-sm">@foreach($analytics['by_method'] as $m=>$c){{ $m }}: {{ $c }} @endforeach</p></div>
    </div>
    @if($analytics['chronic_absent']->isNotEmpty())
    <div class="mt-6 rounded-2xl border border-rose-200 bg-rose-50/50 p-4 dark:border-rose-900">
        <h3 class="font-semibold text-rose-800 dark:text-rose-200">Chronic absentees (3+ days)</h3>
        <ul class="mt-2 space-y-1 text-sm">@foreach($analytics['chronic_absent'] as $row)<li>{{ $row->student?->fullName() }} — {{ $row->absent_days }} days</li>@endforeach</ul>
    </div>
    @endif
    @endif

    @if($tab==='biometric')
    <div class="mb-4 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm dark:border-slate-800 dark:bg-slate-900">
        <p class="font-medium">Biometric API endpoint</p>
        <code class="mt-1 block break-all text-xs">{{ $biometricEndpoint }}</code>
        <p class="mt-2 text-slate-500">POST JSON: device_uid, identifier (admission/employee ID), person_type (student|teacher), optional status, external_id, punched_at. Header: <code>{{ config('attendance.biometric.api_header') }}</code></p>
    </div>
    @if($canManage)
    <button wire:click="$set('showDeviceForm', true)" class="mb-4 rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white">Register device</button>
    @if($showDeviceForm)
    <form wire:submit="saveDevice" class="mb-6 grid gap-3 rounded-2xl border p-4 sm:grid-cols-2 dark:border-slate-800">
        <input wire:model="device_name" placeholder="Device name *" class="rounded-lg border-slate-300 dark:bg-slate-800">
        <input wire:model="device_uid" placeholder="Device UID *" class="rounded-lg border-slate-300 dark:bg-slate-800">
        <input wire:model="device_location" placeholder="Location" class="rounded-lg border-slate-300 dark:bg-slate-800 sm:col-span-2">
        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white sm:col-span-2">Save device</button>
    </form>
    @endif
    @endif
    @if($devices?->count())
    <table class="min-w-full rounded-2xl border text-sm dark:border-slate-800"><thead class="bg-slate-50 dark:bg-slate-800"><tr><th class="px-4 py-3 text-left">Name</th><th class="px-4 py-3 text-left">UID</th><th class="px-4 py-3 text-left">Location</th><th class="px-4 py-3 text-left">Last sync</th></tr></thead>
    <tbody class="divide-y dark:divide-slate-800">@foreach($devices as $d)<tr><td class="px-4 py-3">{{ $d->name }}</td><td class="px-4 py-3 font-mono text-xs">{{ $d->device_uid }}</td><td class="px-4 py-3">{{ $d->location }}</td><td class="px-4 py-3">{{ $d->last_sync_at?->diffForHumans() ?? '—' }}</td></tr>@endforeach</tbody></table>
    <div class="mt-2">{{ $devices->links() }}</div>
    @endif
    @endif

    @if($tab==='settings' && $canManage)
    <form wire:submit="saveSettings" class="max-w-lg space-y-4 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="alert_on_absent" class="rounded"> Alert parents on absent</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="alert_on_late" class="rounded"> Alert parents on late</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="alert_on_excused" class="rounded"> Alert parents on excused</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="biometric_enabled" class="rounded"> Enable biometric API</label>
        <div><label class="text-sm">QR session validity (hours)</label><input wire:model="qr_session_hours" type="number" min="1" max="24" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white">Save settings</button>
    </form>
    @endif
</div>
