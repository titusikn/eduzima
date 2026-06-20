<?php

namespace App\Portal\Policies;

use App\Portal\Enums\PortalPermission;
use App\Portal\Models\PortalPayment;
use App\Portal\Models\PortalUser;
use App\Portal\Policies\Concerns\ChecksPortalPermission;

class PortalPaymentPolicy
{
    use ChecksPortalPermission;

    public function viewAny(PortalUser $user): bool
    {
        return $this->allows($user, PortalPermission::ManagePayments)
            || $this->allows($user, PortalPermission::PayForExam);
    }

    public function view(PortalUser $user, PortalPayment $payment): bool
    {
        if ($this->allows($user, PortalPermission::ManagePayments)) {
            return true;
        }

        return $this->allows($user, PortalPermission::PayForExam)
            && $payment->user_id === $user->id;
    }
}
