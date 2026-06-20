<?php

namespace App\Http\Controllers\Portal\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\Api\Concerns\RespondsWithJson;
use App\Http\Resources\Portal\PortalCommunityPostResource;
use App\Portal\Enums\PortalCommunityPostCategory;
use App\Portal\Enums\PortalPermission;
use App\Portal\Models\PortalCommunityPost;
use App\Portal\Services\PortalCommunityService;
use App\Portal\Support\PortalSanitizer;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CommunityController extends Controller
{
    use AuthorizesRequests, RespondsWithJson;

    public function index(Request $request, PortalCommunityService $community): JsonResponse
    {
        abort_unless(
            $request->user()->hasPortalPermission(PortalPermission::ParticipateCommunity)
            || $request->user()->hasPortalPermission(PortalPermission::ModerateCommunity),
            403
        );

        $posts = $community->feed(
            $request->query('category'),
            $request->integer('per_page', 12)
        );

        return $this->success([
            'items' => PortalCommunityPostResource::collection($posts->items()),
            'pagination' => [
                'current_page' => $posts->currentPage(),
                'last_page' => $posts->lastPage(),
                'per_page' => $posts->perPage(),
                'total' => $posts->total(),
            ],
        ]);
    }

    public function store(Request $request, PortalCommunityService $community): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['required', Rule::enum(PortalCommunityPostCategory::class)],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
        ]);

        $validated['title'] = PortalSanitizer::title($validated['title']);
        $validated['body'] = PortalSanitizer::text($validated['body']);

        try {
            $this->authorize('create', PortalCommunityPost::class);
            $post = $community->createPost($request->user(), $validated);
            $post->load('author');

            return $this->success(new PortalCommunityPostResource($post), 'Post created.', 201);
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function show(Request $request, PortalCommunityPost $post, PortalCommunityService $community): JsonResponse
    {
        abort_unless(
            $request->user()->hasPortalPermission(PortalPermission::ParticipateCommunity)
            || $request->user()->hasPortalPermission(PortalPermission::ModerateCommunity),
            403
        );

        $post = $community->showPost($post);
        $post->loadCount('likes');

        return $this->success(new PortalCommunityPostResource($post));
    }

    public function comment(Request $request, PortalCommunityPost $post, PortalCommunityService $community): JsonResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'parent_uuid' => ['nullable', 'string'],
        ]);

        $parentId = null;
        if (! empty($validated['parent_uuid'])) {
            $parent = $post->comments()->where('uuid', $validated['parent_uuid'])->firstOrFail();
            $parentId = $parent->id;
        }

        try {
            $this->authorize('view', $post);
            $comment = $community->addComment(
                $request->user(),
                $post,
                PortalSanitizer::text($validated['body'], 5000),
                $parentId
            );

            return $this->success([
                'uuid' => $comment->uuid,
                'body' => $comment->body,
                'created_at' => $comment->created_at?->toIso8601String(),
            ], 'Comment added.', 201);
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function like(Request $request, PortalCommunityPost $post, PortalCommunityService $community): JsonResponse
    {
        try {
            $result = $community->toggleLike($request->user(), $post);

            return $this->success([
                'liked' => $result['liked'],
                'likes_count' => $result['count'],
            ]);
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 422);
        }
    }
}
