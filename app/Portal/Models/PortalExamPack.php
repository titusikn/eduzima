<?php



namespace App\Portal\Models;



use App\Portal\Enums\PortalExamType;

use App\Traits\HasUuid;
use Database\Factories\Portal\PortalExamPackFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PortalExamPack extends PortalModel
{
    use HasFactory, HasUuid;

    protected static function newFactory(): PortalExamPackFactory
    {
        return PortalExamPackFactory::new();
    }



    protected $fillable = [

        'category_id', 'university_id', 'faculty_id', 'department_id', 'subject_id', 'exam_type', 'title', 'slug', 'description', 'instructions',

        'year', 'institution', 'starts_at', 'ends_at', 'duration_minutes', 'questions_to_serve',

        'question_count', 'total_marks', 'is_published', 'requires_entitlement', 'max_attempts',

        'retake_period_hours', 'pass_mark', 'warning_limit', 'auto_submit_on_warnings',

        'require_fullscreen', 'shuffle_questions', 'shuffle_options', 'meta',

    ];



    protected function casts(): array

    {

        return [

            'exam_type' => PortalExamType::class,

            'starts_at' => 'datetime',

            'ends_at' => 'datetime',

            'is_published' => 'boolean',

            'requires_entitlement' => 'boolean',

            'auto_submit_on_warnings' => 'boolean',

            'require_fullscreen' => 'boolean',

            'shuffle_questions' => 'boolean',

            'shuffle_options' => 'boolean',

            'meta' => 'array',

        ];

    }



    public function category(): BelongsTo
    {
        return $this->belongsTo(PortalExamCategory::class, 'category_id');
    }

    public function university(): BelongsTo
    {
        return $this->belongsTo(PortalUniversity::class, 'university_id');
    }

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(PortalFaculty::class, 'faculty_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(PortalDepartment::class, 'department_id');
    }

    public function subject(): BelongsTo

    {

        return $this->belongsTo(PortalExamSubject::class, 'subject_id');

    }



    public function questions(): HasMany

    {

        return $this->hasMany(PortalQuestion::class, 'pack_id')->orderBy('sort_order');

    }



    public function attempts(): HasMany

    {

        return $this->hasMany(PortalExamAttempt::class, 'pack_id');

    }



    public function isScheduledOpen(): bool

    {

        if (! $this->is_published) {

            return false;

        }



        $now = now();



        if ($this->starts_at && $now->lt($this->starts_at)) {

            return false;

        }



        if ($this->ends_at && $now->gt($this->ends_at)) {

            return false;

        }



        return true;

    }



    public function effectiveQuestionCount(): int

    {

        return $this->questions_to_serve ?: $this->question_count ?: $this->questions()->count();

    }

    public function effectiveYear(): ?int
    {
        if ($this->year) {
            return (int) $this->year;
        }

        if ($this->title && preg_match('/\b(19|20)\d{2}\b/', $this->title, $matches)) {
            return (int) $matches[0];
        }

        return $this->created_at?->year;
    }

}


