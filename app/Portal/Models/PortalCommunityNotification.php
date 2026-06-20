<?php

namespace App\Portal\Models;

use App\Portal\Enums\PortalCommunityNotificationType;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortalCommunityNotification extends PortalModel
{
    use HasUuid;

    protected $fillable = [
        'user_id', 'actor_id', 'type', 'title', 'body', 'link', 'meta', 'read_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => PortalCommunityNotificationType::class,
            'meta' => 'array',
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(PortalUser::class, 'user_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(PortalUser::class, 'actor_id');
    }

    public function isUnread(): bool
    {
        return $this->read_at === null;
    }
}
