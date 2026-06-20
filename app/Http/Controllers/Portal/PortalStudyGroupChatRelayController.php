<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Portal\Events\PortalStudyGroupChatMessageRelayed;
use App\Portal\Models\PortalStudyGroup;
use App\Portal\Services\PortalStudyGroupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Persists a group chat message and broadcasts it to online members.
 *
 * Messages are stored on the server so every member (including those who were
 * offline when it was sent, or who join later) can read the full history via
 * polling. Realtime broadcast is a best-effort enhancement on top of that.
 */
class PortalStudyGroupChatRelayController extends Controller
{
    public function __invoke(
        PortalStudyGroup $group,
        Request $request,
        PortalStudyGroupService $groups,
    ): JsonResponse {
        $user = auth('portal')->user();
        abort_unless($user, 403);

        $validated = $request->validate([
            'id' => 'required|uuid',
            'body' => 'nullable|string|max:5000',
            'client_timestamp' => 'required|integer',
            'attachment' => 'nullable|array',
            'attachment.name' => 'required_with:attachment|string|max:255',
            'attachment.url' => 'required_with:attachment|string|max:2048',
            'attachment.kind' => 'nullable|string|max:20',
            'attachment.mime' => 'nullable|string|max:150',
            'attachment.size' => 'nullable|integer',
            'attachment.ext' => 'nullable|string|max:20',
        ]);

        $message = $groups->postChatMessage($user, $group, $validated);
        $payload = $message->toChatPayload();

        $relayed = true;

        try {
            broadcast(new PortalStudyGroupChatMessageRelayed($group, $payload))->toOthers();
        } catch (\Throwable $e) {
            report($e);
            $relayed = false;
        }

        return response()->json([
            'relayed' => $relayed,
            'message' => $payload,
        ]);
    }
}
