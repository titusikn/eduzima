<?php

namespace App\Portal\Livewire;

use App\Portal\Models\PortalCommunityNotification;
use App\Portal\Services\PortalCommunityService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.portal')]
#[Title('Notifications')]
class PortalNotifications extends Component
{
    use WithPagination;

    public function mount(): void
    {
        abort_unless(auth('portal')->check(), 403);
    }

    #[On('portal-notification-received')]
    public function refreshInbox(): void
    {
        // Re-render to pick up new notifications.
    }

    public function markRead(string $uuid, PortalCommunityService $community): void
    {
        $notification = PortalCommunityNotification::query()
            ->where('uuid', $uuid)
            ->where('user_id', auth('portal')->id())
            ->firstOrFail();

        $community->markRead($notification);
    }

    public function markAllRead(PortalCommunityService $community): void
    {
        $community->markAllRead(auth('portal')->user());
        session()->flash('status', 'All notifications marked as read.');
    }

    public function render(PortalCommunityService $community): mixed
    {
        $user = auth('portal')->user();

        return view('portal.livewire.notifications', [
            'notifications' => $user ? $community->notifications($user, 20) : collect(),
            'unreadCount' => $user ? $community->unreadCount($user) : 0,
        ]);
    }
}
