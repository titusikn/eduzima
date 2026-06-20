<?php

namespace App\Http\Controllers\Portal\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\Api\Concerns\RespondsWithJson;
use App\Http\Resources\Portal\PortalExamResource;
use App\Portal\Enums\PortalPermission;
use App\Portal\Models\PortalExamPack;
use App\Portal\Services\PortalCbtExamService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExamController extends Controller
{
    use AuthorizesRequests, RespondsWithJson;

    public function index(Request $request, PortalCbtExamService $exams): JsonResponse
    {
        $this->authorize('viewAny', PortalExamPack::class);
        $user = $request->user();

        if ($user->hasPortalPermission(PortalPermission::ManageExams)) {
            $query = PortalExamPack::query()
                ->with(['category', 'subject'])
                ->when($request->query('category_id'), fn ($q, $id) => $q->where('category_id', $id))
                ->when($request->query('published') !== null, fn ($q) => $q->where('is_published', filter_var($request->query('published'), FILTER_VALIDATE_BOOLEAN)))
                ->orderBy('title');

            $packs = $query->paginate($request->integer('per_page', 15));

            return $this->success([
                'items' => PortalExamResource::collection($packs->items()),
                'pagination' => [
                    'current_page' => $packs->currentPage(),
                    'last_page' => $packs->lastPage(),
                    'per_page' => $packs->perPage(),
                    'total' => $packs->total(),
                ],
            ]);
        }

        abort_unless($user->hasPortalPermission(PortalPermission::TakeExam), 403);

        $packs = $exams->availablePacksForUser(
            $user,
            $request->integer('category_id') ?: null
        );

        return $this->success(PortalExamResource::collection($packs));
    }

    public function show(Request $request, PortalExamPack $exam): JsonResponse
    {
        $this->authorize('view', $exam);
        $user = $request->user();

        $exam->load(['category', 'subject']);

        return $this->success(new PortalExamResource($exam));
    }

    public function start(Request $request, PortalExamPack $exam, PortalCbtExamService $exams): JsonResponse
    {
        $this->authorize('view', $exam);

        try {
            $attempt = $exams->startAttempt($exam, $request->user());

            return $this->success([
                'attempt_uuid' => $attempt->uuid,
                'status' => $attempt->status?->value,
                'expires_at' => $attempt->expires_at?->toIso8601String(),
            ], 'Exam attempt started.', 201);
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 422);
        }
    }
}
