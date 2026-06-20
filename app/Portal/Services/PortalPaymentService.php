<?php

namespace App\Portal\Services;

use App\Portal\Enums\PortalExamType;
use App\Portal\Enums\PortalPaymentGateway;
use App\Portal\Enums\PortalPaymentStatus;
use App\Portal\Enums\PortalProductType;
use App\Portal\Models\PortalExamCategory;
use App\Portal\Models\PortalPayment;
use App\Portal\Models\PortalPlan;
use App\Portal\Models\PortalProduct;
use App\Portal\Models\PortalUser;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class PortalPaymentService
{
    public function __construct(
        protected PortalPaymentGatewayService $gateways,
        protected PortalEntitlementService $entitlements,
    ) {}

    public function syncCategoryProduct(PortalExamCategory $category): PortalExamCategory
    {
        if ((float) $category->access_fee <= 0) {
            return $category;
        }

        $code = 'mock_'.$category->slug;

        $product = PortalProduct::query()->updateOrCreate(
            ['code' => $code],
            [
                'type' => PortalProductType::MockExam,
                'name' => $category->name.' Access',
                'description' => "Paid access to {$category->name} mock examinations.",
                'is_active' => $category->is_active,
                'sort_order' => $category->sort_order,
            ]
        );

        $plan = PortalPlan::query()->firstOrNew(
            ['product_id' => $product->id, 'name' => 'Standard Access']
        );

        if (! $plan->exists) {
            $plan->billing_cycle = 'one_time';
            $plan->attempt_limit = config('cbt_portal.default_plan_attempts', 5);
            $plan->duration_days = null;
            $plan->sort_order = 1;
        }

        $plan->fill([
            'price' => $category->access_fee,
            'currency' => config('cbt_portal.currency', 'NGN'),
            'is_active' => true,
        ]);
        $plan->save();

        $category->update(['product_id' => $product->id]);

        return $category->fresh(['product.plans']);
    }

    public function saveCategoryFee(PortalExamCategory $category, float $fee): PortalExamCategory
    {
        $category->update(['access_fee' => max(0, $fee)]);

        if ($category->requiresPayment()) {
            $this->syncCategoryProduct($category->fresh());
        }

        return $category->fresh(['product.plans']);
    }

    public function updatePlanAttemptLimit(PortalExamCategory $category, int $limit): PortalExamCategory
    {
        if (! $category->requiresPayment()) {
            return $category;
        }

        $category = $this->syncCategoryProduct($category->fresh());
        $plan = $category->product?->plans()->where('name', 'Standard Access')->first();

        if ($plan) {
            $plan->update(['attempt_limit' => max(1, $limit)]);
        }

        return $category->fresh(['product.plans']);
    }

    /**
     * @return array{gateway: string, authorization_url: string, reference: string}
     */
    public function initializeCheckout(PortalUser $user, PortalExamCategory $category, PortalPaymentGateway $gateway): array
    {
        if (! $category->requiresPayment()) {
            throw new RuntimeException('This category does not require payment.');
        }

        $category = $this->syncCategoryProduct($category);
        $plan = $category->product?->plans()->where('is_active', true)->first();

        if (! $plan) {
            throw new RuntimeException('No active plan configured for this category.');
        }

        if ($this->entitlements->hasActiveSubscription($user, $category)) {
            throw new RuntimeException('You already have active access with attempts remaining for this category.');
        }

        $reference = 'PORTAL_'.Str::upper(Str::random(16));

        $payment = PortalPayment::query()->create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'exam_category_id' => $category->id,
            'reference' => $reference,
            'gateway' => $gateway->value,
            'amount' => $plan->price,
            'currency' => $plan->currency,
            'status' => PortalPaymentStatus::Pending,
            'meta' => [
                'category_uuid' => $category->uuid,
                'product_id' => $category->product_id,
            ],
        ]);

        return $this->gateways->initialize($payment, $user, $gateway);
    }

    public function completePayment(PortalPayment $payment, array $gatewayResponse): ?PortalPayment
    {
        return DB::connection('cbt_portal')->transaction(function () use ($payment, $gatewayResponse) {
            $payment = $payment->fresh(['plan.product', 'category', 'user']);

            if ($payment->status === PortalPaymentStatus::Paid) {
                return $payment;
            }

            $payment->update([
                'status' => PortalPaymentStatus::Paid,
                'paid_at' => now(),
                'gateway_response' => $gatewayResponse,
            ]);

            $product = $payment->plan->product;
            $entitlement = $this->entitlements->grant($payment->user, $product, $payment->plan, $payment);

            $payment->update(['entitlement_id' => $entitlement->id]);

            return $payment->fresh(['entitlement', 'user', 'category']);
        });
    }

    public function markFailed(PortalPayment $payment, array $gatewayResponse = []): PortalPayment
    {
        $payment->update([
            'status' => PortalPaymentStatus::Failed,
            'gateway_response' => $gatewayResponse,
        ]);

        return $payment->fresh();
    }

    public function paginatePayments(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = PortalPayment::query()
            ->with(['user', 'category', 'plan.product'])
            ->latest();

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['gateway'])) {
            $query->where('gateway', $filters['gateway']);
        }

        if (! empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'ilike', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('email', 'ilike', "%{$search}%")->orWhere('name', 'ilike', "%{$search}%"));
            });
        }

        return $query->paginate($perPage);
    }

    public function findByReference(string $reference): ?PortalPayment
    {
        return PortalPayment::query()->where('reference', $reference)->first();
    }

    /**
     * @return list<PortalPaymentGateway>
     */
    public function availableGateways(): array
    {
        return $this->gateways->availableGateways();
    }

    public function defaultPastQuestionDurationDays(): int
    {
        return max(1, (int) config('cbt_portal.default_past_question_duration_days', 365));
    }

    /** @return \Illuminate\Support\Collection<int, PortalProduct> */
    public function syncPastQuestionProducts(): \Illuminate\Support\Collection
    {
        $products = collect();

        foreach (config('cbt_portal.past_question_products', []) as $code => $meta) {
            $type = PortalProductType::tryFrom($code);

            if (! $type?->isPastQuestionsProduct()) {
                continue;
            }

            $product = PortalProduct::query()->updateOrCreate(
                ['code' => $code],
                [
                    'type' => $type,
                    'name' => $meta['label'],
                    'description' => config("cbt_portal.modules.{$code}.description"),
                    'is_active' => true,
                    'sort_order' => (int) ($meta['sort'] ?? 99),
                ]
            );

            $plan = PortalPlan::query()->firstOrNew(
                ['product_id' => $product->id, 'name' => 'Annual Access']
            );

            if (! $plan->exists) {
                $plan->billing_cycle = 'annual';
                $plan->duration_days = $this->defaultPastQuestionDurationDays();
                $plan->attempt_limit = null;
                $plan->sort_order = 1;
            }

            $plan->fill([
                'price' => (float) ($meta['fee'] ?? 0),
                'currency' => config('cbt_portal.currency', 'NGN'),
                'is_active' => true,
            ]);
            $plan->save();

            $products->push($product->fresh(['plans']));
        }

        return $products;
    }

    /** @return \Illuminate\Support\Collection<int, PortalProduct> */
    public function activePastQuestionProducts(): \Illuminate\Support\Collection
    {
        $this->syncPastQuestionProducts();

        return PortalProduct::query()
            ->whereIn('type', PortalProductType::pastQuestionProducts())
            ->where('is_active', true)
            ->with(['plans' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();
    }

    public function productForPastExamType(PortalExamType $type): ?PortalProduct
    {
        $productType = collect(PortalProductType::pastQuestionProducts())
            ->first(fn (PortalProductType $pt) => $pt->pastExamType() === $type);

        if (! $productType) {
            return null;
        }

        return PortalProduct::query()
            ->where('code', $productType->value)
            ->where('is_active', true)
            ->with(['plans' => fn ($q) => $q->where('is_active', true)])
            ->first();
    }

    /**
     * @return array{gateway: string, authorization_url: string, reference: string}
     */
    public function initializePastQuestionCheckout(PortalUser $user, PortalProduct $product, PortalPaymentGateway $gateway): array
    {
        if (! $product->type->isPastQuestionsProduct()) {
            throw new RuntimeException('This product is not a past questions package.');
        }

        $this->syncPastQuestionProducts();
        $product = PortalProduct::query()->with('plans')->findOrFail($product->id);
        $plan = $product->plans()->where('is_active', true)->first();

        if (! $plan) {
            throw new RuntimeException('No active plan configured for this past questions package.');
        }

        $examType = $product->type->pastExamType();

        if ($examType && $this->entitlements->hasPastQuestionAccess($user, $examType)) {
            throw new RuntimeException('You already have active past questions access for this package.');
        }

        $reference = 'PAST_'.Str::upper(Str::random(16));

        $payment = PortalPayment::query()->create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'reference' => $reference,
            'gateway' => $gateway->value,
            'amount' => $plan->price,
            'currency' => $plan->currency,
            'status' => PortalPaymentStatus::Pending,
            'meta' => [
                'product_uuid' => $product->uuid,
                'product_code' => $product->code,
                'past_exam_type' => $examType?->value,
            ],
        ]);

        return $this->gateways->initialize($payment, $user, $gateway);
    }
}
