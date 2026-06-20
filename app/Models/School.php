<?php

namespace App\Models;

use App\Enums\DatabaseStrategy;
use App\Enums\SchoolStatus;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class School extends BaseModel
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'email', 'phone', 'address', 'city', 'state', 'country',
        'postal_code', 'logo', 'website', 'status', 'admission_enabled', 'registration_enabled',
        'settings', 'trial_ends_at', 'subscription_plan_id', 'database_strategy',
        'database_connection', 'onboarded_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => SchoolStatus::class,
            'admission_enabled' => 'boolean',
            'registration_enabled' => 'boolean',
            'settings' => 'array',
            'trial_ends_at' => 'datetime',
            'database_strategy' => DatabaseStrategy::class,
            'onboarded_at' => 'datetime',
        ];
    }

    public function subscriptionPlan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)
            ->whereIn('status', ['active', 'trialing'])
            ->latestOfMany();
    }

    public function platformInvoices(): HasMany
    {
        return $this->hasMany(PlatformInvoice::class);
    }

    public function usageSnapshots(): HasMany
    {
        return $this->hasMany(TenantUsageSnapshot::class);
    }

    public function usesDedicatedDatabase(): bool
    {
        return $this->database_strategy === DatabaseStrategy::Dedicated
            && filled($this->database_connection);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function admissions(): HasMany
    {
        return $this->hasMany(Admission::class);
    }

    public function academicYears(): HasMany
    {
        return $this->hasMany(AcademicYear::class);
    }

    public function academicSessions(): HasMany
    {
        return $this->hasMany(AcademicSession::class);
    }

    public function academicTerms(): HasMany
    {
        return $this->hasMany(AcademicTerm::class);
    }

    public function schoolSettings(): HasMany
    {
        return $this->hasMany(Setting::class);
    }

    public function logoUrl(): ?string
    {
        if (! $this->logo) {
            return null;
        }

        if (Storage::disk('public')->exists($this->logo)) {
            return asset('storage/'.$this->logo);
        }

        return null;
    }

    public function brandInitial(): string
    {
        return strtoupper(substr($this->name, 0, 1));
    }
}
