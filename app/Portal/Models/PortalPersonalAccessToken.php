<?php

namespace App\Portal\Models;

use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

class PortalPersonalAccessToken extends SanctumPersonalAccessToken
{
    protected $table = 'personal_access_tokens';

    protected $connection = 'cbt_portal';

    public function getConnectionName(): ?string
    {
        return config('cbt_portal.database_connection', 'cbt_portal');
    }
}
