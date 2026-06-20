<?php

namespace App\Livewire\Parent;

use App\Livewire\Parent\Concerns\ManagesParentChild;
use App\Models\Fee;
use App\Services\ParentPortalService;
use App\Services\PaymentGatewayService;
use App\Services\SchoolConfigurationService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Fees')]
class ParentFees extends Component
{
    use ManagesParentChild;

    public function mount(): void
    {
        abort_unless(auth()->user()?->parentProfile, 403);
    }

    public function render(ParentPortalService $portal, SchoolConfigurationService $config, PaymentGatewayService $gateways): mixed
    {
        $fees = $portal->feesForStudents($this->scopedStudentIds());
        $school = auth()->user()?->school;
        $financeSettings = $school ? $config->getFinanceSettings($school) : [];
        $schoolFeeOnlineEnabled = $school
            && $gateways->schoolFeeOnlinePaymentsEnabled()
            && count($gateways->availableGateways($school)) > 0;

        return view('livewire.parent.parent-fees', [
            'fees' => $fees,
            'children' => $this->children(),
            'totalDue' => $fees->sum(fn ($f) => $f->balance()),
            'totalPaid' => $fees->sum('paid_amount'),
            'financeSettings' => $financeSettings,
            'schoolFeeOnlineEnabled' => $schoolFeeOnlineEnabled,
            'currency' => config('finance.currency_symbol', '₦'),
            'school' => $school,
            'config' => $config,
        ]);
    }

    public function proofMessage(Fee $fee): string
    {
        return sprintf(
            "Hello, I have made a school fee payment.\nStudent: %s\nInvoice: %s\nFee: %s\nAmount due: %s\nPlease find my proof of payment attached.",
            $fee->student->fullName(),
            $fee->invoice_number,
            $fee->feeStructure?->name ?? 'School fee',
            number_format($fee->balance(), 2)
        );
    }
}
