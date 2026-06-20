<?php

namespace App\Models;

use App\Enums\AnnouncementType;
use App\Enums\CommunicationAudience;
use App\Traits\BelongsToSchool;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolAnnouncement extends BaseModel
{
    use BelongsToSchool, HasUuid;

    protected $fillable = [
        'school_id', 'type', 'title', 'body', 'channels', 'audience', 'section_id',
        'event_starts_at', 'event_ends_at', 'event_location',
        'scheduled_at', 'sent_at', 'recipients_count', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => AnnouncementType::class,
            'audience' => CommunicationAudience::class,
            'channels' => 'array',
            'event_starts_at' => 'datetime',
            'event_ends_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(CommunicationDelivery::class);
    }

    public function hasChannel(string $channel): bool
    {
        return in_array($channel, $this->channels ?? [], true);
    }
}
