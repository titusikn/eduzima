<?php

namespace App\Livewire\Platform;

use App\Services\PlatformActivityLogService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Super Admin Activity Log')]
class PlatformActivityLogIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render(PlatformActivityLogService $activityLog)
    {
        return view('livewire.platform.platform-activity-log-index', [
            'entries' => $activityLog->paginate($this->search !== '' ? $this->search : null),
            'activityLog' => $activityLog,
        ]);
    }
}
