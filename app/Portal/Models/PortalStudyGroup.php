<?php

namespace App\Portal\Models;

use App\Portal\Enums\PortalStudyGroupMemberRole;
use App\Portal\Enums\PortalStudyGroupVisibility;
use App\Traits\HasUuid;
use Database\Factories\Portal\PortalStudyGroupFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PortalStudyGroup extends PortalModel
{
    use HasFactory, HasUuid, SoftDeletes;

    protected static function newFactory(): PortalStudyGroupFactory
    {
        return PortalStudyGroupFactory::new();
    }

    protected $fillable = [
        'owner_id', 'name', 'slug', 'description', 'exam_focus',
        'visibility', 'members_count', 'resources_count', 'max_members', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'visibility' => PortalStudyGroupVisibility::class,
            'is_active' => 'boolean',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(PortalUser::class, 'owner_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(PortalStudyGroupMember::class, 'group_id');
    }

    public function resources(): HasMany
    {
        return $this->hasMany(PortalStudyGroupResource::class, 'group_id');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(PortalStudyGroupInvitation::class, 'group_id');
    }

    public function isUnlimited(): bool
    {
        return $this->max_members === null;
    }

    public function hasCapacity(): bool
    {
        return $this->isUnlimited() || $this->members_count < $this->max_members;
    }

    public function capacityLabel(): string
    {
        return $this->isUnlimited()
            ? $this->members_count.' members'
            : $this->members_count.'/'.$this->max_members.' members';
    }

    public function isJoinable(): bool
    {
        return $this->is_active
            && $this->hasCapacity()
            && $this->visibility === PortalStudyGroupVisibility::Public;
    }
}
