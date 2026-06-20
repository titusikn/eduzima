<?php

namespace App\Portal\Livewire\Admin;

use App\Portal\Enums\PortalPermission;
use App\Portal\Services\PortalActivityLogService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.portal')]
#[Title('Admin Activity Log')]
class PortalActivityLogs extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    public function mount(): void
    {
        abort_unless(
            auth('portal')->user()?->hasPortalPermission(PortalPermission::SystemSettings),
            403
        );
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render(PortalActivityLogService $activityLog): mixed
    {
        return view('portal.livewire.admin.activity-logs', [
            'logs' => $activityLog->paginate($this->search ?: null),
        ]);
    }
}
