<?php



namespace App\Portal\Models;



use App\Traits\HasUuid;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

use Illuminate\Database\Eloquent\Relations\HasMany;



class PortalExamCategory extends PortalModel

{

    use HasUuid;



    protected $fillable = [

        'name', 'slug', 'description', 'access_fee', 'product_id', 'is_active', 'sort_order',

    ];



    protected function casts(): array

    {

        return [

            'access_fee' => 'decimal:2',

            'is_active' => 'boolean',

        ];

    }



    public function product(): BelongsTo

    {

        return $this->belongsTo(PortalProduct::class, 'product_id');

    }



    public function packs(): HasMany

    {

        return $this->hasMany(PortalExamPack::class, 'category_id');

    }



    public function requiresPayment(): bool

    {

        return (float) $this->access_fee > 0;

    }

}


