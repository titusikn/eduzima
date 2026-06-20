<?php



namespace App\Portal\Livewire;



use App\Portal\Models\PortalExamCategory;
use App\Portal\Services\PortalEntitlementService;

use App\Portal\Services\PortalPaymentService;

use Livewire\Attributes\Layout;

use Livewire\Attributes\Title;

use Livewire\Component;



#[Layout('layouts.portal')]

#[Title('Plans & Billing')]

class PortalBilling extends Component

{

    public function mount(): void

    {

        abort_unless(auth('portal')->user()?->hasPortalPermission('billing.pay'), 403);

    }



    public function render(PortalPaymentService $payments, PortalEntitlementService $entitlements): mixed

    {

        $user = auth('portal')->user();



        foreach (PortalExamCategory::query()->where('is_active', true)->get() as $category) {

            if ($category->requiresPayment()) {

                $payments->syncCategoryProduct($category);

            }

        }



        $mockCategories = PortalExamCategory::query()

            ->where('is_active', true)

            ->where('access_fee', '>', 0)

            ->with('product.plans')

            ->orderBy('sort_order')

            ->get();



        $mockSubscriptions = $entitlements->subscriptionSummariesFor($user);

        $pastSubscriptions = $entitlements->pastQuestionSubscriptionsFor($user);



        $usageByCategory = [];

        foreach ($mockCategories as $category) {

            if (! $category->product_id) {

                continue;

            }

            $match = $mockSubscriptions->first(

                fn ($sub) => $sub['entitlement']->product_id === $category->product_id

            );

            if ($match) {

                $usageByCategory[$category->id] = [

                    'used' => $match['used'],

                    'limit' => $match['limit'],

                    'remaining' => $match['remaining'],

                    'past_questions_until' => $match['past_questions_until'] ?? null,

                ];

            }

        }



        return view('portal.livewire.billing', [

            'mockCategories' => $mockCategories,

            'mockSubscriptions' => $mockSubscriptions,

            'pastSubscriptions' => $pastSubscriptions,

            'usageByCategory' => $usageByCategory,

            'gateways' => $payments->availableGateways(),

            'currencySymbol' => config('cbt_portal.currency_symbol', '₦'),

            'pastDurationDays' => $payments->defaultPastQuestionDurationDays(),

        ]);

    }

}


