<?php

namespace App\Livewire\Parent;

use App\Enums\PaymentGateway;
use App\Models\Fee;
use App\Services\PaymentGatewayService;
use App\Services\SchoolConfigurationService;
use App\Services\SchoolSettingsService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Pay fee')]
class ParentPayFee extends Component
{
    public string $feeUuid;

    public string $amount = '';

    public string $gateway = 'paystack';

    public function mount(string $feeUuid, PaymentGatewayService $gateways, SchoolSettingsService $settings): void
    {
        abort_unless(auth()->user()?->parentProfile, 403);

        $fee = Fee::withoutGlobalScopes()
            ->where('uuid', $feeUuid)
            ->with('student')
            ->firstOrFail();

        $childIds = auth()->user()->parentProfile->students()->pluck('students.id')->all();
        abort_unless(in_array($fee->student_id, $childIds, true), 403);
        abort_unless($fee->balance() > 0, 422, 'This fee is already fully paid.');

        $school = $settings->currentSchool() ?? auth()->user()?->school;
        if (count($gateways->availableGateways($school)) === 0) {
            session()->flash('status', 'Online payment is not available. Please pay by bank transfer from the Fees page.');
            $this->redirect(route('parent.fees'), navigate: false);

            return;
        }

        $this->feeUuid = $feeUuid;
        $this->amount = (string) $fee->balance();
    }

    public function pay(PaymentGatewayService $gateways, SchoolSettingsService $settings): void
    {
        $this->validate([
            'amount' => 'required|numeric|min:1',
            'gateway' => 'required|in:paystack,flutterwave',
        ]);

        $school = $settings->currentSchool() ?? auth()->user()?->school;
        abort_unless($school, 404);

        $fee = Fee::withoutGlobalScopes()->where('uuid', $this->feeUuid)->firstOrFail();
        abort_if((float) $this->amount > $fee->balance(), 422, 'Amount exceeds balance.');

        $available = collect($gateways->availableGateways($school))->map->value->all();
        abort_unless(in_array($this->gateway, $available, true), 422, 'Online payment is not available for school fees.');

        $result = $gateways->initialize(
            $school,
            $fee,
            PaymentGateway::from($this->gateway),
            (float) $this->amount,
            auth()->user(),
        );

        $this->redirect($result['authorization_url']);
    }

    public function render(PaymentGatewayService $gateways, SchoolSettingsService $settings, SchoolConfigurationService $config): mixed
    {
        $school = $settings->currentSchool() ?? auth()->user()?->school;
        $fee = Fee::withoutGlobalScopes()->where('uuid', $this->feeUuid)->with(['student', 'feeStructure'])->first();

        return view('livewire.parent.parent-pay-fee', [
            'fee' => $fee,
            'gateways' => $gateways->availableGateways($school),
            'financeSettings' => $school ? $config->getFinanceSettings($school) : [],
            'currency' => config('finance.currency_symbol', '₦'),
        ]);
    }
}
