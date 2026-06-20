<?php

use App\Portal\Models\PortalStudyGroup;
use App\Portal\Models\PortalUser;
use App\Portal\Services\PortalStudyGroupService;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('portal.user.{uuid}', function ($user, string $uuid) {
    if (! $user instanceof PortalUser) {
        return false;
    }

    return (string) $user->uuid === $uuid;
});

Broadcast::channel('portal.group.{groupUuid}', function ($user, string $groupUuid) {
    if (! $user instanceof PortalUser) {
        return false;
    }

    $group = PortalStudyGroup::query()->where('uuid', $groupUuid)->first();
    if (! $group) {
        return false;
    }

    if (! app(PortalStudyGroupService::class)->isMember($user, $group)) {
        return false;
    }

    return [
        'uuid' => $user->uuid,
        'name' => $user->name,
    ];
});
