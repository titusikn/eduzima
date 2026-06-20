<?php

namespace App\Portal\Services;

use App\Portal\Enums\PortalExamAttemptStatus;
use App\Portal\Enums\PortalExamType;
use App\Portal\Enums\PortalProductType;
use App\Portal\Models\PortalEntitlement;
use App\Portal\Models\PortalExamAttempt;
use App\Portal\Models\PortalExamCategory;
use App\Portal\Models\PortalExamPack;
use App\Portal\Models\PortalPayment;
use App\Portal\Models\PortalPlan;
use App\Portal\Models\PortalProduct;
use App\Portal\Models\PortalUser;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class PortalEntitlementService
{
    public function defaultAttemptLimit(): int
    {
        return max(1, (int) config('cbt_portal.default_plan_attempts', 5));
    }

    public function defaultPastQuestionDurationDays(): int
    {
        return max(1, (int) config('cbt_portal.default_past_question_duration_days', 365));
    }

    public function pastExamTypeForMockCategory(PortalExamCategory $category): ?PortalExamType
    {
        $typeValue = config("cbt_portal.mock_category_past_map.{$category->slug}");

        return is_string($typeValue) ? PortalExamType::tryFrom($typeValue) : null;
    }

    public function pastExamTypeForPack(PortalExamPack $pack): ?PortalExamType
    {
        if (in_array($pack->exam_type, PortalExamType::pastQuestionTypes(), true)) {
            return $pack->exam_type;
        }

        if ($pack->exam_type === PortalExamType::Mock) {
            $pack->loadMissing('category');

            if ($pack->category) {
                return $this->pastExamTypeForMockCategory($pack->category);
            }
        }

        return null;
    }

    public function mockCategoryForPastExamType(PortalExamType $type): ?PortalExamCategory
    {
        $slug = collect(config('cbt_portal.mock_category_past_map', []))
            ->search($type->value);

        if (! is_string($slug)) {
            return null;
        }

        return PortalExamCategory::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();
    }

    public function attemptLimit(PortalEntitlement $entitlement): int
    {
        return max(1, (int) ($entitlement->plan?->attempt_limit ?? $this->defaultAttemptLimit()));
    }

    /** @return list<int> */
    public function packIdsForProduct(PortalProduct $product): array
    {
        return PortalExamPack::query()
            ->whereHas('category', fn ($q) => $q->where('product_id', $product->id))
            ->where('requires_entitlement', true)
            ->pluck('id')
            ->all();
    }

    public function usedAttempts(PortalEntitlement $entitlement): int
    {
        $entitlement->loadMissing('product');

        $packIds = $this->packIdsForProduct($entitlement->product);

        if ($packIds === []) {
            return 0;
        }

        $query = PortalExamAttempt::query()
            ->where('user_id', $entitlement->user_id)
            ->whereIn('pack_id', $packIds)
            ->whereIn('status', [
                PortalExamAttemptStatus::InProgress,
                PortalExamAttemptStatus::Submitted,
                PortalExamAttemptStatus::Flagged,
                PortalExamAttemptStatus::Expired,
            ]);

        if ($entitlement->starts_at) {
            $query->where('started_at', '>=', $entitlement->starts_at);
        }

        return $query->count();
    }

    public function remainingAttempts(PortalEntitlement $entitlement): int
    {
        return max(0, $this->attemptLimit($entitlement) - $this->usedAttempts($entitlement));
    }

    /**
     * @return array{limit: int, used: int, remaining: int}
     */
    public function usageSummary(PortalEntitlement $entitlement): array
    {
        $used = $this->usedAttempts($entitlement);
        $limit = $this->attemptLimit($entitlement);

        return [
            'limit' => $limit,
            'used' => $used,
            'remaining' => max(0, $limit - $used),
        ];
    }

    public function activeEntitlementForCategory(PortalUser $user, PortalExamCategory $category): ?PortalEntitlement
    {
        if (! $category->product_id) {
            return null;
        }

        return PortalEntitlement::query()
            ->with(['product', 'plan'])
            ->where('user_id', $user->id)
            ->where('product_id', $category->product_id)
            ->where('status', 'active')
            ->get()
            ->first(fn (PortalEntitlement $e) => $e->isActive());
    }

    public function hasActiveAttemptOnPack(PortalUser $user, PortalExamPack $pack): bool
    {
        return PortalExamAttempt::query()
            ->where('user_id', $user->id)
            ->where('pack_id', $pack->id)
            ->where('status', PortalExamAttemptStatus::InProgress)
            ->exists();
    }

    public function hasCategoryAccess(PortalUser $user, PortalExamCategory $category): bool
    {
        if (! $category->requiresPayment()) {
            return true;
        }

        $entitlement = $this->activeEntitlementForCategory($user, $category);

        if (! $entitlement) {
            return false;
        }

        if ($this->remainingAttempts($entitlement) > 0) {
            return true;
        }

        return PortalExamAttempt::query()
            ->where('user_id', $user->id)
            ->where('status', PortalExamAttemptStatus::InProgress)
            ->whereHas('pack', fn ($q) => $q->where('category_id', $category->id))
            ->exists();
    }

    public function hasActiveSubscription(PortalUser $user, PortalExamCategory $category): bool
    {
        if (! $category->requiresPayment()) {
            return false;
        }

        $entitlement = $this->activeEntitlementForCategory($user, $category);

        return $entitlement !== null && $this->remainingAttempts($entitlement) > 0;
    }

    public function hasPastQuestionAccess(PortalUser $user, PortalExamType $type): bool
    {
        return $this->pastQuestionAccessInfo($user, $type)['has_access'];
    }

    /**
     * @return array{has_access: bool, expires_at: Carbon|null, via_mock: bool}
     */
    public function pastQuestionAccessInfo(PortalUser $user, PortalExamType $type): array
    {
        $dedicated = $this->activePastQuestionEntitlement($user, $type);

        if ($dedicated) {
            return [
                'has_access' => true,
                'expires_at' => $dedicated->ends_at,
                'via_mock' => false,
            ];
        }

        $category = $this->mockCategoryForPastExamType($type);

        if (! $category?->product_id) {
            return [
                'has_access' => false,
                'expires_at' => null,
                'via_mock' => false,
            ];
        }

        $entitlement = PortalEntitlement::query()
            ->where('user_id', $user->id)
            ->where('product_id', $category->product_id)
            ->where('status', 'active')
            ->first();

        if (! $entitlement) {
            return [
                'has_access' => false,
                'expires_at' => null,
                'via_mock' => false,
            ];
        }

        $until = $this->mockPastQuestionsUntil($entitlement);

        if ($until === null || ! $until->isFuture()) {
            return [
                'has_access' => false,
                'expires_at' => null,
                'via_mock' => false,
            ];
        }

        return [
            'has_access' => true,
            'expires_at' => $until,
            'via_mock' => true,
        ];
    }

    public function hasPastAccessViaMockSubscription(PortalUser $user, PortalExamType $type): bool
    {
        $info = $this->pastQuestionAccessInfo($user, $type);

        return $info['has_access'] && $info['via_mock'];
    }

    public function activePastQuestionEntitlement(PortalUser $user, PortalExamType $type): ?PortalEntitlement
    {
        $productType = collect(PortalProductType::pastQuestionProducts())
            ->first(fn (PortalProductType $pt) => $pt->pastExamType() === $type);

        if (! $productType) {
            return null;
        }

        return PortalEntitlement::query()
            ->with(['product', 'plan'])
            ->where('user_id', $user->id)
            ->whereHas('product', fn ($q) => $q->where('type', $productType))
            ->where('status', 'active')
            ->get()
            ->first(fn (PortalEntitlement $e) => $e->isActive());
    }

    /**
     * @return Collection<int, array{entitlement: PortalEntitlement, product_name: string, exam_type: PortalExamType|null, expires_at: \Illuminate\Support\Carbon|null, days_remaining: int|null}>
     */
    public function pastQuestionSubscriptionsFor(PortalUser $user): Collection
    {
        $dedicated = PortalEntitlement::query()
            ->with(['product', 'plan'])
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereHas('product', fn ($q) => $q->whereIn('type', PortalProductType::pastQuestionProducts()))
            ->get()
            ->filter(fn (PortalEntitlement $e) => $e->isActive())
            ->map(function (PortalEntitlement $entitlement) {
                $examType = $entitlement->product->type->pastExamType();
                $daysRemaining = $entitlement->ends_at
                    ? max(0, (int) now()->diffInDays($entitlement->ends_at, false))
                    : null;

                return [
                    'entitlement' => $entitlement,
                    'product_name' => $entitlement->product->name,
                    'exam_type' => $examType,
                    'expires_at' => $entitlement->ends_at,
                    'days_remaining' => $daysRemaining,
                    'via_mock' => false,
                ];
            });

        $coveredTypes = $dedicated->pluck('exam_type')->filter()->all();

        $viaMock = collect(config('cbt_portal.mock_category_past_map', []))
            ->map(function (string $typeValue, string $categorySlug) use ($user, $coveredTypes) {
                $examType = PortalExamType::tryFrom($typeValue);

                if (! $examType || in_array($examType, $coveredTypes, true)) {
                    return null;
                }

                $category = PortalExamCategory::query()->where('slug', $categorySlug)->first();

                if (! $category?->product_id) {
                    return null;
                }

                $entitlement = PortalEntitlement::query()
                    ->where('user_id', $user->id)
                    ->where('product_id', $category->product_id)
                    ->where('status', 'active')
                    ->first();

                if (! $entitlement) {
                    return null;
                }

                $expiresAt = $this->mockPastQuestionsUntil($entitlement);

                if (! $expiresAt || ! $expiresAt->isFuture()) {
                    return null;
                }

                return [
                    'entitlement' => $entitlement,
                    'product_name' => $examType->label().' Past Questions (included with mock plan)',
                    'exam_type' => $examType,
                    'expires_at' => $expiresAt,
                    'days_remaining' => max(0, (int) now()->diffInDays($expiresAt, false)),
                    'via_mock' => true,
                ];
            })
            ->filter()
            ->values();

        return $dedicated->concat($viaMock)->values();
    }

    public function hasExamAccess(PortalUser $user, PortalExamPack $pack): bool
    {
        if (in_array($pack->exam_type, PortalExamType::pastQuestionTypes(), true)) {
            return $this->hasPastQuestionAccess($user, $pack->exam_type);
        }

        if (! $pack->requires_entitlement) {
            return true;
        }

        $category = $pack->category;

        if (! $category) {
            return false;
        }

        if (! $category->requiresPayment()) {
            return true;
        }

        $entitlement = $this->activeEntitlementForCategory($user, $category);

        if (! $entitlement) {
            return false;
        }

        if ($this->hasActiveAttemptOnPack($user, $pack)) {
            return true;
        }

        return $this->remainingAttempts($entitlement) > 0;
    }

    public function assertCanStartExam(PortalUser $user, PortalExamPack $pack): void
    {
        if (! $pack->requires_entitlement) {
            return;
        }

        $category = $pack->category;

        if (! $category || ! $category->requiresPayment()) {
            return;
        }

        if ($this->hasActiveAttemptOnPack($user, $pack)) {
            return;
        }

        $entitlement = $this->activeEntitlementForCategory($user, $category);

        if (! $entitlement) {
            throw new \RuntimeException('Payment required. Purchase access for this exam category before starting.');
        }

        if ($this->remainingAttempts($entitlement) <= 0) {
            throw new \RuntimeException(
                'You have used all '.$this->attemptLimit($entitlement).' CBT attempts for this plan. Purchase again on the billing page to get more attempts.'
            );
        }
    }

    public function activeEntitlementsFor(PortalUser $user): Collection
    {
        return PortalEntitlement::query()
            ->with(['product', 'plan'])
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->get()
            ->filter(fn (PortalEntitlement $e) => $e->isActive());
    }

    /**
     * @return Collection<int, array{entitlement: PortalEntitlement, product_name: string, category_name: string|null, limit: int, used: int, remaining: int}>
     */
    public function subscriptionSummariesFor(PortalUser $user): Collection
    {
        return $this->activeEntitlementsFor($user)
            ->filter(fn (PortalEntitlement $entitlement) => ! $entitlement->product->type->isPastQuestionsProduct())
            ->map(function (PortalEntitlement $entitlement) {
            $usage = $this->usageSummary($entitlement);
            $category = PortalExamCategory::query()
                ->where('product_id', $entitlement->product_id)
                ->orderBy('sort_order')
                ->first();

            return [
                'entitlement' => $entitlement,
                'product_name' => $entitlement->product->name,
                'category_name' => $category?->name,
                'limit' => $usage['limit'],
                'used' => $usage['used'],
                'remaining' => $usage['remaining'],
                'past_questions_until' => $category ? $this->mockPastQuestionsUntil($entitlement) : null,
                'past_exam_type' => $category ? $this->pastExamTypeForMockCategory($category) : null,
            ];
        });
    }

    public function grant(PortalUser $user, PortalProduct $product, PortalPlan $plan, ?PortalPayment $payment = null): PortalEntitlement
    {
        if ($product->type->isPastQuestionsProduct()) {
            return $this->grantPastQuestionAccess($user, $product, $plan, $payment);
        }

        return $this->grantMockExamAccess($user, $product, $plan, $payment);
    }

    public function grantPastQuestionAccess(
        PortalUser $user,
        PortalProduct $product,
        PortalPlan $plan,
        ?PortalPayment $payment = null,
    ): PortalEntitlement {
        $durationDays = max(1, (int) ($plan->duration_days ?? config('cbt_portal.default_past_question_duration_days', 365)));
        $starts = now();
        $ends = $starts->copy()->addDays($durationDays);

        $existing = PortalEntitlement::query()
            ->where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->where('status', 'active')
            ->first();

        if ($existing && $existing->isActive()) {
            return $existing;
        }

        if ($existing) {
            $existing->update([
                'plan_id' => $plan->id,
                'starts_at' => $starts,
                'ends_at' => $ends,
                'attempts_used' => 0,
                'meta' => array_merge($existing->meta ?? [], [
                    'last_payment_uuid' => $payment?->uuid,
                    'renewed_at' => now()->toIso8601String(),
                ]),
            ]);

            return $existing->fresh();
        }

        return PortalEntitlement::query()->create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => $starts,
            'ends_at' => $ends,
            'attempts_used' => 0,
            'meta' => $payment ? ['payment_uuid' => $payment->uuid] : null,
        ]);
    }

    protected function grantMockExamAccess(
        PortalUser $user,
        PortalProduct $product,
        PortalPlan $plan,
        ?PortalPayment $payment = null,
    ): PortalEntitlement {
        $existing = PortalEntitlement::query()
            ->where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->where('status', 'active')
            ->first();

        if ($existing && $existing->isActive()) {
            if ($this->remainingAttempts($existing) > 0) {
                return $existing;
            }

            $existing->update([
                'plan_id' => $plan->id,
                'starts_at' => now(),
                'ends_at' => null,
                'attempts_used' => 0,
                'meta' => array_merge($existing->meta ?? [], $this->mockPastQuestionsMeta($payment), [
                    'renewed_at' => now()->toIso8601String(),
                ]),
            ]);

            return $existing->fresh();
        }

        return PortalEntitlement::query()->create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => null,
            'attempts_used' => 0,
            'meta' => $this->mockPastQuestionsMeta($payment),
        ]);
    }

    protected function mockPastQuestionsUntil(PortalEntitlement $entitlement): ?Carbon
    {
        $until = $entitlement->meta['past_questions_until'] ?? null;

        if (is_string($until)) {
            return Carbon::parse($until);
        }

        if ($entitlement->starts_at) {
            return $entitlement->starts_at->copy()->addDays($this->defaultPastQuestionDurationDays());
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    protected function mockPastQuestionsMeta(?PortalPayment $payment = null): array
    {
        $meta = [
            'past_questions_until' => now()->addDays($this->defaultPastQuestionDurationDays())->toIso8601String(),
        ];

        if ($payment) {
            $meta['last_payment_uuid'] = $payment->uuid;
            $meta['payment_uuid'] ??= $payment->uuid;
        }

        return $meta;
    }
}
