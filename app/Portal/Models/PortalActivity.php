<?php

namespace App\Portal\Models;

use Spatie\Activitylog\Models\Activity;

class PortalActivity extends Activity
{
    protected $connection = 'cbt_portal';

    protected $table = 'activity_log';

    public function getConnectionName(): ?string
    {
        return config('cbt_portal.database_connection', 'cbt_portal');
    }
}
