<?php

namespace App\Portal\Models;

use App\Portal\Enums\PortalCommunityPostCategory;
use App\Traits\HasUuid;
use Database\Factories\Portal\PortalCommunityPostFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PortalCommunityPost extends PortalModel
{
    use HasFactory, HasUuid, SoftDeletes;

    protected static function newFactory(): PortalCommunityPostFactory
    {
        return PortalCommunityPostFactory::new();
    }

    protected $fillable = [
        'user_id', 'category', 'title', 'body', 'is_pinned', 'is_locked',
        'views_count', 'comments_count', 'likes_count', 'shares_count', 'reports_count',
    ];

    protected function casts(): array
    {
        return [
            'category' => PortalCommunityPostCategory::class,
            'is_pinned' => 'boolean',
            'is_locked' => 'boolean',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(PortalUser::class, 'user_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(PortalCommunityComment::class, 'post_id');
    }

    public function topLevelComments(): HasMany
    {
        return $this->comments()->whereNull('parent_id')->latest();
    }

    public function likes(): MorphMany
    {
        return $this->morphMany(PortalCommunityLike::class, 'likeable');
    }

    public function shares(): HasMany
    {
        return $this->hasMany(PortalCommunityShare::class, 'post_id');
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(PortalCommunityReport::class, 'reportable');
    }
}
