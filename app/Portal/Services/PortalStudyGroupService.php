<?php

namespace App\Portal\Services;

use App\Portal\Enums\PortalCommunityNotificationType;
use App\Portal\Enums\PortalPermission;
use App\Portal\Enums\PortalStudyGroupInviteStatus;
use App\Portal\Enums\PortalStudyGroupMemberRole;
use App\Portal\Enums\PortalStudyGroupResourceType;
use App\Portal\Enums\PortalStudyGroupVisibility;
use App\Portal\Events\PortalCommunityNotificationSent;
use App\Portal\Models\PortalCommunityNotification;
use App\Portal\Models\PortalStudyGroup;
use App\Portal\Models\PortalStudyGroupInvitation;
use App\Portal\Models\PortalStudyGroupMember;
use App\Portal\Models\PortalStudyGroupMessage;
use App\Portal\Models\PortalStudyGroupResource;
use App\Portal\Models\PortalUser;
use App\Portal\Support\PortalFileUploadValidator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortalStudyGroupService
{
    public function assertCanJoin(PortalUser $user): void
    {
        if (! $user->hasPortalPermission(PortalPermission::JoinGroups)) {
            throw new RuntimeException('You do not have permission to join study groups.');
        }

        if (! $user->isCommunityActive()) {
            throw new RuntimeException('Your account is suspended or inactive.');
        }
    }

    public function browse(?string $search = null, ?string $examFocus = null, int $perPage = 12): LengthAwarePaginator
    {
        $query = PortalStudyGroup::query()
            ->with('owner')
            ->where('is_active', true)
            ->where('visibility', PortalStudyGroupVisibility::Public);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', '%'.$search.'%')
                    ->orWhere('description', 'ilike', '%'.$search.'%');
            });
        }

        if ($examFocus) {
            $query->where('exam_focus', $examFocus);
        }

        return $query->orderByDesc('members_count')->latest()->paginate($perPage);
    }

    /**
     * @return Collection<int, PortalStudyGroup>
     */
    public function groupsForUser(PortalUser $user): Collection
    {
        return PortalStudyGroup::query()
            ->with('owner')
            ->whereHas('members', fn ($q) => $q->where('user_id', $user->id))
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    public function createGroup(PortalUser $user, array $data): PortalStudyGroup
    {
        $this->assertCanJoin($user);

        return DB::connection(config('cbt_portal.database_connection'))->transaction(function () use ($user, $data) {
            $slug = Str::slug($data['name']);
            $base = $slug;
            $i = 1;

            while (PortalStudyGroup::query()->where('slug', $slug)->exists()) {
                $slug = $base.'-'.$i++;
            }

            // Null max_members = unlimited (the default behaviour now).
            $maxMembers = array_key_exists('max_members', $data)
                ? ($data['max_members'] === null || $data['max_members'] === '' ? null : (int) $data['max_members'])
                : null;

            $group = PortalStudyGroup::query()->create([
                'owner_id' => $user->id,
                'name' => $data['name'],
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'exam_focus' => $data['exam_focus'] ?? null,
                'visibility' => $data['visibility'] ?? PortalStudyGroupVisibility::Public->value,
                'max_members' => $maxMembers,
                'members_count' => 1,
                'resources_count' => 0,
                'is_active' => true,
            ]);

            PortalStudyGroupMember::query()->create([
                'group_id' => $group->id,
                'user_id' => $user->id,
                'role' => PortalStudyGroupMemberRole::Owner,
                'joined_at' => now(),
            ]);

            return $group->fresh(['owner']);
        });
    }

    public function updateGroup(PortalUser $user, PortalStudyGroup $group, array $data): PortalStudyGroup
    {
        $this->assertCanManage($user, $group);

        $maxMembers = array_key_exists('max_members', $data)
            ? ($data['max_members'] === null || $data['max_members'] === '' ? null : (int) $data['max_members'])
            : $group->max_members;

        if ($maxMembers !== null && $maxMembers < $group->members_count) {
            throw new RuntimeException("Max members cannot be less than the current member count ({$group->members_count}).");
        }

        $group->update([
            'name' => $data['name'] ?? $group->name,
            'description' => $data['description'] ?? $group->description,
            'exam_focus' => $data['exam_focus'] ?? $group->exam_focus,
            'visibility' => $data['visibility'] ?? $group->visibility->value,
            'max_members' => $maxMembers,
        ]);

        return $group->fresh(['owner', 'members.user']);
    }

    public function removeMember(PortalUser $actor, PortalStudyGroup $group, PortalStudyGroupMember $member): void
    {
        $this->assertCanManage($actor, $group);

        if ($member->group_id !== $group->id) {
            throw new RuntimeException('That member does not belong to this group.');
        }

        if ($member->role === PortalStudyGroupMemberRole::Owner) {
            throw new RuntimeException('The group owner cannot be removed.');
        }

        if ($member->user_id === $actor->id) {
            throw new RuntimeException('Use "Leave group" to remove yourself.');
        }

        DB::connection(config('cbt_portal.database_connection'))->transaction(function () use ($member, $group) {
            $removedUserId = $member->user_id;
            $member->delete();
            $group->decrement('members_count');

            $this->notifyUser(
                $removedUserId,
                null,
                PortalCommunityNotificationType::GroupJoin,
                "You were removed from {$group->name}",
                'A group manager removed you from this study group.',
                route('learn.study-groups'),
            );
        });
    }

    public function joinGroup(PortalUser $user, PortalStudyGroup $group): PortalStudyGroupMember
    {
        $this->assertCanJoin($user);

        if ($this->isMember($user, $group)) {
            throw new RuntimeException('You are already a member of this group.');
        }

        if (! $group->is_active) {
            throw new RuntimeException('This group is not active.');
        }

        if (! $group->hasCapacity()) {
            throw new RuntimeException('This group is full.');
        }

        if ($group->visibility !== PortalStudyGroupVisibility::Public) {
            throw new RuntimeException('This group requires an invitation to join.');
        }

        return $this->addMember($group, $user, PortalStudyGroupMemberRole::Member);
    }

    public function leaveGroup(PortalUser $user, PortalStudyGroup $group): void
    {
        $membership = $this->membership($user, $group);

        if (! $membership) {
            throw new RuntimeException('You are not a member of this group.');
        }

        if ($membership->role === PortalStudyGroupMemberRole::Owner) {
            throw new RuntimeException('Owners cannot leave. Transfer ownership or delete the group.');
        }

        DB::connection(config('cbt_portal.database_connection'))->transaction(function () use ($membership, $group) {
            $membership->delete();
            $group->decrement('members_count');
        });
    }

    public function inviteMember(PortalUser $inviter, PortalStudyGroup $group, string $email): PortalStudyGroupInvitation
    {
        $this->assertCanManage($inviter, $group);

        $email = strtolower(trim($email));
        $invitee = PortalUser::query()->where('email', $email)->first();

        if ($invitee && $this->isMember($invitee, $group)) {
            throw new RuntimeException('That user is already a member.');
        }

        $existing = PortalStudyGroupInvitation::query()
            ->where('group_id', $group->id)
            ->where('invitee_email', $email)
            ->where('status', PortalStudyGroupInviteStatus::Pending)
            ->first();

        if ($existing?->isPending()) {
            throw new RuntimeException('An invitation is already pending for this email.');
        }

        $invitation = PortalStudyGroupInvitation::query()->create([
            'group_id' => $group->id,
            'inviter_id' => $inviter->id,
            'invitee_email' => $email,
            'invitee_user_id' => $invitee?->id,
            'token' => Str::random(48),
            'status' => PortalStudyGroupInviteStatus::Pending,
            'expires_at' => now()->addDays((int) config('cbt_portal.study_groups.invite_expiry_days', 7)),
        ]);

        if ($invitee) {
            $this->notifyUser(
                $invitee->id,
                $inviter,
                PortalCommunityNotificationType::GroupInvite,
                "Invitation to join {$group->name}",
                "{$inviter->name} invited you to a study group.",
                route('learn.study-groups.show', $group).'?invite='.$invitation->token,
            );
        }

        return $invitation;
    }

    public function acceptInvite(PortalUser $user, PortalStudyGroupInvitation $invitation): PortalStudyGroupMember
    {
        if (! $invitation->isPending()) {
            throw new RuntimeException('This invitation is no longer valid.');
        }

        if (strtolower($user->email) !== strtolower($invitation->invitee_email)) {
            throw new RuntimeException('This invitation was sent to a different email address.');
        }

        $group = $invitation->group;

        if ($this->isMember($user, $group)) {
            $invitation->update([
                'status' => PortalStudyGroupInviteStatus::Accepted,
                'accepted_at' => now(),
                'invitee_user_id' => $user->id,
            ]);

            return $this->membership($user, $group);
        }

        if (! $group->hasCapacity()) {
            throw new RuntimeException('This group is full.');
        }

        return DB::connection(config('cbt_portal.database_connection'))->transaction(function () use ($user, $invitation, $group) {
            $member = $this->addMember($group, $user, PortalStudyGroupMemberRole::Member);

            $invitation->update([
                'status' => PortalStudyGroupInviteStatus::Accepted,
                'accepted_at' => now(),
                'invitee_user_id' => $user->id,
            ]);

            $this->notifyUser(
                $group->owner_id,
                $user,
                PortalCommunityNotificationType::GroupJoin,
                "{$user->name} joined {$group->name}",
                null,
                route('learn.study-groups.show', $group),
            );

            return $member;
        });
    }

    public function saveNote(PortalUser $user, PortalStudyGroup $group, array $data): PortalStudyGroupResource
    {
        $this->assertIsMember($user, $group);

        return DB::connection(config('cbt_portal.database_connection'))->transaction(function () use ($user, $group, $data) {
            $resource = PortalStudyGroupResource::query()->create([
                'group_id' => $group->id,
                'user_id' => $user->id,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'resource_type' => PortalStudyGroupResourceType::Note,
                'body' => $data['body'],
            ]);

            $group->increment('resources_count');
            $this->notifyGroupMembers($group, $user, $resource);

            return $resource->load('uploader');
        });
    }

    public function uploadFile(PortalUser $user, PortalStudyGroup $group, UploadedFile $file, array $data): PortalStudyGroupResource
    {
        $this->assertIsMember($user, $group);

        PortalFileUploadValidator::assertStudyGroupFile($file);

        $ext = strtolower($file->getClientOriginalExtension());
        $type = PortalStudyGroupResourceType::fromMimeOrExtension($file->getMimeType(), $ext);

        if (! $type || $type === PortalStudyGroupResourceType::Note) {
            throw new RuntimeException('Unsupported file type. Upload PDF, DOCX, PPT, images, or videos.');
        }

        $path = $file->store("study-groups/{$group->uuid}", 'portal');

        return DB::connection(config('cbt_portal.database_connection'))->transaction(function () use ($user, $group, $file, $data, $type, $path) {
            $resource = PortalStudyGroupResource::query()->create([
                'group_id' => $group->id,
                'user_id' => $user->id,
                'title' => $data['title'] ?: $file->getClientOriginalName(),
                'description' => $data['description'] ?? null,
                'resource_type' => $type,
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
            ]);

            $group->increment('resources_count');
            $this->notifyGroupMembers($group, $user, $resource);

            return $resource->load('uploader');
        });
    }

    /**
     * Persist a chat message so every member (online or not) can read it.
     *
     * Keyed by the client-generated uuid so retries / offline flushes are
     * idempotent and dedupe cleanly against the realtime broadcast.
     */
    public function postChatMessage(PortalUser $user, PortalStudyGroup $group, array $data): PortalStudyGroupMessage
    {
        $this->assertIsMember($user, $group);

        $body = trim((string) ($data['body'] ?? ''));
        $attachment = $data['attachment'] ?? null;

        if ($body === '' && ! $attachment) {
            throw new RuntimeException('Message is empty.');
        }

        $clientId = $data['id'] ?? (string) Str::uuid();

        $existing = PortalStudyGroupMessage::query()
            ->where('group_id', $group->id)
            ->where('uuid', $clientId)
            ->first();

        if ($existing) {
            return $existing->load('author');
        }

        $message = new PortalStudyGroupMessage([
            'group_id' => $group->id,
            'user_id' => $user->id,
            'body' => $body !== '' ? $body : null,
            'attachment' => $attachment,
            'client_ts' => $data['client_timestamp'] ?? now()->valueOf(),
        ]);
        $message->uuid = $clientId;
        $message->save();

        return $message->load('author');
    }

    /**
     * Fetch chat messages for a group, optionally only those newer than $afterSeq.
     *
     * @return Collection<int, PortalStudyGroupMessage>
     */
    public function chatMessages(PortalUser $user, PortalStudyGroup $group, ?int $afterSeq = null, int $limit = 200): Collection
    {
        $this->assertIsMember($user, $group);

        $query = PortalStudyGroupMessage::query()
            ->with('author')
            ->where('group_id', $group->id);

        if ($afterSeq !== null) {
            return $query->where('id', '>', $afterSeq)
                ->orderBy('id')
                ->limit($limit)
                ->get();
        }

        // Initial load: newest N, returned in chronological order.
        return $query->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->sortBy('id')
            ->values();
    }

    /**
     * Store a chat attachment and return relayable metadata.
     *
     * Chat history itself is never stored on the server, but a shared file must
     * be hosted somewhere so other members can preview/download it. The file is
     * kept on the portal disk and served back through a membership-gated route.
     *
     * @return array<string, mixed>
     */
    public function storeChatAttachment(PortalUser $user, PortalStudyGroup $group, UploadedFile $file): array
    {
        $this->assertIsMember($user, $group);

        PortalFileUploadValidator::assertStudyGroupFile($file);

        $ext = strtolower($file->getClientOriginalExtension());
        $mime = $file->getMimeType();
        $storedName = (string) Str::ulid().($ext !== '' ? '.'.$ext : '');
        $path = $file->storeAs("study-groups/{$group->uuid}/chat", $storedName, 'portal');

        return [
            'name' => $file->getClientOriginalName(),
            'file' => basename($path),
            'url' => route('learn.study-groups.chat.attachment.show', [$group, basename($path)]),
            'mime' => $mime,
            'size' => $file->getSize(),
            'kind' => $this->chatAttachmentKind($mime, $ext),
            'ext' => $ext,
        ];
    }

    public function streamChatAttachment(PortalUser $user, PortalStudyGroup $group, string $file, bool $download = false): StreamedResponse
    {
        $this->assertIsMember($user, $group);

        if (str_contains($file, '..') || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $file)) {
            throw new RuntimeException('Invalid attachment reference.');
        }

        $path = "study-groups/{$group->uuid}/chat/{$file}";

        if (! Storage::disk('portal')->exists($path)) {
            throw new RuntimeException('Attachment not found.');
        }

        return Storage::disk('portal')->response(
            $path,
            $file,
            [],
            $download ? 'attachment' : 'inline',
        );
    }

    protected function chatAttachmentKind(?string $mime, string $ext): string
    {
        return match (true) {
            str_starts_with((string) $mime, 'image/') || in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) => 'image',
            str_starts_with((string) $mime, 'video/') || in_array($ext, ['mp4', 'webm', 'mov'], true) => 'video',
            $ext === 'pdf' || str_contains((string) $mime, 'pdf') => 'pdf',
            default => 'file',
        };
    }

    public function deleteResource(PortalUser $user, PortalStudyGroupResource $resource): void
    {
        $group = $resource->group;
        $membership = $this->membership($user, $group);

        if (! $membership) {
            throw new RuntimeException('You are not a member of this group.');
        }

        if ($resource->user_id !== $user->id && ! $membership->role->canManage()) {
            throw new RuntimeException('You cannot delete this resource.');
        }

        DB::connection(config('cbt_portal.database_connection'))->transaction(function () use ($resource, $group) {
            $resource->deleteFile();
            $resource->delete();
            $group->decrement('resources_count');
        });
    }

    public function downloadResource(PortalUser $user, PortalStudyGroupResource $resource): StreamedResponse
    {
        $this->assertIsMember($user, $resource->group);

        if (! $resource->isFile() || ! $resource->file_path) {
            throw new RuntimeException('This resource is not a downloadable file.');
        }

        if (! Storage::disk('portal')->exists($resource->file_path)) {
            throw new RuntimeException('File not found.');
        }

        return Storage::disk('portal')->download(
            $resource->file_path,
            $resource->original_name ?? $resource->title,
        );
    }

    public function resources(PortalStudyGroup $group, ?string $type = null): Collection
    {
        $query = PortalStudyGroupResource::query()
            ->with('uploader')
            ->where('group_id', $group->id)
            ->latest();

        if ($type) {
            $query->where('resource_type', $type);
        }

        return $query->get();
    }

    public function isMember(PortalUser $user, PortalStudyGroup $group): bool
    {
        return $this->membership($user, $group) !== null;
    }

    public function membership(PortalUser $user, PortalStudyGroup $group): ?PortalStudyGroupMember
    {
        return PortalStudyGroupMember::query()
            ->where('group_id', $group->id)
            ->where('user_id', $user->id)
            ->first();
    }

    public function assertIsMember(PortalUser $user, PortalStudyGroup $group): PortalStudyGroupMember
    {
        $membership = $this->membership($user, $group);

        if (! $membership) {
            throw new RuntimeException('You must be a member to perform this action.');
        }

        return $membership;
    }

    public function assertCanManage(PortalUser $user, PortalStudyGroup $group): PortalStudyGroupMember
    {
        $membership = $this->assertIsMember($user, $group);

        if (! $membership->role->canManage() && $group->owner_id !== $user->id) {
            throw new RuntimeException('Only group owners and admins can manage this group.');
        }

        return $membership;
    }

    public function adminGroups(int $perPage = 15): LengthAwarePaginator
    {
        return PortalStudyGroup::query()
            ->with('owner')
            ->latest()
            ->paginate($perPage);
    }

    public function deactivateGroup(PortalStudyGroup $group): PortalStudyGroup
    {
        $group->update(['is_active' => false]);

        return $group->fresh();
    }

    public function activateGroup(PortalStudyGroup $group): PortalStudyGroup
    {
        $group->update(['is_active' => true]);

        return $group->fresh();
    }

    public function deleteGroup(PortalStudyGroup $group): void
    {
        DB::connection(config('cbt_portal.database_connection'))->transaction(function () use ($group) {
            foreach ($group->resources as $resource) {
                $resource->deleteFile();
            }
            $group->delete();
        });
    }

    /**
     * @return list<string>
     */
    public function examFocusOptions(): array
    {
        return ['JAMB', 'Post-UTME', 'WAEC', 'NECO', 'Medical', 'Engineering', 'UNILAG', 'General'];
    }

    protected function addMember(PortalStudyGroup $group, PortalUser $user, PortalStudyGroupMemberRole $role): PortalStudyGroupMember
    {
        return DB::connection(config('cbt_portal.database_connection'))->transaction(function () use ($group, $user, $role) {
            $member = PortalStudyGroupMember::query()->create([
                'group_id' => $group->id,
                'user_id' => $user->id,
                'role' => $role,
                'joined_at' => now(),
            ]);

            $group->increment('members_count');

            return $member;
        });
    }

    protected function notifyGroupMembers(PortalStudyGroup $group, PortalUser $actor, PortalStudyGroupResource $resource): void
    {
        $memberIds = PortalStudyGroupMember::query()
            ->where('group_id', $group->id)
            ->where('user_id', '!=', $actor->id)
            ->pluck('user_id');

        foreach ($memberIds as $memberId) {
            $this->notifyUser(
                $memberId,
                $actor,
                PortalCommunityNotificationType::GroupResourceAdded,
                "New resource in {$group->name}",
                $resource->title,
                route('learn.study-groups.show', $group),
            );
        }
    }

    protected function notifyUser(
        int $userId,
        ?PortalUser $actor,
        PortalCommunityNotificationType $type,
        string $title,
        ?string $body = null,
        ?string $link = null,
    ): void {
        if ($actor && $actor->id === $userId) {
            return;
        }

        $notification = PortalCommunityNotification::query()->create([
            'user_id' => $userId,
            'actor_id' => $actor?->id,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'link' => $link,
        ]);

        $notification->load(['user', 'actor']);

        // Realtime delivery is best-effort: a missing/unreachable broadcaster
        // (e.g. Reverb not running in local dev) must never break the action.
        try {
            event(new PortalCommunityNotificationSent($notification));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
