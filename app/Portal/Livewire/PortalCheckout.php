<?php

namespace App\Portal\Livewire;

use App\Portal\Enums\PortalPaymentGateway;
use App\Portal\Models\PortalExamCategory;
use App\Portal\Services\PortalEntitlementService;
use App\Portal\Services\PortalPaymentService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('Checkout')]
class PortalCheckout extends Component
{
    #[Locked]
    public PortalExamCategory $category;

    public string $gateway = 'demo';

    public function mount(
        PortalExamCategory $category,
        PortalPaymentService $payments,
        PortalEntitlementService $entitlements,
    ): void {
        abort_unless(auth('portal')->user()?->hasPortalPermission('billing.pay'), 403);
        abort_unless($category->is_active, 404);

        $this->category = $category;

        if (! $this->category->requiresPayment()) {
            session()->flash('error', 'This category does not require payment.');

            $this->redirect(route('learn.billing'), navigate: true);

            return;
        }

        $this->category = $payments->syncCategoryProduct($this->category->fresh())->load('product.plans');
        $user = auth('portal')->user();

        if ($entitlements->hasActiveSubscription($user, $this->category)) {
            session()->flash('status', 'You already have attempts remaining for this plan.');

            $this->redirect(route('learn.billing'), navigate: true);

            return;
        }

        $default = $payments->availableGateways()[0] ?? null;
        $this->gateway = $default?->value ?? PortalPaymentGateway::Demo->value;
    }

    public function pay(PortalPaymentService $payments): void
    {
        $user = auth('portal')->user();
        $gatewayEnum = PortalPaymentGateway::tryFrom($this->gateway);

        if (! $gatewayEnum) {
            session()->flash('error', 'Select a valid payment method.');

            return;
        }

        if ($payments->availableGateways() === []) {
            session()->flash('error', 'Online payments are not configured. Contact the administrator.');

            return;
        }

        if (! in_array($gatewayEnum, $payments->availableGateways(), true)) {
            session()->flash('error', 'Selected payment method is not available.');

            return;
        }

        try {
            $result = $payments->initializeCheckout($user, $this->category, $gatewayEnum);
            $this->redirect($result['authorization_url'], navigate: false);
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render(PortalPaymentService $payments): mixed
    {
        $plan = $this->category->product?->plans->first();

        return view('portal.livewire.checkout', [
            'plan' => $plan,
            'gateways' => $payments->availableGateways(),
            'currencySymbol' => config('cbt_portal.currency_symbol', '₦'),
        ]);
    }
}
