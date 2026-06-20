<?php



namespace App\Portal\Models;



use App\Portal\Enums\PortalExamType;

use App\Traits\HasUuid;
use Database\Factories\Portal\PortalExamSubjectFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PortalExamSubject extends PortalModel
{
    use HasFactory, HasUuid;

    protected static function newFactory(): PortalExamSubjectFactory
    {
        return PortalExamSubjectFactory::new();
    }



    protected $fillable = [

        'exam_type', 'name', 'slug', 'description', 'is_active', 'sort_order',

    ];



    protected function casts(): array

    {

        return [

            'exam_type' => PortalExamType::class,

            'is_active' => 'boolean',

        ];

    }



    public function packs(): HasMany

    {

        return $this->hasMany(PortalExamPack::class, 'subject_id');

    }



    public function questions(): HasMany

    {

        return $this->hasMany(PortalQuestion::class, 'subject_id');

    }

}


