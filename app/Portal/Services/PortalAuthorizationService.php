<?php

namespace App\Portal\Services;

use App\Portal\Enums\PortalPermission;
use App\Portal\Enums\PortalUserRole;
use App\Portal\Models\PortalUser;

class PortalAuthorizationService
{
    public function allows(PortalUser $user, PortalPermission|string $permission): bool
    {
        $key = $permission instanceof PortalPermission ? $permission->value : $permission;

        if ($user->role === PortalUserRole::SuperAdmin) {
            return true;
        }

        $rolePermissions = config("portal_permissions.roles.{$user->role->value}", []);

        return in_array($key, $rolePermissions, true);
    }

    /**
     * @param  list<PortalPermission|string>  $permissions
     */
    public function allowsAny(PortalUser $user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->allows($user, $permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<PortalPermission|string>  $permissions
     */
    public function allowsAll(PortalUser $user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (! $this->allows($user, $permission)) {
                return false;
            }
        }

        return true;
    }

    /** @return list<string> */
    public function permissionsFor(PortalUser $user): array
    {
        if ($user->role === PortalUserRole::SuperAdmin) {
            return array_map(fn (PortalPermission $p) => $p->value, PortalPermission::cases());
        }

        return config("portal_permissions.roles.{$user->role->value}", []);
    }

    public function dashboardRoute(PortalUser $user): string
    {
        return match ($user->role) {
            PortalUserRole::StudentSupport => 'learn.support.dashboard',
            PortalUserRole::SuperAdmin, PortalUserRole::CbtAdministrator => 'learn.admin.dashboard',
            default => 'learn.dashboard',
        };
    }

    public function canAccessRoute(PortalUser $user, string $routeName): bool
    {
        $required = config("portal_permissions.routes.{$routeName}");

        if ($required === null) {
            if ($routeName === 'learn.admin.dashboard') {
                return $user->role->isFullAdmin();
            }

            if ($routeName === 'learn.support.dashboard') {
                return $user->role === PortalUserRole::StudentSupport || $user->role === PortalUserRole::SuperAdmin;
            }

            if ($routeName === 'learn.dashboard') {
                return $user->role === PortalUserRole::Student || $user->role->isStaff();
            }

            return true;
        }

        return $this->allows($user, $required);
    }
}
