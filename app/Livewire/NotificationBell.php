<?php

namespace App\Livewire;

use App\Services\InAppNotificationService;
use Livewire\Component;

class NotificationBell extends Component
{
    public function markRead(string $id, InAppNotificationService $notifications): void
    {
        if (auth()->user()) {
            $notifications->markRead(auth()->user(), $id);
        }
    }

    public function markAllRead(InAppNotificationService $notifications): void
    {
        if (auth()->user()) {
            $notifications->markAllRead(auth()->user());
        }
    }

    public function render(InAppNotificationService $notifications): mixed
    {
        $user = auth()->user();

        if (! $user) {
            return view('livewire.notification-bell', [
                'unreadCount' => 0,
                'recent' => collect(),
                'indexRoute' => null,
            ]);
        }

        return view('livewire.notification-bell', [
            'unreadCount' => $notifications->unreadCount($user),
            'recent' => $notifications->recent($user),
            'indexRoute' => $notifications->indexRouteFor($user),
        ]);
    }
}
