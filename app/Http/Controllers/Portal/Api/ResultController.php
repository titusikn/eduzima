<?php

namespace App\Http\Controllers\Portal\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\Api\Concerns\RespondsWithJson;
use App\Http\Resources\Portal\PortalResultResource;
use App\Portal\Enums\PortalPermission;
use App\Portal\Models\PortalExamAttempt;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ResultController extends Controller
{
    use AuthorizesRequests, RespondsWithJson;

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', PortalExamAttempt::class);
        $user = $request->user();

        $query = PortalExamAttempt::query()
            ->with('pack')
            ->whereNotNull('submitted_at')
            ->latest('submitted_at');

        if (! $user->hasPortalPermission(PortalPermission::ManageExams)) {
            abort_unless($user->hasPortalPermission(PortalPermission::ViewResults), 403);
            $query->where('user_id', $user->id);
        } elseif ($request->filled('user_uuid')) {
            $query->whereHas('user', fn ($q) => $q->where('uuid', $request->query('user_uuid')));
        }

        $results = $query->paginate($request->integer('per_page', 15));

        return $this->success([
            'items' => PortalResultResource::collection($results->items()),
            'pagination' => [
                'current_page' => $results->currentPage(),
                'last_page' => $results->lastPage(),
                'per_page' => $results->perPage(),
                'total' => $results->total(),
            ],
        ]);
    }

    public function show(Request $request, PortalExamAttempt $result): JsonResponse
    {
        $this->authorize('view', $result);

        $result->load('pack');

        return $this->success(new PortalResultResource($result));
    }
}
