<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Portal\Models\PortalStudyGroup;
use App\Portal\Services\PortalStudyGroupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Returns persisted group chat messages so members can load history and poll
 * for new messages from other members (works without a realtime server).
 */
class PortalStudyGroupChatMessagesController extends Controller
{
    public function __invoke(
        PortalStudyGroup $group,
        Request $request,
        PortalStudyGroupService $groups,
    ): JsonResponse {
        $user = auth('portal')->user();
        abort_unless($user, 403);

        $afterSeq = $request->integer('after');

        try {
            $messages = $groups->chatMessages(
                $user,
                $group,
                $afterSeq > 0 ? $afterSeq : null,
            );
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        $payloads = $messages->map(fn ($message) => $message->toChatPayload())->all();

        return response()->json([
            'messages' => $payloads,
            'latest_seq' => $messages->max('id') ?? $afterSeq,
        ]);
    }
}
