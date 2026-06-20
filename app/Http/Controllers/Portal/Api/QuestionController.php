<?php

namespace App\Http\Controllers\Portal\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\Api\Concerns\RespondsWithJson;
use App\Http\Resources\Portal\PortalQuestionResource;
use App\Portal\Enums\PortalPermission;
use App\Portal\Models\PortalExamPack;
use App\Portal\Models\PortalQuestion;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuestionController extends Controller
{
    use AuthorizesRequests, RespondsWithJson;

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', PortalQuestion::class);
        $user = $request->user();
        $includeAnswers = $user->hasPortalPermission(PortalPermission::ManageQuestions);

        $validated = $request->validate([
            'pack_uuid' => ['nullable', 'string'],
            'subject_id' => ['nullable', 'integer'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = PortalQuestion::query()
            ->with(['pack', 'subject', 'options'])
            ->orderBy('sort_order');

        if (! empty($validated['pack_uuid'])) {
            $pack = PortalExamPack::query()->where('uuid', $validated['pack_uuid'])->firstOrFail();
            $query->where('pack_id', $pack->id);
        }

        if (! empty($validated['subject_id'])) {
            $query->where('subject_id', $validated['subject_id']);
        }

        if (! $includeAnswers) {
            abort_unless($user->hasPortalPermission(PortalPermission::TakeExam), 403);
        }

        $questions = $query->paginate($validated['per_page'] ?? 20);

        return $this->success([
            'items' => $questions->getCollection()->map(
                fn ($question) => (new PortalQuestionResource($question, $includeAnswers))->resolve($request)
            )->values(),
            'pagination' => [
                'current_page' => $questions->currentPage(),
                'last_page' => $questions->lastPage(),
                'per_page' => $questions->perPage(),
                'total' => $questions->total(),
            ],
        ]);
    }

    public function show(Request $request, PortalQuestion $question): JsonResponse
    {
        $this->authorize('view', $question);
        $includeAnswers = $request->user()->hasPortalPermission(PortalPermission::ManageQuestions);

        $question->load(['pack', 'subject', 'options']);

        return $this->success(new PortalQuestionResource($question, $includeAnswers));
    }
}
