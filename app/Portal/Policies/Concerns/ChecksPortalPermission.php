<?php

namespace App\Portal\Policies\Concerns;

use App\Portal\Enums\PortalPermission;
use App\Portal\Models\PortalUser;
use App\Portal\Services\PortalAuthorizationService;

trait ChecksPortalPermission
{
    protected function allows(PortalUser $user, PortalPermission|string $permission): bool
    {
        return app(PortalAuthorizationService::class)->allows($user, $permission);
    }
}
