<?php

namespace App\Portal\Services;

use App\Portal\Enums\PortalUserRole;
use App\Portal\Enums\PortalUserStatus;
use App\Portal\Models\PortalUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PortalAuthService
{
    public function register(array $data): PortalUser
    {
        return DB::connection(config('cbt_portal.database_connection'))->transaction(function () use ($data) {
            $user = PortalUser::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'phone' => $data['phone'] ?? null,
                'target_exam' => $data['target_exam'] ?? null,
                'institution_interest' => $data['institution_interest'] ?? null,
                'role' => PortalUserRole::Student,
                'status' => PortalUserStatus::Active,
            ]);

            return $user;
        });
    }

    public function recordLogin(PortalUser $user, ?string $ip = null): void
    {
        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $ip,
        ])->save();
    }

    public function logout(): void
    {
        Auth::guard('portal')->logout();
        session()->invalidate();
        session()->regenerateToken();
    }
}
