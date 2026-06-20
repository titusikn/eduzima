<?php

namespace App\Portal\Policies;

use App\Portal\Enums\PortalPermission;
use App\Portal\Models\PortalQuestion;
use App\Portal\Models\PortalUser;
use App\Portal\Policies\Concerns\ChecksPortalPermission;

class PortalQuestionPolicy
{
    use ChecksPortalPermission;

    public function viewAny(PortalUser $user): bool
    {
        return $this->allows($user, PortalPermission::ManageQuestions)
            || $this->allows($user, PortalPermission::TakeExam);
    }

    public function view(PortalUser $user, PortalQuestion $question): bool
    {
        return $this->viewAny($user);
    }

    public function create(PortalUser $user): bool
    {
        return $this->allows($user, PortalPermission::ManageQuestions);
    }

    public function update(PortalUser $user, PortalQuestion $question): bool
    {
        return $this->allows($user, PortalPermission::ManageQuestions);
    }

    public function delete(PortalUser $user, PortalQuestion $question): bool
    {
        return $this->allows($user, PortalPermission::ManageQuestions);
    }
}
