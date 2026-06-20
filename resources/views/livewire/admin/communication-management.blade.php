<div>
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold">Communications</h2>
            <p class="text-sm text-slate-500">SMS, email, in-app alerts, broadcasts, PTA & events</p>
        </div>
        @if($canManage)
        <div class="flex flex-wrap gap-2">
            <button wire:click="openCompose('broadcast')" type="button" class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white">New broadcast</button>
            <button wire:click="openCompose('pta')" type="button" class="rounded-lg border border-indigo-300 px-3 py-2 text-sm font-medium text-indigo-700 dark:border-indigo-700 dark:text-indigo-300">PTA notice</button>
            <button wire:click="openCompose('event')" type="button" class="rounded-lg border border-emerald-300 px-3 py-2 text-sm font-medium text-emerald-700 dark:border-emerald-700 dark:text-emerald-300">Event</button>
        </div>
        @endif
    </div>

    <div class="mb-6 flex flex-wrap gap-2 border-b border-slate-200 pb-2 dark:border-slate-700">
        @foreach(['overview'=>'Overview','broadcasts'=>'Broadcasts','pta'=>'PTA','events'=>'Events','history'=>'History','logs'=>'Delivery logs','settings'=>'Settings'] as $k=>$l)
        <button wire:click="$set('tab', '{{ $k }}')" type="button" class="rounded-lg px-3 py-1.5 text-sm font-medium {{ $tab===$k ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100 dark:hover:bg-slate-800' }}">{{ $l }}</button>
        @endforeach
    </div>

    @if($commQuota)
    <div class="mb-6 grid gap-4 md:grid-cols-2">
        @foreach([
            ['label' => 'Platform emails this month', 'key' => 'emails_per_month', 'settings' => 'admin.school-settings'],
            ['label' => 'Platform SMS this month', 'key' => 'sms_per_month', 'settings' => 'admin.school-settings'],
        ] as $item)
        @php $metric = $commQuota[$item['key']]; @endphp
        <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-sm font-medium">{{ $item['label'] }}</p>
            @if(! $metric['uses_platform'])
                <p class="mt-2 text-sm text-emerald-700 dark:text-emerald-300">Using your school SMTP/SMS settings — not counted against the plan.</p>
                <a href="{{ route($item['settings']) }}" wire:navigate class="mt-2 inline-block text-xs font-medium text-indigo-600 hover:underline">Manage school settings</a>
            @else
                <p class="mt-2 text-2xl font-bold">{{ number_format($metric['used']) }}@if($metric['limit']) <span class="text-base font-normal text-slate-500">/ {{ number_format($metric['limit']) }}</span>@else <span class="text-base font-normal text-slate-500">/ Unlimited</span>@endif</p>
                @if($metric['limit'] && $metric['remaining'] === 0)
                    <p class="mt-2 text-sm text-rose-700 dark:text-rose-300">{{ \App\Services\CommunicationQuotaService::LIMIT_MESSAGE }}</p>
                @endif
                <p class="mt-2 text-xs text-slate-500">Add SMTP/SMS under <a href="{{ route('admin.school-settings') }}" wire:navigate class="font-medium text-indigo-600 hover:underline">School Settings</a> to send with your own gateway.</p>
            @endif
        </div>
        @endforeach
    </div>
    @endif

    @if($showCompose && $canManage)
    <div class="mb-6 rounded-2xl border border-indigo-200 bg-indigo-50/50 p-6 dark:border-indigo-900">
        <h3 class="font-semibold">Compose {{ ucfirst($compose_type) }}</h3>
        <form wire:submit="send" class="mt-4 grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><label class="text-sm font-medium">Title *</label><input wire:model="compose_title" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            <div class="sm:col-span-2"><label class="text-sm font-medium">Message *</label><textarea wire:model="compose_body" rows="5" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></textarea></div>
            <div><label class="text-sm font-medium">Audience *</label><select wire:model="compose_audience" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">@foreach($audiences as $a)<option value="{{ $a->value }}">{{ $a->label() }}</option>@endforeach</select></div>
            @if($compose_audience==='section_parents')
            <div><label class="text-sm font-medium">Class arm *</label><select wire:model="compose_section_id" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"><option value="">Select</option>@foreach($sections as $sec)<option value="{{ $sec->id }}">{{ $sec->schoolClass?->name }} — {{ $sec->name }}</option>@endforeach</select></div>
            @endif
            @if($compose_type==='event')
            <div><label class="text-sm font-medium">Starts *</label><input wire:model="compose_event_starts" type="datetime-local" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            <div><label class="text-sm font-medium">Ends</label><input wire:model="compose_event_ends" type="datetime-local" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            <div class="sm:col-span-2"><label class="text-sm font-medium">Location</label><input wire:model="compose_event_location" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800"></div>
            @endif
            <div class="sm:col-span-2">
                <p class="text-sm font-medium">Delivery channels</p>
                <p class="mt-1 text-xs text-slate-500">In-app notifications are always sent (bell icon & notifications page).</p>
                <div class="mt-2 flex flex-wrap gap-4">
                    <label class="flex items-center gap-2 text-sm text-slate-500">
                        <input type="checkbox" checked disabled class="rounded"> In-app (always on)
                    </label>
                    @foreach($channelOptions as $ch)
                    @if($ch->value !== 'database')
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="compose_channels" value="{{ $ch->value }}" class="rounded"> {{ $ch->label() }} (optional)</label>
                    @endif
                    @endforeach
                </div>
            </div>
            <div class="flex gap-3 sm:col-span-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Send now</button>
                <button type="button" wire:click="$set('showCompose', false)" class="rounded-lg border px-4 py-2 text-sm dark:border-slate-600">Cancel</button>
            </div>
        </form>
    </div>
    @endif

    @if($tab==='overview' && !empty($overview))
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach([['Campaigns sent',$overview['total_sent']],['PTA notices',$overview['pta']],['Events',$overview['events']],['Broadcasts',$overview['broadcasts']],['Deliveries OK',$overview['deliveries_sent']],['Failed',$overview['deliveries_failed']]] as [$l,$v])
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"><p class="text-sm text-slate-500">{{ $l }}</p><p class="mt-1 text-2xl font-bold">{{ $v }}</p></div>
        @endforeach
    </div>
    <p class="mt-4 text-sm text-slate-500">SMS: @foreach($availableSms as $p){{ $p->label() }}@if(!$loop->last), @endif @endforeach</p>
    @endif

    @if($announcements?->count())
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <table class="min-w-full text-sm"><thead class="bg-slate-50 dark:bg-slate-800"><tr><th class="px-4 py-3 text-left">Title</th><th class="px-4 py-3 text-left">Type</th><th class="px-4 py-3 text-left">Channels</th><th class="px-4 py-3 text-left">Recipients</th><th class="px-4 py-3 text-left">Sent</th></tr></thead>
        <tbody class="divide-y dark:divide-slate-800">
            @foreach($announcements as $a)
            <tr>
                <td class="px-4 py-3 font-medium">{{ $a->title }}</td>
                <td class="px-4 py-3">{{ $a->type->label() }}</td>
                <td class="px-4 py-3 text-xs">{{ implode(', ', $a->channels ?? []) }}</td>
                <td class="px-4 py-3">{{ $a->recipients_count }}</td>
                <td class="px-4 py-3">{{ $a->sent_at?->format('M j, Y H:i') ?? '—' }}</td>
            </tr>
            @endforeach
        </tbody></table>
        <div class="border-t px-4 py-2">{{ $announcements->links() }}</div>
    </div>
    @elseif(in_array($tab, ['pta','events','broadcasts','history']))
    <p class="text-slate-500">No messages yet.</p>
    @endif

    @if($tab==='logs' && $deliveries)
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <table class="min-w-full text-sm"><thead class="bg-slate-50 dark:bg-slate-800"><tr><th class="px-4 py-3 text-left">Campaign</th><th class="px-4 py-3 text-left">User</th><th class="px-4 py-3 text-left">Channel</th><th class="px-4 py-3 text-left">Status</th></tr></thead>
        <tbody class="divide-y dark:divide-slate-800">
            @forelse($deliveries as $d)
            <tr>
                <td class="px-4 py-3">{{ $d->announcement?->title }}</td>
                <td class="px-4 py-3">{{ $d->user?->name }}</td>
                <td class="px-4 py-3">{{ $d->channel }}</td>
                <td class="px-4 py-3"><span class="{{ $d->status->value==='sent' ? 'text-emerald-600' : ($d->status->value==='failed' ? 'text-rose-600' : 'text-slate-500') }}">{{ $d->status->label() }}</span></td>
            </tr>
            @empty<tr><td colspan="4" class="px-4 py-6 text-slate-500">No delivery logs yet.</td></tr>@endforelse
        </tbody></table>
        <div class="border-t px-4 py-2">{{ $deliveries->links() }}</div>
    </div>
    @endif

    @if($tab==='settings' && $canManage)
    <form wire:submit="saveSettings" class="max-w-lg space-y-4 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        <p class="rounded-lg bg-indigo-50 px-3 py-2 text-sm text-indigo-800 dark:bg-indigo-950 dark:text-indigo-200">In-app notifications are always enabled for all users.</p>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="settings_email_enabled" class="rounded"> Also send email (optional)</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="settings_sms_enabled" class="rounded"> Enable SMS (Twilio / Termii)</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="settings_whatsapp_enabled" class="rounded"> Enable WhatsApp (API-ready)</label>
        <div><label class="text-sm">Default SMS provider</label><select wire:model="settings_sms_provider" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800">@foreach($smsProviders as $p)<option value="{{ $p->value }}">{{ $p->label() }}</option>@endforeach</select></div>
        <div><label class="text-sm">Sender name (SMS)</label><input wire:model="settings_sender_name" class="mt-1 w-full rounded-lg border-slate-300 dark:bg-slate-800" placeholder="Demo Academy"></div>
        <p class="text-xs text-slate-500">Configure API keys in <code>.env</code> (TWILIO_*, TERMII_*, WHATSAPP_*).</p>
        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white">Save settings</button>
    </form>
    @endif
</div>
