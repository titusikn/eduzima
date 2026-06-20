<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;

class AuthService
{
    public function recordLogin(Authenticatable $user, ?string $ip = null): void
    {
        if (! $user instanceof User) {
            return;
        }

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $ip,
        ])->save();

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->withProperties(['ip' => $ip])
            ->log('User logged in');
    }
}
