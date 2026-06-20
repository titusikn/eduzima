<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Portal\Models\PortalStudyGroup;
use App\Portal\Services\PortalStudyGroupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Handles file attachments for the ephemeral study group chat.
 *
 * The chat transcript is never persisted on the server, but a shared file has
 * to be hosted so other members can preview/download it. Uploads are stored on
 * the portal disk and served back through a membership-gated route.
 */
class PortalStudyGroupChatAttachmentController extends Controller
{
    public function store(PortalStudyGroup $group, Request $request, PortalStudyGroupService $groups): JsonResponse
    {
        $user = auth('portal')->user();
        abort_unless($user, 403);

        $request->validate([
            'file' => 'required|file|max:'.(int) config('cbt_portal.study_groups.max_file_size_kb', 20480),
        ]);

        try {
            $attachment = $groups->storeChatAttachment($user, $group, $request->file('file'));
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['attachment' => $attachment]);
    }

    public function show(PortalStudyGroup $group, string $file, Request $request, PortalStudyGroupService $groups): StreamedResponse
    {
        $user = auth('portal')->user();
        abort_unless($user, 403);

        try {
            return $groups->streamChatAttachment($user, $group, $file, $request->boolean('download'));
        } catch (\Throwable $e) {
            abort(404);
        }
    }
}
