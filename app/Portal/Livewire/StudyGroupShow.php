<?php

namespace App\Portal\Livewire;

use App\Portal\Models\PortalStudyGroup;
use App\Portal\Models\PortalStudyGroupInvitation;
use App\Portal\Models\PortalStudyGroupMember;
use App\Portal\Models\PortalStudyGroupResource;
use App\Portal\Services\PortalCommunityService;
use App\Portal\Services\PortalStudyGroupService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.portal')]
#[Title('Study Group')]
class StudyGroupShow extends Component
{
    use WithFileUploads;

    public PortalStudyGroup $group;

    public string $tab = 'chat';

    public string $resourceFilter = '';

    public string $inviteEmail = '';

    public string $noteTitle = '';

    public string $noteBody = '';

    public string $fileTitle = '';

    public string $fileDescription = '';

    public $uploadFile;

    public ?string $viewNoteUuid = null;

    // Settings form
    public string $settingsName = '';

    public string $settingsDescription = '';

    public string $settingsExamFocus = '';

    public string $settingsVisibility = 'public';

    public bool $settingsUnlimited = true;

    public ?int $settingsMaxMembers = null;

    public function mount(PortalStudyGroup $group, PortalStudyGroupService $groups): void
    {
        abort_unless(auth('portal')->user()?->hasPortalPermission('study_groups.join'), 403);

        $this->group = $group->load(['owner', 'members.user']);

        $inviteToken = request()->query('invite');
        if ($inviteToken) {
            $invitation = PortalStudyGroupInvitation::query()->where('token', $inviteToken)->first();
            if ($invitation && $invitation->group_id === $group->id) {
                try {
                    $groups->acceptInvite(auth('portal')->user(), $invitation);
                    session()->flash('status', 'You joined the group!');
                    $this->group = $group->fresh(['owner', 'members.user']);
                } catch (\Throwable $e) {
                    session()->flash('error', $e->getMessage());
                }
            }
        }

        $this->syncSettingsForm();
    }

    protected function syncSettingsForm(): void
    {
        $this->settingsName = $this->group->name;
        $this->settingsDescription = (string) $this->group->description;
        $this->settingsExamFocus = (string) ($this->group->exam_focus ?? '');
        $this->settingsVisibility = $this->group->visibility->value;
        $this->settingsUnlimited = $this->group->isUnlimited();
        $this->settingsMaxMembers = $this->group->max_members;
    }

