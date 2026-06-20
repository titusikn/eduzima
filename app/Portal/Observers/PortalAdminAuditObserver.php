<?php

namespace App\Portal\Observers;

use App\Portal\Services\PortalActivityLogService;
use Illuminate\Database\Eloquent\Model;

class PortalAdminAuditObserver
{
    public function __construct(
        protected PortalActivityLogService $activityLog,
    ) {}

    public function created(Model $model): void
    {
        $this->activityLog->logModelEvent('created', $model);
    }

    public function updated(Model $model): void
    {
        if ($model->wasChanged()) {
            $this->activityLog->logModelEvent('updated', $model);
        }
    }

    public function deleted(Model $model): void
    {
        $this->activityLog->logModelEvent('deleted', $model);
    }
}
