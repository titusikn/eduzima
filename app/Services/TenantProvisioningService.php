<?php

namespace App\Services;

use App\Enums\DatabaseStrategy;
use App\Enums\RoleName;
use App\Enums\SchoolStatus;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TenantProvisioningService
{
    public function __construct(
        protected SubscriptionService $subscriptions,
        protected SchoolConfigurationService $configuration,
        protected PlanLimitService $limits,
        protected UserEmailService $userEmail,
    ) {}

    /**
     * @param  array<string, mixed>  $schoolData
     * @param  array<string, mixed>  $adminData
     */
    public function onboard(array $schoolData, array $adminData, ?string $planCode = null): array
    {
        return DB::transaction(function () use ($schoolData, $adminData, $planCode) {
            $slug = $schoolData['slug'] ?? Str::slug($schoolData['name']);

            $school = School::query()->create([
                'name' => $schoolData['name'],
                'slug' => $this->uniqueSlug($slug),
                'email' => $schoolData['email'] ?? null,
                'phone' => $schoolData['phone'] ?? null,
                'address' => $schoolData['address'] ?? null,
                'city' => $schoolData['city'] ?? null,
                'state' => $schoolData['state'] ?? null,
                'country' => $schoolData['country'] ?? 'US',
                'status' => SchoolStatus::Trial,
                'database_strategy' => DatabaseStrategy::Shared,
                'admission_enabled' => false,
                'registration_enabled' => false,
                'onboarded_at' => now(),
            ]);

            $plan = SubscriptionPlan::query()
                ->where('code', $planCode ?? config('saas.default_plan_code'))
                ->where('is_active', true)
                ->firstOrFail();

            $subscription = $this->subscriptions->startTrial($school, $plan);

            $this->userEmail->assertAvailable($adminData['email']);

            $admin = User::withoutGlobalScopes()->create([
                'school_id' => $school->id,
                'name' => $adminData['name'],
                'email' => $this->userEmail->normalize($adminData['email']),
                'password' => Hash::make($adminData['password']),
                'phone' => $adminData['phone'] ?? null,
                'email_verified_at' => now(),
            ]);

            $admin->assignRole(RoleName::SchoolAdmin->value);

            $this->seedDefaultAcademicStructure($school);
            $this->seedDefaultSettings($school);

            app()->instance('currentSchool', $school);
            session(['branding_school_id' => $school->id]);

            $this->limits->snapshotUsage($school);

            activity()
                ->performedOn($school)
                ->causedBy($admin)
                ->log('Tenant onboarded');

            return [
                'school' => $school->fresh(['subscriptionPlan']),
                'admin' => $admin,
                'subscription' => $subscription,
            ];
        });
    }

    protected function uniqueSlug(string $slug): string
    {
        $base = Str::slug($slug) ?: 'school';
        $candidate = $base;
        $i = 1;

        while (School::withTrashed()->where('slug', $candidate)->exists()) {
            $candidate = $base.'-'.$i;
            $i++;
        }

        return $candidate;
    }

    protected function seedDefaultAcademicStructure(School $school): void
    {
        $year = AcademicYear::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'name' => now()->year.'-'.(now()->year + 1),
            'start_date' => now()->startOfYear(),
            'end_date' => now()->endOfYear(),
            'is_current' => true,
        ]);

        $class = SchoolClass::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'name' => 'Grade 1',
            'code' => 'G1',
        ]);

        Section::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'class_id' => $class->id,
            'name' => 'Section A',
            'room' => '101',
        ]);
    }

    protected function seedDefaultSettings(School $school): void
    {
        $this->configuration->updateGrading($school, $this->configuration->defaultGrading());
        $this->configuration->updateSms($school, $this->configuration->defaultSms());
        $this->configuration->updateEmail($school, array_merge($this->configuration->defaultEmail(), [
            'from_name' => $school->name,
            'from_address' => $school->email,
        ]));
        $this->configuration->updateCurrency($school, $this->configuration->defaultCurrency());
        $this->configuration->updateLanding($school, $this->configuration->defaultLanding($school));
    }
}
