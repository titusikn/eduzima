<?php

namespace App\Portal\Models;

use App\Portal\Enums\PortalPermission;
use App\Portal\Enums\PortalUserRole;
use App\Portal\Enums\PortalUserStatus;
use App\Portal\Services\PortalAuthorizationService;
use App\Traits\HasUuid;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Database\Factories\Portal\PortalUserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class PortalUser extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, HasUuid, Notifiable, SoftDeletes;

    protected static function newFactory(): PortalUserFactory
    {
        return PortalUserFactory::new();
    }

    protected $connection = 'cbt_portal';

    protected $table = 'portal_users';

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'avatar',
        'role', 'status', 'community_chat_enabled', 'suspended_at', 'suspension_reason', 'target_exam', 'institution_interest',
        'last_login_at', 'last_login_ip', 'email_verified_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'status' => PortalUserStatus::class,
            'role' => PortalUserRole::class,
            'community_chat_enabled' => 'boolean',
            'suspended_at' => 'datetime',
        ];
    }

    public function wantsCommunityChat(): bool
    {
        return (bool) ($this->community_chat_enabled ?? true);
    }

    public function entitlements(): HasMany
    {
        return $this->hasMany(PortalEntitlement::class, 'user_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PortalPayment::class, 'user_id');
    }

    public function examAttempts(): HasMany
    {
        return $this->hasMany(PortalExamAttempt::class, 'user_id');
    }

    public function communityPosts(): HasMany
    {
        return $this->hasMany(PortalCommunityPost::class, 'user_id');
    }

    public function communityNotifications(): HasMany
    {
        return $this->hasMany(PortalCommunityNotification::class, 'user_id');
    }

    public function isCommunityActive(): bool
    {
        return $this->status === PortalUserStatus::Active;
    }

    public function studyGroupsOwned(): HasMany
    {
        return $this->hasMany(PortalStudyGroup::class, 'owner_id');
    }

    public function studyGroupMemberships(): HasMany
    {
        return $this->hasMany(PortalStudyGroupMember::class, 'user_id');
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === PortalUserRole::SuperAdmin;
    }

    public function isCbtAdministrator(): bool
    {
        return $this->role === PortalUserRole::CbtAdministrator;
    }

    public function isStudentSupport(): bool
    {
        return $this->role === PortalUserRole::StudentSupport;
    }

    public function isStudent(): bool
    {
        return $this->role === PortalUserRole::Student;
    }

    public function isPortalStaff(): bool
    {
        return $this->role->isStaff();
    }

    public function hasPortalPermission(PortalPermission|string $permission): bool
    {
        return app(PortalAuthorizationService::class)->allows($this, $permission);
    }

    public function portalDashboardRoute(): string
    {
        return app(PortalAuthorizationService::class)->dashboardRoute($this);
    }

    /** @deprecated Use isSuperAdmin() or isPortalStaff() */
    public function isAdmin(): bool
    {
        return $this->isPortalStaff();
    }

    public function initials(): string
    {
        return collect(explode(' ', $this->name))
            ->filter()
            ->take(2)
            ->map(fn ($w) => strtoupper(substr($w, 0, 1)))
            ->implode('');
    }
}
