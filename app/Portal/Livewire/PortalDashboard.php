<?php

namespace App\Portal\Livewire;

use App\Portal\Services\PortalDashboardService;
use App\Portal\Services\PortalSettingsService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('Dashboard')]
class PortalDashboard extends Component
{
    public function mount(): void
    {
        abort_unless(auth('portal')->check(), 403);

        $user = auth('portal')->user();
        if ($user->role->isStaff() && ! request()->boolean('preview')) {
            $this->redirect(route($user->portalDashboardRoute()), navigate: true);
        }
    }

    public function render(PortalDashboardService $dashboard, PortalSettingsService $settings): mixed
    {
        $user = auth('portal')->user();
        $overview = $dashboard->overview($user);

        return view('portal.livewire.dashboard', [
            'user' => $user,
            'overview' => $overview,
            'modules' => config('cbt_portal.modules', []),
            'announcement' => $settings->getString('announcement'),
        ]);
    }
}
