<?php

namespace App\Portal\Livewire\Admin;

use App\Portal\Enums\PortalPaymentGateway;
use App\Portal\Enums\PortalPaymentStatus;
use App\Portal\Services\PortalPaymentService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.portal')]
#[Title('Payments')]
class ManagePayments extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public string $gatewayFilter = '';

    public function mount(): void
    {
        abort_unless(auth('portal')->user()?->hasPortalPermission('payments.manage'), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render(PortalPaymentService $payments): mixed
    {
        return view('portal.livewire.admin.payments', [
            'transactions' => $payments->paginatePayments([
                'search' => $this->search,
                'status' => $this->statusFilter ?: null,
                'gateway' => $this->gatewayFilter ?: null,
            ]),
            'statuses' => PortalPaymentStatus::cases(),
            'gateways' => PortalPaymentGateway::cases(),
        ]);
    }
}
