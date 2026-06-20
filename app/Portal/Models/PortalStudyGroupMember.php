<?php

namespace App\Portal\Models;

use App\Portal\Enums\PortalStudyGroupMemberRole;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortalStudyGroupMember extends PortalModel
{
    protected $fillable = ['group_id', 'user_id', 'role', 'joined_at'];

    protected function casts(): array
    {
        return [
            'role' => PortalStudyGroupMemberRole::class,
            'joined_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(PortalStudyGroup::class, 'group_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(PortalUser::class, 'user_id');
    }
}
