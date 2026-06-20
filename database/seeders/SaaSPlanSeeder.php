<?php

namespace Database\Seeders;

use App\Enums\SchoolStatus;
use App\Models\School;
use App\Models\SubscriptionPlan;
use App\Services\SubscriptionService;
use Illuminate\Database\Seeder;

class SaaSPlanSeeder extends Seeder
{
    public function run(): void
    {
        $currency = config('saas.currency', 'USD');

        $plans = [
            [
                'code' => 'trial',
                'name' => 'Trial',
                'description' => '14-day evaluation with core modules',
                'currency' => $currency,
                'price_monthly' => 0,
                'price_6_months' => 0,
                'price_yearly' => 0,
                'price_2_years' => 0,
                'price_5_years' => 0,
                'trial_days' => 14,
                'limits' => ['students' => 50, 'teachers' => 5, 'users' => 15, 'parents' => 30, 'emails_per_month' => 200, 'sms_per_month' => 50],
                'features' => ['admissions', 'attendance', 'results'],
                'sort_order' => 1,
            ],
            [
                'code' => 'starter',
                'name' => 'Starter',
                'description' => 'Small schools getting started',
                'currency' => $currency,
                'price_monthly' => 49,
                'price_6_months' => 279,
                'price_yearly' => 490,
                'price_2_years' => 930,
                'price_5_years' => 2190,
                'trial_days' => 14,
                'limits' => ['students' => 200, 'teachers' => 20, 'users' => 50, 'parents' => 100, 'emails_per_month' => 2000, 'sms_per_month' => 500],
                'features' => ['admissions', 'attendance', 'results', 'finance', 'communications'],
                'sort_order' => 2,
            ],
            [
                'code' => 'professional',
                'name' => 'Professional',
                'description' => 'Growing schools with full modules',
                'currency' => $currency,
                'price_monthly' => 149,
                'price_6_months' => 849,
                'price_yearly' => 1490,
                'price_2_years' => 2830,
                'price_5_years' => 6690,
                'trial_days' => 14,
                'limits' => ['students' => 1000, 'teachers' => 80, 'users' => 200, 'parents' => 500, 'emails_per_month' => 10000, 'sms_per_month' => 3000],
                'features' => ['admissions', 'attendance', 'results', 'finance', 'cbt', 'communications', 'timetable'],
                'sort_order' => 3,
            ],
            [
                'code' => 'enterprise',
                'name' => 'Enterprise',
                'description' => 'Large institutions — dedicated DB option',
                'currency' => $currency,
                'price_monthly' => 399,
                'price_6_months' => 2275,
                'price_yearly' => 3990,
                'price_2_years' => 7580,
                'price_5_years' => 17950,
                'trial_days' => 30,
                'limits' => ['students' => null, 'teachers' => null, 'users' => null, 'parents' => null, 'emails_per_month' => null, 'sms_per_month' => null],
                'features' => ['all'],
                'allows_dedicated_database' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::query()->updateOrCreate(
                ['code' => $plan['code']],
                $plan,
            );
        }

        $demo = School::where('slug', 'demo-academy')->first();
        $trialPlan = SubscriptionPlan::where('code', 'trial')->first();

        if ($demo && $trialPlan && ! $demo->subscriptions()->exists()) {
            app(SubscriptionService::class)->startTrial($demo, $trialPlan);
            $demo->update(['status' => SchoolStatus::Active]);
        }
    }
}
