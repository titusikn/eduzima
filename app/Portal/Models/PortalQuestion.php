<?php



namespace App\Portal\Models;



use App\Portal\Enums\PortalQuestionDifficulty;

use App\Portal\Enums\PortalQuestionType;

use App\Traits\HasUuid;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

use Illuminate\Database\Eloquent\Relations\HasMany;

use Illuminate\Support\Facades\Storage;



class PortalQuestion extends PortalModel

{

    use HasUuid;



    protected $fillable = [

        'pack_id', 'subject_id', 'sort_order', 'question_type', 'difficulty',

        'body', 'explanation', 'image_path', 'marks',

    ];



    protected function casts(): array

    {

        return [

            'question_type' => PortalQuestionType::class,

            'difficulty' => PortalQuestionDifficulty::class,

        ];

    }



    public function pack(): BelongsTo

    {

        return $this->belongsTo(PortalExamPack::class, 'pack_id');

    }



    public function subject(): BelongsTo

    {

        return $this->belongsTo(PortalExamSubject::class, 'subject_id');

    }



    public function options(): HasMany

    {

        return $this->hasMany(PortalQuestionOption::class, 'question_id')->orderBy('sort_order');

    }



    public function imageUrl(): ?string

    {

        if (! $this->image_path) {

            return null;

        }



        return Storage::disk('public')->url($this->image_path);

    }



    public function correctOption(): ?PortalQuestionOption

    {

        return $this->options->firstWhere('is_correct', true);

    }

}


