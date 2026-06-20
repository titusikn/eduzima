<?php

namespace App\Models;

use App\Enums\ResultBatchStatus;
use App\Traits\BelongsToSchool;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ResultBatch extends BaseModel
{
    use BelongsToSchool, HasUuid, SoftDeletes;

    protected $fillable = [
        'school_id', 'section_id', 'academic_term_id', 'title',
        'ca_max', 'exam_max', 'status', 'is_locked', 'is_published',
        'submitted_by', 'submitted_at', 'approved_by', 'approved_at', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ResultBatchStatus::class,
            'is_locked' => 'boolean',
            'is_published' => 'boolean',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(ResultScore::class);
    }

    public function summaries(): HasMany
    {
        return $this->hasMany(ResultSummary::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ResultComment::class)->latest();
    }

    public function isEditable(): bool
    {
        if ($this->is_locked || $this->is_published || $this->status === ResultBatchStatus::Published) {
            return false;
        }

        return $this->status->canEditScores();
    }

    /** Locked for editing but not yet released to parents/students. */
    public function isLockedPendingPublish(): bool
    {
        return $this->is_locked && ! $this->is_published;
    }

    /** Whether the sheet is visible on parent/student portals. */
    public function isPublished(): bool
    {
        return (bool) $this->is_published;
    }

    public function canPublish(): bool
    {
        return ! $this->is_published;
    }

    /** Draft or submitted sheets can be published directly from the results index. */
    public function canPublishFromIndex(): bool
    {
        return $this->canPublish() && in_array($this->status, [
            ResultBatchStatus::Draft,
            ResultBatchStatus::Submitted,
        ], true);
    }

    public function canReturnToDraftFromIndex(): bool
    {
        return ! in_array($this->status, [
            ResultBatchStatus::Draft,
            ResultBatchStatus::Submitted,
        ], true);
    }

    public function canRevokePublish(): bool
    {
        return $this->is_published;
    }

    /** Principal has approved (workflow), regardless of portal publication. */
    public function isInternallyApproved(): bool
    {
        return in_array($this->status, [ResultBatchStatus::Approved, ResultBatchStatus::Published], true);
    }

    public function canPrincipalApprove(): bool
    {
        return $this->status === ResultBatchStatus::Submitted;
    }

    public function canRevokeApproval(): bool
    {
        return $this->isInternallyApproved();
    }
}
