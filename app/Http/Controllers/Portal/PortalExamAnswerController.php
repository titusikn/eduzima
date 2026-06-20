<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Portal\Enums\PortalExamAttemptStatus;
use App\Portal\Models\PortalExamAttempt;
use App\Portal\Services\PortalCbtExamService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortalExamAnswerController extends Controller
{
    public function store(Request $request, PortalExamAttempt $attempt, PortalCbtExamService $service): JsonResponse
    {
        abort_unless(auth('portal')->check(), 403);
        abort_unless($attempt->user_id === auth('portal')->id(), 403);
        abort_unless($attempt->status === PortalExamAttemptStatus::InProgress, 422);

        $validated = $request->validate([
            'question_id' => 'required|integer',
            'option_id' => 'nullable|integer',
        ]);

        $service->saveAnswer($attempt, (int) $validated['question_id'], $validated['option_id'] ? (int) $validated['option_id'] : null);

        return response()->json(['saved' => true, 'remaining' => $attempt->fresh()->remainingSeconds()]);
    }

    public function violation(Request $request, PortalExamAttempt $attempt, PortalCbtExamService $service): JsonResponse
    {
        abort_unless(auth('portal')->check(), 403);
        abort_unless($attempt->user_id === auth('portal')->id(), 403);

        $type = $request->validate(['type' => 'required|in:tab_switch,fullscreen_exit'])['type'];

        return response()->json($service->recordViolation($attempt->fresh(), $type));
    }
}
