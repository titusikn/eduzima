<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

class InAppNotificationService
{
    public function unreadCount(User $user): int
    {
        return $user->unreadNotifications()->count();
    }

    public function recent(User $user, int $limit = 8): Collection
    {
        return $user->notifications()->latest()->limit($limit)->get();
    }

    public function paginated(User $user, int $perPage = 20): LengthAwarePaginator
    {
        return $user->notifications()->latest()->paginate($perPage);
    }

    public function markRead(User $user, string $id): void
    {
        $user->notifications()->where('id', $id)->first()?->markAsRead();
    }

    public function markAllRead(User $user): void
    {
        $user->unreadNotifications->markAsRead();
    }

    public function indexRouteFor(User $user): ?string
    {
        if ($user->hasRole(RoleName::Parent->value)) {
            return route('parent.notifications');
        }

        if ($user->hasRole(RoleName::Teacher->value)) {
            return route('teacher.notifications');
        }

        if ($user->hasRole(RoleName::Student->value)) {
            return route('student.notifications');
        }

        if ($user->hasRole(RoleName::SchoolAdmin->value) || $user->isSuperAdmin()) {
            return route('admin.notifications');
        }

        if ($user->hasRole(RoleName::Accountant->value)) {
            return route('admin.notifications');
        }

        return null;
    }

    /** @param array<string, mixed> $data */
    public function actionUrlFor(array $data): ?string
    {
        if (! empty($data['invoice_uuid'])) {
            try {
                $url = route('admin.billing.checkout', ['invoiceUuid' => $data['invoice_uuid']]);

                return $this->appendActionQuery($url, $data);
            } catch (\Throwable) {
                // Fall through.
            }
        }

        if (! empty($data['action_route'])) {
            try {
                $params = $data['action_route_params'] ?? [];
                $url = route($data['action_route'], is_array($params) ? $params : []);

                return $this->appendActionQuery($url, $data);
            } catch (\Throwable) {
                // Fall through to other resolution strategies.
            }
        }

        if (! empty($data['action_url'])) {
            $path = parse_url($data['action_url'], PHP_URL_PATH);
            if (is_string($path) && $path !== '') {
                return url($path);
            }

            return $data['action_url'];
        }

        if (($data['category'] ?? '') === 'billing') {
            return route('admin.billing');
        }

        return null;
    }

    /** @param array<string, mixed> $data */
    protected function appendActionQuery(string $url, array $data): string
    {
        $query = $data['action_query'] ?? [];

        if (! is_array($query) || $query === []) {
            if (! empty($data['payment_method'])) {
                $query = ['method' => $data['payment_method']];
            }
        }

        if ($query === []) {
            return $url;
        }

        return $url.'?'.http_build_query($query);
    }
}
