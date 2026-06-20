<?php



namespace App\Livewire\Admin;



use App\Enums\PlatformInvoiceStatus;

use App\Models\PlatformInvoice;

use App\Services\SchoolSettingsService;

use App\Services\SubscriptionService;

use Livewire\Attributes\Layout;

use Livewire\Attributes\Title;

use Livewire\Component;



#[Layout('layouts.app')]

#[Title('Subscription Payment')]

class TenantBillingCheckout extends Component

{

    public string $invoiceUuid;



    public string $method = 'paystack';



    public function mount(string $invoiceUuid, SchoolSettingsService $settings): void

    {

        $school = $settings->currentSchool();

        abort_unless($school, 404);



        $invoice = $this->findInvoice($invoiceUuid, $school->id);



        abort_if($invoice->status === PlatformInvoiceStatus::Paid, 403, 'This invoice has already been paid.');

        abort_if($invoice->status !== PlatformInvoiceStatus::Pending, 403, 'This invoice is no longer payable.');



        $this->invoiceUuid = $invoiceUuid;

    }



    public function completePayment(SubscriptionService $subscriptions, SchoolSettingsService $settings): void

    {

        $school = $settings->currentSchool();

        abort_unless($school, 404);



        $invoice = $this->findInvoice($this->invoiceUuid, $school->id);



        if ($invoice->status === PlatformInvoiceStatus::Paid) {

            $this->dispatch('toast', type: 'info', message: 'Invoice already paid.');

            $this->redirectRoute('admin.billing', navigate: true);



            return;

        }



        $subscriptions->completeInvoicePayment($invoice);



        $message = ($invoice->meta['requested_plan_id'] ?? null) && ! $invoice->subscription_id

            ? 'Payment successful. Your selected plan is now active.'

            : 'Payment successful. Invoice marked as paid.';



        $this->dispatch('toast', type: 'success', message: $message);

        $this->redirectRoute('admin.billing', navigate: true);

    }



    public function render(SchoolSettingsService $settings): mixed

    {

        $school = $settings->currentSchool();

        abort_unless($school, 404);



        $invoice = $this->findInvoice($this->invoiceUuid, $school->id)

            ->load(['school', 'subscription.subscriptionPlan']);



        $meta = $invoice->meta ?? [];

        $isUpgradeInvoice = ($meta['requested_plan_id'] ?? null) && ! $invoice->subscription_id;



        if ($isUpgradeInvoice) {

            $planName = strtoupper((string) ($meta['requested_plan_code'] ?? 'selected'));

            $billingCycle = $meta['billing_cycle'] ?? 'monthly';

        } else {

            $subscription = $invoice->subscription;

            $planName = strtoupper((string) (

                $subscription?->subscriptionPlan?->name

                ?? $subscription?->plan

                ?? $invoice->description

                ?? 'Subscription'

            ));

            $billingCycle = $subscription?->billing_cycle ?? 'monthly';

        }



        $displayMethod = request()->query('method', $meta['payment_method'] ?? $this->method);



        return view('livewire.admin.tenant-billing-checkout', [

            'invoice' => $invoice,

            'planName' => $planName,

            'billingCycle' => $billingCycle,

            'displayMethod' => strtoupper((string) $displayMethod),

            'isUpgradeInvoice' => $isUpgradeInvoice,

        ]);

    }



    protected function findInvoice(string $invoiceUuid, int $schoolId): PlatformInvoice

    {

        return PlatformInvoice::withoutGlobalScopes()

            ->where('uuid', $invoiceUuid)

            ->where('school_id', $schoolId)

            ->firstOrFail();

    }

}


