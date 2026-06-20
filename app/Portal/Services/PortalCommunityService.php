<?php

namespace App\Portal\Services;

use App\Portal\Enums\PortalCommunityNotificationType;
use App\Portal\Enums\PortalCommunityPostCategory;
use App\Portal\Enums\PortalCommunityReportStatus;
use App\Portal\Enums\PortalPermission;
use App\Portal\Enums\PortalUserRole;
use App\Portal\Enums\PortalUserStatus;
use App\Portal\Events\PortalCommunityNotificationSent;
use App\Portal\Models\PortalCommunityComment;
use App\Portal\Models\PortalCommunityLike;
use App\Portal\Models\PortalCommunityMessage;
use App\Portal\Models\PortalCommunityNotification;
use App\Portal\Models\PortalCommunityPost;
use App\Portal\Models\PortalStudyGroup;
use App\Portal\Models\PortalCommunityReport;
use App\Portal\Models\PortalCommunityShare;
use App\Portal\Models\PortalUser;
use App\Portal\Support\PortalSanitizer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PortalCommunityService
{
    public function assertCanParticipate(PortalUser $user): void
    {
        if (! $user->hasPortalPermission(PortalPermission::ParticipateCommunity)) {
            throw new RuntimeException('You do not have permission to participate in the community.');
        }

        if (! $user->isCommunityActive()) {
            throw new RuntimeException('Your account is suspended. Contact support.');
        }
    }

    /**
     * Latest community chat messages, oldest-first for display.
     *
     * @return Collection<int, PortalCommunityMessage>
     */
    public function chatMessages(int $limit = 100): Collection
    {
        return PortalCommunityMessage::query()
            ->with('author')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values();
    }

    public function postMessage(PortalUser $user, string $body): PortalCommunityMessage
    {
        $this->assertCanParticipate($user);
        $this->assertChatEnabled($user);

        $body = trim($body);

        if ($body === '') {
            throw new RuntimeException('Message cannot be empty.');
        }

        return PortalCommunityMessage::query()->create([
            'user_id' => $user->id,
            'type' => 'text',
            'body' => PortalSanitizer::text($body),
        ]);
    }

    public function shareGroupToCommunity(PortalUser $user, PortalStudyGroup $group, ?string $note = null): PortalCommunityMessage
    {
        $this->assertCanParticipate($user);

        return PortalCommunityMessage::query()->create([
            'user_id' => $user->id,
            'type' => 'group_share',
            'body' => $note ? PortalSanitizer::text($note) : "Join my study group: {$group->name}",
            'meta' => [
                'group_id' => $group->id,
                'group_uuid' => $group->uuid,
                'group_name' => $group->name,
                'group_focus' => $group->exam_focus,
                'group_url' => route('learn.study-groups.show', $group),
            ],
        ]);
    }

    public function deleteMessage(PortalUser $user, PortalCommunityMessage $message): void
    {
        if ($message->user_id !== $user->id && ! $user->hasPortalPermission(PortalPermission::ModerateCommunity)) {
            throw new RuntimeException('You can only delete your own messages.');
        }

        $message->delete();
    }

    public function setChatPreference(PortalUser $user, bool $enabled): void
    {
        $user->update(['community_chat_enabled' => $enabled]);
    }

    protected function assertChatEnabled(PortalUser $user): void
    {
        if (! $user->wantsCommunityChat()) {
            throw new RuntimeException('Enable community messages to post.');
        }
    }

    public function feed(?string $category = null, int $perPage = 12): LengthAwarePaginator
    {
        $query = PortalCommunityPost::query()
            ->with(['author'])
            ->withCount('likes')
            ->latest('is_pinned')
            ->latest('created_at');

        if ($category) {
            $query->where('category', $category);
        }

        return $query->paginate($perPage);
    }

    public function createPost(PortalUser $user, array $data): PortalCommunityPost
    {
        $this->assertCanParticipate($user);

        return PortalCommunityPost::query()->create([
            'user_id' => $user->id,
            'category' => $data['category'],
            'title' => PortalSanitizer::title($data['title']),
            'body' => PortalSanitizer::text($data['body']),
        ]);
    }

    public function showPost(PortalCommunityPost $post): PortalCommunityPost
    {
        $post->increment('views_count');

        return $post->load([
            'author',
            'topLevelComments.author',
            'topLevelComments.replies.author',
        ]);
    }

    public function addComment(PortalUser $user, PortalCommunityPost $post, string $body, ?int $parentId = null): PortalCommunityComment
    {
        $this->assertCanParticipate($user);

        if ($post->is_locked) {
            throw new RuntimeException('This post is locked.');
        }

        return DB::connection(config('cbt_portal.database_connection'))->transaction(function () use ($user, $post, $body, $parentId) {
            $comment = PortalCommunityComment::query()->create([
                'post_id' => $post->id,
                'user_id' => $user->id,
                'parent_id' => $parentId,
                'body' => $body,
            ]);

            $post->increment('comments_count');

            if ($parentId) {
                PortalCommunityComment::query()->whereKey($parentId)->increment('replies_count');
                $parent = PortalCommunityComment::query()->find($parentId);
                if ($parent && $parent->user_id !== $user->id) {
                    $this->notify(
                        $parent->user_id,
                        $user,
                        PortalCommunityNotificationType::ReplyReceived,
                        "{$user->name} replied to your comment",
                        \Illuminate\Support\Str::limit(strip_tags($body), 120),
                        route('learn.community.show', $post),
                    );
                }
            } elseif ($post->user_id !== $user->id) {
                $this->notify(
                    $post->user_id,
                    $user,
                    PortalCommunityNotificationType::CommentReceived,
                    "{$user->name} commented on your post",
                    \Illuminate\Support\Str::limit(strip_tags($body), 120),
                    route('learn.community.show', $post),
                );
            }

            return $comment->load('author');
        });
    }

    /**
     * @return array{liked: bool, count: int}
     */
    public function toggleLike(PortalUser $user, Model $likeable): array
    {
        $this->assertCanParticipate($user);

        $existing = PortalCommunityLike::query()
            ->where('user_id', $user->id)
            ->where('likeable_type', $likeable->getMorphClass())
            ->where('likeable_id', $likeable->getKey())
            ->first();

        if ($existing) {
            $existing->delete();
            $likeable->decrement('likes_count');

            return ['liked' => false, 'count' => max(0, (int) $likeable->fresh()->likes_count)];
        }

        PortalCommunityLike::query()->create([
            'user_id' => $user->id,
            'likeable_type' => $likeable->getMorphClass(),
            'likeable_id' => $likeable->getKey(),
        ]);
        $likeable->increment('likes_count');

        if ($likeable instanceof PortalCommunityPost && $likeable->user_id !== $user->id) {
            $this->notify(
                $likeable->user_id,
                $user,
                PortalCommunityNotificationType::PostLiked,
                "{$user->name} liked your post",
                $likeable->title,
                route('learn.community.show', $likeable),
            );
        }

        return ['liked' => true, 'count' => (int) $likeable->fresh()->likes_count];
    }

    public function userLiked(PortalUser $user, Model $likeable): bool
    {
        return PortalCommunityLike::query()
            ->where('user_id', $user->id)
            ->where('likeable_type', $likeable->getMorphClass())
            ->where('likeable_id', $likeable->getKey())
            ->exists();
    }

    public function sharePost(PortalUser $user, PortalCommunityPost $post): PortalCommunityShare
    {
        $this->assertCanParticipate($user);

        $share = PortalCommunityShare::query()->firstOrCreate([
            'post_id' => $post->id,
            'user_id' => $user->id,
        ]);

        if ($share->wasRecentlyCreated) {
            $post->increment('shares_count');

            if ($post->user_id !== $user->id) {
                $this->notify(
                    $post->user_id,
                    $user,
                    PortalCommunityNotificationType::PostShared,
                    "{$user->name} shared your post",
                    $post->title,
                    route('learn.community.show', $post),
                );
            }
        }

        return $share;
    }

    public function reportContent(PortalUser $user, Model $reportable, string $reason, ?string $details = null): PortalCommunityReport
    {
        $this->assertCanParticipate($user);

        $report = PortalCommunityReport::query()->create([
            'reporter_id' => $user->id,
            'reportable_type' => $reportable->getMorphClass(),
            'reportable_id' => $reportable->getKey(),
            'reason' => $reason,
            'details' => $details,
            'status' => PortalCommunityReportStatus::Pending,
        ]);

        if ($reportable instanceof PortalCommunityPost) {
            $reportable->increment('reports_count');
        }

        $this->notifyModerators(
            $user,
            PortalCommunityNotificationType::ReportReceived,
            'New community report',
            "Reason: {$reason}",
            route('learn.admin.community'),
            ['report_uuid' => $report->uuid],
        );

        return $report;
    }

    public function deletePost(PortalCommunityPost $post, PortalUser $moderator): void
    {
        $authorId = $post->user_id;
        $title = $post->title;
        $post->delete();

        $this->notify(
            $authorId,
            $moderator,
            PortalCommunityNotificationType::PostRemoved,
            'Your post was removed',
            $title,
            route('learn.community'),
        );
    }

    public function suspendUser(PortalUser $target, PortalUser $moderator, string $reason): PortalUser
    {
        $target->update([
            'status' => PortalUserStatus::Suspended,
            'suspended_at' => now(),
            'suspension_reason' => $reason,
        ]);

        $this->notify(
            $target->id,
            $moderator,
            PortalCommunityNotificationType::UserSuspended,
            'Your account has been suspended',
            $reason,
            route('learn.login'),
        );

        return $target->fresh();
    }

    public function reinstateUser(PortalUser $target): PortalUser
    {
        $target->update([
            'status' => PortalUserStatus::Active,
            'suspended_at' => null,
            'suspension_reason' => null,
        ]);

        return $target->fresh();
    }

    public function reviewReport(PortalCommunityReport $report, PortalUser $moderator, PortalCommunityReportStatus $status, ?string $note = null): PortalCommunityReport
    {
        $report->update([
            'status' => $status,
            'reviewed_by' => $moderator->id,
            'reviewed_at' => now(),
            'admin_note' => $note,
        ]);

        return $report->fresh(['reporter', 'reportable']);
    }

    public function pendingReports(int $perPage = 15): LengthAwarePaginator
    {
        return PortalCommunityReport::query()
            ->with(['reporter', 'reportable'])
            ->where('status', PortalCommunityReportStatus::Pending)
            ->latest()
            ->paginate($perPage);
    }

    /**
     * @return Collection<int, PortalCommunityPost>
     */
    public function recentPosts(int $limit = 20): Collection
    {
        return PortalCommunityPost::query()
            ->with('author')
            ->latest()
            ->limit($limit)
            ->get();
    }

    public function unreadCount(PortalUser $user): int
    {
        return PortalCommunityNotification::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();
    }

    public function notifications(PortalUser $user, int $perPage = 15): LengthAwarePaginator
    {
        return PortalCommunityNotification::query()
            ->with('actor')
            ->where('user_id', $user->id)
            ->latest()
            ->paginate($perPage);
    }

    public function recentNotifications(PortalUser $user, int $limit = 10): Collection
    {
        return PortalCommunityNotification::query()
            ->with('actor')
            ->where('user_id', $user->id)
            ->latest()
            ->limit($limit)
            ->get();
    }

    public function markRead(PortalCommunityNotification $notification): void
    {
        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }
    }

    public function markAllRead(PortalUser $user): void
    {
        PortalCommunityNotification::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    /**
     * @return list<array{value: string, label: string, description: string}>
     */
    public function postCategories(): array
    {
        return collect(PortalCommunityPostCategory::cases())
            ->map(fn (PortalCommunityPostCategory $c) => [
                'value' => $c->value,
                'label' => $c->label(),
                'description' => $c->description(),
                'color' => $c->color(),
            ])
            ->all();
    }

    /**
     * Public entry point for creating a single notification (e.g. admin broadcasts),
     * reusing the same persistence + best-effort realtime delivery path.
     */
    public function pushNotification(
        int $userId,
        ?PortalUser $actor,
        PortalCommunityNotificationType $type,
        string $title,
        ?string $body = null,
        ?string $link = null,
        array $meta = [],
    ): PortalCommunityNotification {
        return $this->notify($userId, $actor, $type, $title, $body, $link, $meta);
    }

    protected function notify(
        int $userId,
        ?PortalUser $actor,
        PortalCommunityNotificationType $type,
        string $title,
        ?string $body = null,
        ?string $link = null,
        array $meta = [],
    ): PortalCommunityNotification {
        if ($actor && $actor->id === $userId) {
            return new PortalCommunityNotification;
        }

        $notification = PortalCommunityNotification::query()->create([
            'user_id' => $userId,
            'actor_id' => $actor?->id,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'link' => $link,
            'meta' => $meta ?: null,
        ]);

        $notification->load(['user', 'actor']);

        // Realtime delivery is best-effort: a missing/unreachable broadcaster
        // (e.g. Reverb not running in local dev) must never break the action.
        try {
            event(new PortalCommunityNotificationSent($notification));
        } catch (\Throwable $e) {
            report($e);
        }

        return $notification;
    }

    protected function notifyModerators(
        PortalUser $actor,
        PortalCommunityNotificationType $type,
        string $title,
        ?string $body = null,
        ?string $link = null,
        array $meta = [],
    ): void {
        $moderators = PortalUser::query()
            ->whereIn('role', [PortalUserRole::SuperAdmin, PortalUserRole::CbtAdministrator])
            ->get()
            ->filter(fn (PortalUser $u) => $u->hasPortalPermission(PortalPermission::ModerateCommunity));

        foreach ($moderators as $moderator) {
            $this->notify($moderator->id, $actor, $type, $title, $body, $link, $meta);
        }
    }
}
