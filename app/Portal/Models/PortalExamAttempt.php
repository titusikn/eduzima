<?php



namespace App\Portal\Models;



use App\Portal\Enums\PortalExamAttemptStatus;
use App\Portal\Enums\PortalPracticeMode;

use App\Traits\HasUuid;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

use Illuminate\Database\Eloquent\Relations\HasMany;



class PortalExamAttempt extends PortalModel

{

    use HasUuid;



    protected $fillable = [

        'user_id', 'pack_id', 'status', 'practice_mode', 'started_at', 'expires_at', 'submitted_at',

        'question_ids', 'option_orders', 'score', 'max_score', 'percentage', 'passed',
        'grade', 'rank_position', 'total_participants',
        'time_spent_seconds', 'warning_count', 'meta',

    ];



    protected function casts(): array

    {

        return [

            'status' => PortalExamAttemptStatus::class,
            'practice_mode' => PortalPracticeMode::class,

            'started_at' => 'datetime',

            'expires_at' => 'datetime',

            'submitted_at' => 'datetime',

            'question_ids' => 'array',

            'option_orders' => 'array',

            'percentage' => 'decimal:2',

            'passed' => 'boolean',

            'meta' => 'array',

        ];

    }



    public function user(): BelongsTo

    {

        return $this->belongsTo(PortalUser::class, 'user_id');

    }



    public function pack(): BelongsTo

    {

        return $this->belongsTo(PortalExamPack::class, 'pack_id');

    }



    public function answers(): HasMany

    {

        return $this->hasMany(PortalExamAnswer::class, 'attempt_id');

    }



    public function isExpired(): bool

    {

        return $this->expires_at && now()->gte($this->expires_at);

    }



    public function remainingSeconds(): int

    {

        if (! $this->expires_at) {

            return 0;

        }



        return max(0, (int) now()->diffInSeconds($this->expires_at, false));

    }

}


