<?php

namespace App\Livewire\Admin;

use App\Enums\AnnouncementType;
use App\Enums\CommunicationAudience;
use App\Enums\CommunicationChannel;
use App\Enums\SmsProvider;
use App\Models\Section;
use App\Services\CommunicationService;
use App\Services\CommunicationQuotaService;
use App\Services\SchoolSettingsService;
use App\Services\SmsGatewayService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Communications')]
class CommunicationManagement extends Component
{
    use WithPagination;

    #[Url]
    public string $tab = 'overview';

    public bool $showCompose = false;

    public string $compose_type = 'broadcast';

    public string $compose_title = '';

    public string $compose_body = '';

    /** @var list<string> */
    public array $compose_channels = ['database'];

    public string $compose_audience = 'all_parents';

    public ?int $compose_section_id = null;

    public string $compose_event_starts = '';

    public string $compose_event_ends = '';

    public string $compose_event_location = '';

    public string $settings_sms_provider = 'log';

    public bool $settings_sms_enabled = false;

    public bool $settings_email_enabled = true;

    public bool $settings_whatsapp_enabled = false;

    public string $settings_sender_name = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('communications.view'), 403);

        if ($this->tab === 'settings') {
            $this->loadSettings();
        }
    }

    public function openCompose(string $type = 'broadcast'): void
    {
        abort_unless(auth()->user()?->can('communications.manage'), 403);
        $this->compose_type = $type;
        $this->showCompose = true;
        $this->reset(['compose_title', 'compose_body', 'compose_event_starts', 'compose_event_ends', 'compose_event_location']);
        $this->compose_channels = ['database'];
        $this->compose_audience = match ($type) {
            'pta' => CommunicationAudience::AllParents->value,
            'event' => CommunicationAudience::Everyone->value,
            default => CommunicationAudience::AllParents->value,
        };
    }

    public function send(CommunicationService $communications, SchoolSettingsService $settings): void
    {
        abort_unless(auth()->user()?->can('communications.manage'), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $rules = [
            'compose_title' => 'required|string|max:200',
            'compose_body' => 'required|string|max:10000',
            'compose_channels' => 'required|array|min:1',
            'compose_audience' => 'required',
        ];

        if ($this->compose_type === 'event') {
            $rules['compose_event_starts'] = 'required|date';
        }

        if ($this->compose_audience === CommunicationAudience::SectionParents->value) {
            $rules['compose_section_id'] = 'required|exists:sections,id';
        }

        $this->validate($rules);

        try {
            $announcement = $communications->createAndSend($school, [
                'type' => $this->compose_type,
                'title' => $this->compose_title,
                'body' => $this->compose_body,
                'channels' => $this->compose_channels,
                'audience' => $this->compose_audience,
                'section_id' => $this->compose_section_id,
                'event_starts_at' => $this->compose_event_starts ?: null,
                'event_ends_at' => $this->compose_event_ends ?: null,
                'event_location' => $this->compose_event_location ?: null,
            ], auth()->user());
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?? 'Could not send message.';
            $this->dispatch('toast', type: 'error', message: $message);

            throw $e;
        }

        $this->showCompose = false;
        $this->dispatch('toast', type: 'success', message: "Sent to {$announcement->recipients_count} recipients.");
    }

    public function loadSettings(): void
    {
        $school = app(SchoolSettingsService::class)->currentSchool();
        if (! $school) {
            return;
        }

        $s = app(CommunicationService::class)->settingsForSchool($school->id);
        $this->settings_sms_provider = $s->default_sms_provider->value;
        $this->settings_sms_enabled = $s->sms_enabled;
        $this->settings_email_enabled = $s->email_enabled;
        $this->settings_whatsapp_enabled = $s->whatsapp_enabled;
        $this->settings_sender_name = $s->sender_name ?? '';
    }

    public function updatedTab(): void
    {
        if ($this->tab === 'settings') {
            $this->loadSettings();
        }
    }

    public function saveSettings(CommunicationService $communications, SchoolSettingsService $settings): void
    {
        abort_unless(auth()->user()?->can('communications.manage'), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $communications->saveSettings($school, [
            'default_sms_provider' => $this->settings_sms_provider,
            'sms_enabled' => $this->settings_sms_enabled,
            'email_enabled' => $this->settings_email_enabled,
            'whatsapp_enabled' => $this->settings_whatsapp_enabled,
            'sender_name' => $this->settings_sender_name,
        ]);

        $this->dispatch('toast', type: 'success', message: 'Communication settings saved.');
    }

    public function render(CommunicationService $communications, SchoolSettingsService $settings, SmsGatewayService $sms, CommunicationQuotaService $quota): mixed
    {
        $school = $settings->currentSchool();
        $typeFilter = match ($this->tab) {
            'pta' => AnnouncementType::Pta->value,
            'events' => AnnouncementType::Event->value,
            'broadcasts' => AnnouncementType::Broadcast->value,
            default => null,
        };

        return view('livewire.admin.communication-management', [
            'overview' => $school ? $communications->overview($school->id) : [],
            'announcements' => $school && in_array($this->tab, ['pta', 'events', 'broadcasts', 'history'])
                ? $communications->paginateAnnouncements($school->id, $typeFilter)
                : null,
            'deliveries' => $school && $this->tab === 'logs'
                ? $communications->paginateDeliveries($school->id)
                : null,
            'sections' => $school ? Section::withoutGlobalScopes()->where('school_id', $school->id)->with('schoolClass')->orderBy('name')->get() : collect(),
            'audiences' => CommunicationAudience::cases(),
            'channelOptions' => CommunicationChannel::cases(),
            'types' => AnnouncementType::cases(),
            'smsProviders' => SmsProvider::cases(),
            'availableSms' => $sms->availableProviders(),
            'canManage' => auth()->user()?->can('communications.manage'),
            'commQuota' => $school ? $quota->summary($school) : null,
        ]);
    }
}
