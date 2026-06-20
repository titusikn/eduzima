<?php

namespace App\Portal\Livewire\Admin;

use App\Portal\Enums\PortalUserRole;
use App\Portal\Services\PortalAdminAnalyticsService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('Support Dashboard')]
class PortalSupportDashboard extends Component
{
    public function mount(): void
    {
        $role = auth('portal')->user()?->role;

        abort_unless(
            $role === PortalUserRole::StudentSupport || $role === PortalUserRole::SuperAdmin,
            403
        );
    }

    public function render(PortalAdminAnalyticsService $analytics): mixed
    {
        $user = auth('portal')->user();
        $dashboard = $analytics->supportDashboard();
        $showRevenueSummary = $user->role !== PortalUserRole::StudentSupport;

        return view('portal.livewire.admin.support-dashboard', [
            'user' => $user,
            'showRevenueSummary' => $showRevenueSummary,
            'summary' => $dashboard['summary'],
            'recent' => $dashboard['recent'],
            'currencySymbol' => config('cbt_portal.currency_symbol', '₦'),
        ]);
    }
}
