<?php

namespace App\Portal\Livewire;

use App\Portal\Models\PortalCommunityMessage;
use App\Portal\Services\PortalCommunityService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('Community')]
class CommunityFeed extends Component
{
    public string $body = '';

    public bool $chatEnabled = true;

    public int $lastMessageId = 0;

    public function mount(PortalCommunityService $community): void
    {
        abort_unless(auth('portal')->user()?->hasPortalPermission('community.participate'), 403);
        $this->chatEnabled = auth('portal')->user()->wantsCommunityChat();
        $this->lastMessageId = (int) ($community->chatMessages()->last()->id ?? 0);
    }

    public function pollMessages(PortalCommunityService $community): void
    {
        $latest = $community->chatMessages()->last();

        if ($latest && $latest->id > $this->lastMessageId) {
            if ($latest->user_id !== auth('portal')->id()) {
                $this->dispatch('community-new-message');
            }
            $this->lastMessageId = (int) $latest->id;
        }
    }

    public function toggleChat(PortalCommunityService $community): void
    {
        $this->chatEnabled = ! $this->chatEnabled;
        $community->setChatPreference(auth('portal')->user(), $this->chatEnabled);

        session()->flash('status', $this->chatEnabled
            ? 'Community messages enabled.'
            : 'Community messages turned off. You will not see or receive chat messages.');
    }

    public function send(PortalCommunityService $community, string $body = ''): void
    {
        $this->body = trim($body);

        $this->validate([
            'body' => 'required|string|max:5000',
        ]);

        try {
            $community->postMessage(auth('portal')->user(), $this->body);
            $this->body = '';
            $this->dispatch('community-message-sent');
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function deleteMessage(string $uuid, PortalCommunityService $community): void
    {
        $message = PortalCommunityMessage::query()->where('uuid', $uuid)->firstOrFail();

        try {
            $community->deleteMessage(auth('portal')->user(), $message);
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render(PortalCommunityService $community): mixed
    {
        return view('portal.livewire.community-feed', [
            'messages' => $this->chatEnabled ? $community->chatMessages() : collect(),
            'canModerate' => auth('portal')->user()->hasPortalPermission('community.moderate'),
        ]);
    }
}
