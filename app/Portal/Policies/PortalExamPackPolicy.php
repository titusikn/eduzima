<?php

namespace App\Portal\Policies;

use App\Portal\Enums\PortalPermission;
use App\Portal\Models\PortalExamPack;
use App\Portal\Models\PortalUser;
use App\Portal\Policies\Concerns\ChecksPortalPermission;

class PortalExamPackPolicy
{
    use ChecksPortalPermission;

    public function viewAny(PortalUser $user): bool
    {
        return $this->allows($user, PortalPermission::ManageExams)
            || $this->allows($user, PortalPermission::TakeExam);
    }

    public function view(PortalUser $user, PortalExamPack $pack): bool
    {
        if ($this->allows($user, PortalPermission::ManageExams)) {
            return true;
        }

        return $this->allows($user, PortalPermission::TakeExam)
            && $pack->is_published
            && $pack->isScheduledOpen();
    }

    public function create(PortalUser $user): bool
    {
        return $this->allows($user, PortalPermission::ManageExams);
    }

    public function update(PortalUser $user, PortalExamPack $pack): bool
    {
        return $this->allows($user, PortalPermission::ManageExams);
    }

    public function delete(PortalUser $user, PortalExamPack $pack): bool
    {
        return $this->allows($user, PortalPermission::ManageExams);
    }
}
