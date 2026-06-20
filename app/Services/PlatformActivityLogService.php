<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\Models\Activity;

class PlatformActivityLogService
{
    public const PER_PAGE = 30;

    public const LOG_NAME = 'platform';

    /**
     * @return array<int, int>
     */
    public function superAdminUserIds(): array
    {
        return Cache::remember('platform.super_admin_user_ids', 300, function (): array {
            return User::role(RoleName::SuperAdmin->value)->pluck('id')->all();
        });
    }

    public function paginate(?string $search = null): LengthAwarePaginator
    {
        $ids = $this->superAdminUserIds();

        $query = Activity::query()
            ->where('causer_type', User::class)
            ->whereIn('causer_id', $ids)
            ->with(['causer' => fn ($q) => $q->withTrashed()])
            ->latest('created_at');

        if ($search !== null && $search !== '') {
            $term = '%'.$search.'%';
            $query->where(function ($q) use ($term) {
                $q->where('description', 'ilike', $term)
                    ->orWhereHas('causer', function ($uq) use ($term) {
                        $uq->where('name', 'ilike', $term)
                            ->orWhere('email', 'ilike', $term);
                    });
            });
        }

        return $query->paginate(self::PER_PAGE);
    }

    public function log(string $description, ?Model $subject = null, array $properties = []): void
    {
        $user = auth()->user();

        if (! $user instanceof User || ! $user->isSuperAdmin()) {
            return;
        }

        $logger = activity(self::LOG_NAME)
            ->causedBy($user)
            ->withProperties($properties);

        if ($subject !== null) {
            $logger->performedOn($subject);
        }

        $logger->log($description);
    }

    public function actionLabel(Activity $activity): string
    {
        $description = trim($activity->description);

        if ($description !== '') {
            return $description;
        }

        if ($activity->event) {
            return ucfirst(str_replace('_', ' ', $activity->event));
        }

        return 'Activity recorded';
    }
}
