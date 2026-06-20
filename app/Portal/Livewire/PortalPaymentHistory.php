<?php

namespace App\Portal\Livewire;

use App\Portal\Enums\PortalPaymentStatus;
use App\Portal\Services\PortalPaymentService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.portal')]
#[Title('Payment History')]
class PortalPaymentHistory extends Component
{
    use WithPagination;

    public string $statusFilter = '';

    public function mount(): void
    {
        abort_unless(auth('portal')->user()?->hasPortalPermission('billing.pay'), 403);
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function render(PortalPaymentService $payments): mixed
    {
        $user = auth('portal')->user();

        $transactions = $payments->paginatePayments([
            'user_id' => $user->id,
            'status' => $this->statusFilter ?: null,
        ], 15);

        $paidTotal = $user->payments()
            ->where('status', PortalPaymentStatus::Paid)
            ->sum('amount');

        return view('portal.livewire.payment-history', [
            'transactions' => $transactions,
            'statuses' => PortalPaymentStatus::cases(),
            'paidTotal' => $paidTotal,
            'currencySymbol' => config('cbt_portal.currency_symbol', '₦'),
        ]);
    }
}
