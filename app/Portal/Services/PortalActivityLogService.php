<?php

namespace App\Portal\Services;

use App\Portal\Models\PortalActivity;
use App\Portal\Models\PortalUser;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class PortalActivityLogService
{
    public const LOG_NAME = 'portal_admin';

    /** @var list<string> */
    protected array $hiddenAttributes = [
        'password',
        'remember_token',
        'gateway_response',
    ];

    public function log(
        string $description,
        ?PortalUser $causer = null,
        ?Model $subject = null,
        ?string $event = null,
        array $properties = [],
        ?Request $request = null,
    ): void {
        $causer ??= auth('portal')->user();

        if (! $causer instanceof PortalUser || ! $causer->isPortalStaff()) {
            return;
        }

        $request ??= request();

        PortalActivity::query()->create([
            'log_name' => self::LOG_NAME,
            'description' => $description,
            'subject_type' => $subject ? $subject->getMorphClass() : null,
            'subject_id' => $subject?->getKey(),
            'causer_type' => $causer->getMorphClass(),
            'causer_id' => $causer->getKey(),
            'event' => $event,
            'properties' => $properties === [] ? null : $this->sanitizeProperties($properties),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent() ? Str::limit($request->userAgent(), 500) : null,
        ]);
    }

    public function logModelEvent(string $event, Model $model, array $extra = []): void
    {
        $type = class_basename($model);
        $identifier = $model->getAttribute('uuid') ?? $model->getKey();

        $properties = array_merge($extra, [
            'model' => $type,
            'identifier' => $identifier,
        ]);

        if ($event === 'updated' && method_exists($model, 'getChanges')) {
            $properties['changes'] = $this->sanitizeProperties($model->getChanges());
        }

        if ($event === 'created' && method_exists($model, 'getAttributes')) {
            $properties['attributes'] = $this->sanitizeProperties(
                Arr::except($model->getAttributes(), $this->hiddenAttributes)
            );
        }

        $this->log(
            description: ucfirst($event)." {$type}",
            subject: $model,
            event: $event,
            properties: $properties,
        );
    }

    public function logAdminRequest(Request $request): void
    {
        if (! $request->user('portal')?->isPortalStaff()) {
            return;
        }

        if (! $request->isMethodSafe() && $request->routeIs('learn.admin.*')) {
            $this->log(
                description: strtoupper($request->method()).' '.$request->path(),
                event: 'http',
                properties: [
                    'route' => $request->route()?->getName(),
                    'method' => $request->method(),
                ],
                request: $request,
            );
        }
    }

    public function paginate(?string $search = null, int $perPage = 30): LengthAwarePaginator
    {
        $query = PortalActivity::query()
            ->where('log_name', self::LOG_NAME)
            ->with(['causer'])
            ->latest('created_at');

        if ($search) {
            $term = '%'.$search.'%';
            $query->where(function ($q) use ($term) {
                $q->where('description', 'ilike', $term)
                    ->orWhere('event', 'ilike', $term)
                    ->orWhere('properties', 'ilike', $term);
            });
        }

        return $query->paginate($perPage);
    }

    protected function sanitizeProperties(array $data): array
    {
        return collect($data)
            ->except($this->hiddenAttributes)
            ->map(function ($value) {
                if (is_array($value)) {
                    return $this->sanitizeProperties($value);
                }

                return $value;
            })
            ->all();
    }
}
