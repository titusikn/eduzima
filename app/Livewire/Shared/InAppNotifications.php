<?php

namespace App\Livewire\Shared;

use App\Services\InAppNotificationService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Notifications')]
class InAppNotifications extends Component
{
    use WithPagination;

    public function markRead(string $id, InAppNotificationService $notifications): void
    {
        $notifications->markRead(auth()->user(), $id);
    }

    public function markAllRead(InAppNotificationService $notifications): void
    {
        $notifications->markAllRead(auth()->user());
        $this->dispatch('toast', type: 'success', message: 'All notifications marked as read.');
    }

    public function render(InAppNotificationService $notifications): mixed
    {
        return view('livewire.shared.in-app-notifications', [
            'notifications' => $notifications->paginated(auth()->user()),
        ]);
    }
}
