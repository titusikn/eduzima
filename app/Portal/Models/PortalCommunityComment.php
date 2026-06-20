<?php

namespace App\Portal\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PortalCommunityComment extends PortalModel
{
    use SoftDeletes;

    protected $fillable = [
        'post_id', 'user_id', 'parent_id', 'body', 'likes_count', 'replies_count',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(PortalCommunityPost::class, 'post_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(PortalUser::class, 'user_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(PortalCommunityComment::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(PortalCommunityComment::class, 'parent_id')->oldest();
    }

    public function likes(): MorphMany
    {
        return $this->morphMany(PortalCommunityLike::class, 'likeable');
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(PortalCommunityReport::class, 'reportable');
    }
}
