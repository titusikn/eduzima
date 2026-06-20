<?php

namespace App\Portal\Livewire;

use App\Portal\Models\PortalCommunityNotification;
use App\Portal\Services\PortalCommunityService;
use Illuminate\Support\Collection;
use Livewire\Attributes\On;
use Livewire\Component;

class CommunityNotificationBell extends Component
{
    public int $unreadCount = 0;

    /** @var Collection<int, PortalCommunityNotification> */
    public Collection $items;

    public function mount(PortalCommunityService $community): void
    {
        $this->items = collect();
        $this->loadNotifications($community);
    }

    #[On('portal-notification-received')]
    public function refreshNotifications(PortalCommunityService $community): void
    {
        $this->loadNotifications($community);
    }

    public function loadNotifications(PortalCommunityService $community): void
    {
        $user = auth('portal')->user();

        if (! $user) {
            $this->unreadCount = 0;
            $this->items = collect();

            return;
        }

        $this->unreadCount = $community->unreadCount($user);
        $this->items = $community->recentNotifications($user, 10);
    }

    public function markRead(string $uuid, PortalCommunityService $community): void
    {
        $notification = PortalCommunityNotification::query()
            ->where('uuid', $uuid)
            ->where('user_id', auth('portal')->id())
            ->firstOrFail();

        $community->markRead($notification);
        $this->loadNotifications($community);
    }

    public function markAllRead(PortalCommunityService $community): void
    {
        $community->markAllRead(auth('portal')->user());
        $this->loadNotifications($community);
    }

    public function render(): mixed
    {
        return view('portal.livewire.community-notification-bell');
    }
}
