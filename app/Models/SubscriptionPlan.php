<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends BaseModel
{
    use HasUuid;

    public const BILLING_DURATIONS = [
        'monthly' => ['label' => 'Monthly', 'months' => 1],
        '6_months' => ['label' => '6 Months', 'months' => 6],
        'yearly' => ['label' => '1 Year', 'months' => 12],
        '2_years' => ['label' => '2 Years', 'months' => 24],
        '5_years' => ['label' => '5 Years', 'months' => 60],
    ];

    protected $fillable = [
        'code', 'name', 'description', 'currency',
        'price_monthly', 'price_6_months', 'price_yearly', 'price_2_years', 'price_5_years',
        'trial_days', 'limits', 'features', 'allows_dedicated_database',
        'is_active', 'sort_order',
    ];

    public function formattedMonthlyPrice(): string
    {
        return $this->currency.' '.number_format((float) $this->price_monthly, 2);
    }

    public function formattedYearlyPrice(): string
    {
        return $this->currency.' '.number_format((float) $this->price_yearly, 2);
    }

    public function priceForDuration(string $duration): float
    {
        return match ($duration) {
            'monthly' => (float) $this->price_monthly,
            '6_months' => (float) ($this->price_6_months ?? 0),
            'yearly' => (float) $this->price_yearly,
            '2_years' => (float) ($this->price_2_years ?? 0),
            '5_years' => (float) ($this->price_5_years ?? 0),
            default => (float) $this->price_monthly,
        };
    }

    public function formattedPriceForDuration(string $duration): string
    {
        return $this->currency.' '.number_format($this->priceForDuration($duration), 2);
    }

    public static function durationLabel(string $duration): string
    {
        return self::BILLING_DURATIONS[$duration]['label'] ?? ucfirst(str_replace('_', ' ', $duration));
    }

    public static function durationMonths(string $duration): int
    {
        return self::BILLING_DURATIONS[$duration]['months'] ?? 1;
    }

    protected function casts(): array
    {
        return [
            'price_monthly' => 'decimal:2',
            'price_6_months' => 'decimal:2',
            'price_yearly' => 'decimal:2',
            'price_2_years' => 'decimal:2',
            'price_5_years' => 'decimal:2',
            'limits' => 'array',
            'features' => 'array',
            'allows_dedicated_database' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function schools(): HasMany
    {
        return $this->hasMany(School::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function limit(string $metric, ?int $default = null): ?int
    {
        $limits = $this->limits ?? [];

        if (! array_key_exists($metric, $limits)) {
            return $default;
        }

        $value = $limits[$metric];

        return $value === null ? null : (int) $value;
    }

    public function hasFeature(string $feature): bool
    {
        return in_array($feature, $this->features ?? [], true);
    }
}
