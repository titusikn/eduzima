<?php

namespace App\Livewire\Platform;

use App\Enums\PlatformBroadcastAudience;
use App\Enums\PlatformStaffFilter;
use App\Enums\PlatformStudentFilter;
use App\Services\PlatformActivityLogService;
use App\Services\PlatformBroadcastService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Platform Broadcasts')]
class PlatformBroadcastIndex extends Component
{
    use WithPagination;

    public string $audience = PlatformBroadcastAudience::All->value;

    public string $studentFilter = PlatformStudentFilter::All->value;

    public string $staffFilter = PlatformStaffFilter::All->value;

    public string $subject = '';

    public string $body = '';

    public ?int $recipientPreview = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $this->refreshRecipientPreview();
    }

    public function updatedAudience(): void
    {
        $this->resetPage();
        $this->refreshRecipientPreview();
    }

    public function updatedStudentFilter(): void
    {
        $this->refreshRecipientPreview();
    }

    public function updatedStaffFilter(): void
    {
        $this->refreshRecipientPreview();
    }

    public function refreshRecipientPreview(): void
    {
        $broadcasts = app(PlatformBroadcastService::class);

        $this->recipientPreview = $broadcasts->recipientCount(
            PlatformBroadcastAudience::from($this->audience),
            $this->currentStudentFilter(),
            $this->currentStaffFilter(),
        );
    }

    public function send(PlatformBroadcastService $broadcasts): void
    {
        $this->validate([
            'subject' => 'required|string|max:255',
            'body' => 'required|string|max:50000',
            'audience' => 'required|in:'.implode(',', array_column(PlatformBroadcastAudience::cases(), 'value')),
            'studentFilter' => 'nullable|in:'.implode(',', array_column(PlatformStudentFilter::cases(), 'value')),
            'staffFilter' => 'nullable|in:'.implode(',', array_column(PlatformStaffFilter::cases(), 'value')),
        ]);

        $audience = PlatformBroadcastAudience::from($this->audience);
        $count = $broadcasts->recipientCount(
            $audience,
            $this->currentStudentFilter(),
            $this->currentStaffFilter(),
        );

        if ($count === 0) {
            $this->dispatch('toast', type: 'error', message: 'No recipients match the selected filters.');

            return;
        }

        $broadcast = $broadcasts->send(
            auth()->user(),
            $this->subject,
            $this->body,
            $audience,
            $this->currentStudentFilter(),
            $this->currentStaffFilter(),
        );

        app(PlatformActivityLogService::class)->log(
            "Sent email broadcast: {$broadcast->subject}",
            $broadcast,
            [
                'audience' => $audience->value,
                'sent_count' => $broadcast->sent_count,
                'failed_count' => $broadcast->failed_count,
            ],
        );

        $this->reset(['subject', 'body']);
        $this->audience = PlatformBroadcastAudience::All->value;
        $this->studentFilter = PlatformStudentFilter::All->value;
        $this->staffFilter = PlatformStaffFilter::All->value;
        $this->refreshRecipientPreview($broadcasts);

        $message = "Broadcast sent to {$broadcast->sent_count} recipient(s).";
        if ($broadcast->failed_count > 0) {
            $message .= " {$broadcast->failed_count} failed.";
        }
        $this->dispatch('toast', type: 'success', message: $message);
    }

    protected function currentStudentFilter(): ?PlatformStudentFilter
    {
        $audience = PlatformBroadcastAudience::from($this->audience);
        if (! $audience->usesStudentFilter()) {
            return null;
        }

        return PlatformStudentFilter::from($this->studentFilter);
    }

    protected function currentStaffFilter(): ?PlatformStaffFilter
    {
        $audience = PlatformBroadcastAudience::from($this->audience);
        if (! $audience->usesStaffFilter()) {
            return null;
        }

        return PlatformStaffFilter::from($this->staffFilter);
    }

    public function render(PlatformBroadcastService $broadcasts)
    {
        $audienceEnum = PlatformBroadcastAudience::from($this->audience);

        return view('livewire.platform.platform-broadcast-index', [
            'audiences' => PlatformBroadcastAudience::cases(),
            'studentFilters' => PlatformStudentFilter::cases(),
            'staffFilters' => PlatformStaffFilter::cases(),
            'showStudentFilter' => $audienceEnum->usesStudentFilter(),
            'showStaffFilter' => $audienceEnum->usesStaffFilter(),
            'history' => $broadcasts->paginateHistory(8),
        ]);
    }
}
