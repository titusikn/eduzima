<?php

namespace App\Portal\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PortalCommunityMessage extends PortalModel
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'user_id', 'type', 'body', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(PortalUser::class, 'user_id');
    }

    public function isGroupShare(): bool
    {
        return $this->type === 'group_share';
    }
}
