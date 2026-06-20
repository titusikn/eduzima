<?php

namespace App\Portal\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PortalStudyGroupMessage extends PortalModel
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'group_id', 'user_id', 'body', 'attachment', 'client_ts',
    ];

    protected function casts(): array
    {
        return [
            'attachment' => 'array',
            'client_ts' => 'integer',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(PortalStudyGroup::class, 'group_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(PortalUser::class, 'user_id');
    }

    /**
     * Serialize to the JSON shape the chat client consumes.
     *
     * @return array<string, mixed>
     */
    public function toChatPayload(): array
    {
        return [
            'id' => $this->uuid,
            'seq' => $this->id,
            'body' => $this->body ?? '',
            'attachment' => $this->attachment,
            'group_uuid' => $this->group?->uuid,
            'sender_uuid' => $this->author?->uuid,
            'sender_name' => $this->author?->name,
            'sender_initials' => $this->author?->initials(),
            'client_timestamp' => $this->client_ts ?? $this->created_at?->valueOf(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