    public function saveSettings(PortalStudyGroupService $groups): void
    {
        $this->validate([
            'settingsName' => 'required|string|max:255',
            'settingsDescription' => 'nullable|string|max:2000',
            'settingsExamFocus' => 'nullable|string|max:64',
            'settingsVisibility' => 'required|in:public,private,invite_only',
            'settingsMaxMembers' => 'nullable|integer|min:2|max:5000',
        ]);

        try {
            $this->group = $groups->updateGroup(auth('portal')->user(), $this->group, [
                'name' => $this->settingsName,
                'description' => $this->settingsDescription,
                'exam_focus' => $this->settingsExamFocus ?: null,
                'visibility' => $this->settingsVisibility,
                'max_members' => $this->settingsUnlimited ? null : $this->settingsMaxMembers,
            ]);
            $this->syncSettingsForm();
            session()->flash('status', 'Group settings updated.');
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function removeMember(int $memberId, PortalStudyGroupService $groups): void
    {
        $member = PortalStudyGroupMember::query()->whereKey($memberId)->first();

        if (! $member) {
            session()->flash('error', 'Member not found.');

            return;
        }

        try {
            $groups->removeMember(auth('portal')->user(), $this->group, $member);
            $this->group = $this->group->fresh(['owner', 'members.user']);
            session()->flash('status', 'Member removed from the group.');
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function shareToCommunity(PortalCommunityService $community): void
    {
        try {
            $community->shareGroupToCommunity(auth('portal')->user(), $this->group);
            session()->flash('status', 'Group shared to the community chat. Students can now join from there.');
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function copyShareLink(): void
    {
        $this->dispatch('copy-group-link', url: route('learn.study-groups.show', $this->group));
    }

    public function join(PortalStudyGroupService $groups): void
    {
        try {
            $groups->joinGroup(auth('portal')->user(), $this->group);
            $this->group = $this->group->fresh(['owner', 'members.user']);
            session()->flash('status', 'You joined the group!');
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function leave(PortalStudyGroupService $groups): void
    {
        try {
            $groups->leaveGroup(auth('portal')->user(), $this->group);
            session()->flash('status', 'You left the group.');
            $this->redirect(route('learn.study-groups'), navigate: true);
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function invite(PortalStudyGroupService $groups): void
    {
        $this->validate(['inviteEmail' => 'required|email']);

        try {
            $groups->inviteMember(auth('portal')->user(), $this->group, $this->inviteEmail);
            $this->inviteEmail = '';
            session()->flash('status', 'Invitation sent.');
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function saveNote(PortalStudyGroupService $groups): void
    {
        $this->validate([
            'noteTitle' => 'required|string|max:255',
            'noteBody' => 'required|string|max:50000',
        ]);

        try {
            $groups->saveNote(auth('portal')->user(), $this->group, [
                'title' => $this->noteTitle,
                'body' => $this->noteBody,
            ]);
            $this->reset(['noteTitle', 'noteBody']);
            $this->group = $this->group->fresh();
            session()->flash('status', 'Note shared.');
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function uploadResource(PortalStudyGroupService $groups): void
    {
        $maxKb = (int) config('cbt_portal.study_groups.max_file_size_kb', 20480);

        $this->validate([
            'uploadFile' => 'required|file|max:'.$maxKb,
            'fileTitle' => 'nullable|string|max:255',
            'fileDescription' => 'nullable|string|max:1000',
        ]);

        try {
            $groups->uploadFile(auth('portal')->user(), $this->group, $this->uploadFile, [
                'title' => $this->fileTitle,
                'description' => $this->fileDescription,
            ]);
            $this->reset(['uploadFile', 'fileTitle', 'fileDescription']);
            $this->group = $this->group->fresh();
            session()->flash('status', 'File uploaded.');
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function deleteResource(string $uuid, PortalStudyGroupService $groups): void
    {
        $resource = PortalStudyGroupResource::query()->where('uuid', $uuid)->firstOrFail();

        try {
            $groups->deleteResource(auth('portal')->user(), $resource);
            $this->group = $this->group->fresh();
            session()->flash('status', 'Resource deleted.');
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function viewNote(string $uuid): void
    {
        $this->viewNoteUuid = $uuid;
    }

    public function render(PortalStudyGroupService $groups): mixed
    {
        $user = auth('portal')->user();
        $membership = $groups->membership($user, $this->group);
        $resources = $groups->resources($this->group, $this->resourceFilter ?: null);
        $viewNote = $this->viewNoteUuid
            ? $resources->firstWhere('uuid', $this->viewNoteUuid)
            : null;

        return view('portal.livewire.study-group-show', [
            'membership' => $membership,
            'isMember' => $membership !== null,
            'canManage' => $membership?->role->canManage() ?? false,
            'resources' => $resources,
            'resourceTypes' => \App\Portal\Enums\PortalStudyGroupResourceType::cases(),
            'viewNote' => $viewNote,
            'maxFileKb' => (int) config('cbt_portal.study_groups.max_file_size_kb', 20480),
            'chatConfig' => $membership ? [
                'groupUuid' => $this->group->uuid,
                'userUuid' => $user->uuid,
                'userName' => $user->name,
                'userInitials' => $user->initials(),
                'relayUrl' => route('learn.study-groups.chat.relay', $this->group),
                'messagesUrl' => route('learn.study-groups.chat.messages', $this->group),
                'attachmentUploadUrl' => route('learn.study-groups.chat.attachment.store', $this->group),
                'acceptTypes' => '.pdf,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.webp,.mp4,.webm,.mov',
                'maxFileKb' => (int) config('cbt_portal.study_groups.max_file_size_kb', 20480),
                'maxMessages' => (int) config('cbt_portal.study_groups.chat_max_messages', 5000),
            ] : null,
        ]);
    }
}
