<?php

namespace App\Portal\Models;

use App\Portal\Enums\PortalStudyGroupInviteStatus;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortalStudyGroupInvitation extends PortalModel
{
    use HasUuid;

    protected $fillable = [
        'group_id', 'inviter_id', 'invitee_email', 'invitee_user_id',
        'token', 'status', 'expires_at', 'accepted_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PortalStudyGroupInviteStatus::class,
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(PortalStudyGroup::class, 'group_id');
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(PortalUser::class, 'inviter_id');
    }

    public function invitee(): BelongsTo
    {
        return $this->belongsTo(PortalUser::class, 'invitee_user_id');
    }

    public function isPending(): bool
    {
        return $this->status === PortalStudyGroupInviteStatus::Pending
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}
