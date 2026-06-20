<?php

namespace App\Portal\Policies;

use App\Portal\Enums\PortalPermission;
use App\Portal\Models\PortalExamAttempt;
use App\Portal\Models\PortalUser;
use App\Portal\Policies\Concerns\ChecksPortalPermission;

class PortalExamAttemptPolicy
{
    use ChecksPortalPermission;

    public function viewAny(PortalUser $user): bool
    {
        return $this->allows($user, PortalPermission::ViewResults)
            || $this->allows($user, PortalPermission::ManageExams);
    }

    public function view(PortalUser $user, PortalExamAttempt $attempt): bool
    {
        if ($this->allows($user, PortalPermission::ManageExams)) {
            return true;
        }

        return $this->allows($user, PortalPermission::ViewResults)
            && $attempt->user_id === $user->id;
    }
}
