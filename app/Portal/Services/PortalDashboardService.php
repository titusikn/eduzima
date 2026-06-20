<?php

namespace App\Portal\Services;

use App\Portal\Models\PortalExamAttempt;
use App\Portal\Models\PortalProduct;
use App\Portal\Models\PortalUser;
use Illuminate\Support\Collection;

class PortalDashboardService
{
    public function __construct(
        protected PortalEntitlementService $entitlements,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function overview(PortalUser $user): array
    {
        $subscriptions = $this->entitlements->subscriptionSummariesFor($user);

        $recentAttempts = PortalExamAttempt::query()
            ->where('user_id', $user->id)
            ->with('pack')
            ->latest()
            ->limit(5)
            ->get();

        $products = PortalProduct::query()
            ->where('is_active', true)
            ->with(['plans' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        return [
            'subscriptions' => $subscriptions,
            'recent_attempts' => $recentAttempts,
            'products' => $products,
            'stats' => [
                'attempts' => PortalExamAttempt::query()->where('user_id', $user->id)->count(),
                'entitlements' => $subscriptions->where('remaining', '>', 0)->count(),
            ],
        ];
    }

    /**
     * @return Collection<int, PortalProduct>
     */
    public function catalog(): Collection
    {
        return PortalProduct::query()
            ->where('is_active', true)
            ->with(['plans' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();
    }
}
