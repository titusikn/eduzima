<?php

namespace App\Portal\Models;

use Illuminate\Database\Eloquent\Model;

abstract class PortalModel extends Model
{
    public function getConnectionName(): ?string
    {
        return config('cbt_portal.database_connection', 'cbt_portal');
    }
}
