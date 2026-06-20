<?php

namespace App\Portal\Livewire;

use App\Portal\Models\PortalCommunityComment;
use App\Portal\Models\PortalCommunityPost;
use App\Portal\Services\PortalCommunityService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('Community Post')]
class CommunityPostShow extends Component
{
    public PortalCommunityPost $post;

    public string $commentBody = '';

    public ?int $replyToId = null;

    public string $replyBody = '';

    public bool $showReportForm = false;

    public string $reportReason = 'spam';

    public string $reportDetails = '';

    public function mount(PortalCommunityPost $post, PortalCommunityService $community): void
    {
        abort_unless(auth('portal')->user()?->hasPortalPermission('community.participate'), 403);
        $this->post = $community->showPost($post);
    }

    public function postComment(PortalCommunityService $community): void
    {
        $this->validate(['commentBody' => 'required|string|max:5000']);

        try {
            $community->addComment(auth('portal')->user(), $this->post, $this->commentBody);
            $this->commentBody = '';
            $this->post = $community->showPost($this->post->fresh());
            session()->flash('status', 'Comment posted.');
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function startReply(int $commentId): void
    {
        $this->replyToId = $commentId;
        $this->replyBody = '';
    }

    public function cancelReply(): void
    {
        $this->replyToId = null;
        $this->replyBody = '';
    }

    public function postReply(PortalCommunityService $community): void
    {
        $this->validate(['replyBody' => 'required|string|max:5000']);

        try {
            $community->addComment(auth('portal')->user(), $this->post, $this->replyBody, $this->replyToId);
            $this->replyToId = null;
            $this->replyBody = '';
            $this->post = $community->showPost($this->post->fresh());
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function togglePostLike(PortalCommunityService $community): void
    {
        try {
            $community->toggleLike(auth('portal')->user(), $this->post);
            $this->post = $this->post->fresh(['author', 'topLevelComments.author', 'topLevelComments.replies.author']);
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function toggleCommentLike(int $commentId, PortalCommunityService $community): void
    {
        $comment = PortalCommunityComment::query()->findOrFail($commentId);

        try {
            $community->toggleLike(auth('portal')->user(), $comment);
            $this->post = $community->showPost($this->post->fresh());
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function share(PortalCommunityService $community): void
    {
        try {
            $community->sharePost(auth('portal')->user(), $this->post);
            $this->dispatch('copy-share-link', url: route('learn.community.show', $this->post));
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function submitReport(PortalCommunityService $community): void
    {
        $this->validate([
            'reportReason' => 'required|in:spam,harassment,misinformation,other',
            'reportDetails' => 'nullable|string|max:1000',
        ]);

        try {
            $community->reportContent(auth('portal')->user(), $this->post, $this->reportReason, $this->reportDetails);
            $this->showReportForm = false;
            $this->reset(['reportDetails']);
            session()->flash('status', 'Report submitted. Moderators will review it.');
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render(PortalCommunityService $community): mixed
    {
        $user = auth('portal')->user();

        return view('portal.livewire.community-post-show', [
            'postLiked' => $community->userLiked($user, $this->post),
            'likedCommentIds' => $this->post->topLevelComments
                ->flatMap(fn ($c) => collect([$c])->merge($c->replies))
                ->filter(fn (PortalCommunityComment $c) => $community->userLiked($user, $c))
                ->pluck('id')
                ->all(),
        ]);
    }
}
