<?php

namespace App\Portal\Models;

use App\Portal\Enums\PortalBroadcastAudience;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortalBroadcast extends PortalModel
{
    use HasUuid;

    protected $fillable = [
        'sender_id', 'audience', 'title', 'body', 'link',
        'notify_in_app', 'notify_email',
        'recipients_count', 'emails_queued_count', 'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'audience' => PortalBroadcastAudience::class,
            'notify_in_app' => 'boolean',
            'notify_email' => 'boolean',
            'recipients_count' => 'integer',
            'emails_queued_count' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(PortalUser::class, 'sender_id');
    }
}
