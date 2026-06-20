<?php

namespace App\Livewire\Parent;

use App\Services\ParentPortalService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Notifications')]
class ParentNotifications extends Component
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->parentProfile, 403);
    }

    public function markRead(string $id, ParentPortalService $portal): void
    {
        $portal->markNotificationRead(auth()->user(), $id);
    }

    public function markAllRead(ParentPortalService $portal): void
    {
        auth()->user()->unreadNotifications->markAsRead();
        $this->dispatch('toast', type: 'success', message: 'All notifications marked as read.');
    }

    public function render(ParentPortalService $portal): mixed
    {
        return view('livewire.parent.parent-notifications', [
            'notifications' => $portal->notificationsFor(auth()->user(), 50),
        ]);
    }
}
