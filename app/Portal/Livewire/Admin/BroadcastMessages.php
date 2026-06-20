<?php

namespace App\Portal\Livewire\Admin;

use App\Portal\Enums\PortalBroadcastAudience;
use App\Portal\Enums\PortalPermission;
use App\Portal\Services\PortalBroadcastService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.portal')]
#[Title('Broadcast Messages')]
class BroadcastMessages extends Component
{
    use WithPagination;

    public string $audience = 'students';

    public string $title = '';

    public string $body = '';

    public string $link = '';

    public bool $notifyInApp = true;

    public bool $notifyEmail = false;

    public function mount(): void
    {
        abort_unless(
            auth('portal')->user()?->hasPortalPermission(PortalPermission::SendBroadcasts),
            403
        );
    }

    public function send(PortalBroadcastService $broadcasts): void
    {
        $actor = auth('portal')->user();
        abort_unless($actor?->hasPortalPermission(PortalPermission::SendBroadcasts), 403);

        $validated = $this->validate([
            'audience' => ['required', Rule::enum(PortalBroadcastAudience::class)],
            'title' => 'required|string|max:150',
            'body' => 'required|string|max:2000',
            'link' => 'nullable|url|max:255',
            'notifyInApp' => 'boolean',
            'notifyEmail' => 'boolean',
        ], [
            'notifyInApp' => 'delivery channel',
            'notifyEmail' => 'delivery channel',
        ]);

        if (! $validated['notifyInApp'] && ! $validated['notifyEmail']) {
            $this->addError('notifyInApp', 'Select at least one delivery channel — in-app notification, email, or both.');

            return;
        }

        $audience = PortalBroadcastAudience::from($validated['audience']);

        if ($validated['notifyEmail'] && $broadcasts->emailRecipientCount($audience) === 0) {
            $this->addError('notifyEmail', 'No recipients in this audience have a registered email address.');

            return;
        }

        $broadcast = $broadcasts->send(
            $actor,
            $audience,
            $validated['title'],
            $validated['body'],
            $validated['link'] ?: null,
            $validated['notifyInApp'],
            $validated['notifyEmail'],
        );

        $this->reset(['title', 'body', 'link']);
        $this->notifyInApp = true;
        $this->notifyEmail = false;
        $this->resetPage();

        $parts = [];

        if ($broadcast->notify_in_app) {
            $parts[] = "{$broadcast->recipients_count} in-app notification".
                ($broadcast->recipients_count === 1 ? '' : 's');
        }

        if ($broadcast->notify_email) {
            $parts[] = "{$broadcast->emails_queued_count} email".
                ($broadcast->emails_queued_count === 1 ? '' : 's').' sent';
        }

        session()->flash('status', 'Broadcast sent: '.implode(' · ', $parts).'.');
    }

    public function render(PortalBroadcastService $broadcasts): mixed
    {
        return view('portal.livewire.admin.broadcasts', [
            'audiences' => $broadcasts->audienceOptions(),
            'broadcasts' => $broadcasts->history(),
        ]);
    }
}
