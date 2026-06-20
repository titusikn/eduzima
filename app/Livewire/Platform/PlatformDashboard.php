<?php

namespace App\Livewire\Platform;

use App\Enums\SchoolStatus;
use App\Enums\SubscriptionStatus;
use App\Models\PlatformInvoice;
use App\Models\School;
use App\Models\Subscription;
use App\Services\PlatformStatsService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Platform Dashboard')]
class PlatformDashboard extends Component
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
    }

    public function render(PlatformStatsService $stats)
    {
        $userCounts = $stats->userRoleCounts();

        return view('livewire.platform.platform-dashboard', [
            'totalSchools' => School::count(),
            'activeSchools' => School::where('status', SchoolStatus::Active)->count(),
            'trialSchools' => School::where('status', SchoolStatus::Trial)->count(),
            'suspendedSchools' => School::where('status', SchoolStatus::Suspended)->count(),
            'activeSubscriptions' => Subscription::whereIn('status', [
                SubscriptionStatus::Active,
                SubscriptionStatus::Trialing,
            ])->count(),
            'pendingInvoices' => PlatformInvoice::where('status', 'pending')->count(),
            'recentSchools' => School::with('subscriptionPlan')->latest()->limit(6)->get(),
            'userCounts' => $userCounts,
            'totalPeople' => $stats->totalPlatformPeople(),
        ]);
    }
}
