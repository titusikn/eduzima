<?php

namespace App\Livewire\Teacher;

use App\Services\TeacherPortalService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Notifications')]
class TeacherNotifications extends Component
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->hasRole('teacher'), 403);
    }

    public function markRead(string $id): void
    {
        auth()->user()->notifications()->where('id', $id)->first()?->markAsRead();
    }

    public function markAllRead(): void
    {
        auth()->user()->unreadNotifications->markAsRead();
        $this->dispatch('toast', type: 'success', message: 'All notifications marked as read.');
    }

    public function render(TeacherPortalService $portal): mixed
    {
        return view('livewire.teacher.teacher-notifications', [
            'notifications' => $portal->notificationsFor(auth()->user(), 50),
        ]);
    }
}
