<?php

namespace App\Livewire\Admin;

use App\Models\SubscriptionPlan;
use App\Services\DashboardService;
use App\Services\SchoolSettingsService;
use App\Services\SubscriptionReminderService;
use App\Services\SubscriptionService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Dashboard')]
class Dashboard extends Component
{
    public function render(
        DashboardService $dashboard,
        SchoolSettingsService $settings,
        SubscriptionService $subscriptions,
        SubscriptionReminderService $billingReminders,
    ) {
        $school = $settings->currentSchool();
        $subscription = $school ? $subscriptions->resolveSubscription($school) : null;
        $currentPlan = $school ? $subscriptions->planForSchool($school) : null;
        $highestPlan = SubscriptionPlan::where('is_active', true)->orderByDesc('sort_order')->first();
        $nextPlan = null;

        if ($currentPlan) {
            $nextPlan = SubscriptionPlan::where('is_active', true)
                ->where('sort_order', '>', $currentPlan->sort_order)
                ->orderBy('sort_order')
                ->first();
        }

        $billingAlerts = $billingReminders->billingAlertsForSchool($school);

        return view('livewire.admin.dashboard', [
            'stats' => $dashboard->stats($school),
            'chart' => $dashboard->chartData($school),
            'school' => $school,
            'subscription' => $subscription,
            'currentPlan' => $currentPlan,
            'highestPlan' => $highestPlan,
            'nextPlan' => $nextPlan,
            'billingAlerts' => $billingAlerts,
        ]);
    }
}
