<?php

namespace App\Portal\Models;

use Illuminate\Database\Eloquent\Model;

class PortalSetting extends Model
{
    protected $connection = 'cbt_portal';

    protected $table = 'portal_settings';

    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }
}
