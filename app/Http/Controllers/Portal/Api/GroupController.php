<?php

namespace App\Http\Controllers\Portal\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\Api\Concerns\RespondsWithJson;
use App\Http\Resources\Portal\PortalStudyGroupResource;
use App\Portal\Enums\PortalPermission;
use App\Portal\Models\PortalStudyGroup;
use App\Portal\Services\PortalStudyGroupService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GroupController extends Controller
{
    use AuthorizesRequests, RespondsWithJson;

    public function index(Request $request, PortalStudyGroupService $groups): JsonResponse
    {
        $this->authorize('viewAny', PortalStudyGroup::class);

        if ($request->boolean('mine')) {
            $items = $groups->groupsForUser($request->user())->map(function ($group) use ($request) {
                $group->is_member = true;

                return $group;
            });

            return $this->success(PortalStudyGroupResource::collection($items));
        }

        $paginator = $groups->browse(
            $request->query('search'),
            $request->query('exam_focus'),
            $request->integer('per_page', 12)
        );

        $userId = $request->user()->id;
        $paginator->getCollection()->transform(function ($group) use ($userId) {
            $group->is_member = $group->members()->where('user_id', $userId)->exists();

            return $group;
        });

        return $this->success([
            'items' => PortalStudyGroupResource::collection($paginator->items()),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(Request $request, PortalStudyGroup $group, PortalStudyGroupService $groups): JsonResponse
    {
        $this->authorize('view', $group);

        $group->load('owner');
        $group->is_member = $group->members()->where('user_id', $request->user()->id)->exists();

        return $this->success(new PortalStudyGroupResource($group));
    }

    public function join(Request $request, PortalStudyGroup $group, PortalStudyGroupService $groups): JsonResponse
    {
        $this->authorize('view', $group);

        try {
            $groups->joinGroup($request->user(), $group);

            return $this->success(null, 'Joined study group.');
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function leave(Request $request, PortalStudyGroup $group, PortalStudyGroupService $groups): JsonResponse
    {
        try {
            $groups->leaveGroup($request->user(), $group);

            return $this->success(null, 'Left study group.');
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function store(Request $request, PortalStudyGroupService $groups): JsonResponse
    {
        $this->authorize('create', PortalStudyGroup::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'exam_focus' => ['nullable', 'string', 'max:64'],
            'visibility' => ['nullable', 'in:public,private'],
            'max_members' => ['nullable', 'integer', 'min:2', 'max:500'],
        ]);

        try {
            $group = $groups->createGroup($request->user(), $validated);
            $group->load('owner');
            $group->is_member = true;

            return $this->success(new PortalStudyGroupResource($group), 'Study group created.', 201);
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 422);
        }
    }
}
