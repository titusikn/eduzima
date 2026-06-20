<?php

namespace App\Portal\Livewire\Admin;

use App\Portal\Enums\PortalCommunityReportStatus;
use App\Portal\Enums\PortalUserStatus;
use App\Portal\Models\PortalCommunityPost;
use App\Portal\Models\PortalCommunityReport;
use App\Portal\Models\PortalUser;
use App\Portal\Services\PortalCommunityService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.portal')]
#[Title('Community Moderation')]
class ModerateCommunity extends Component
{
    use WithPagination;

    public string $tab = 'reports';

    public string $suspendReason = '';

    public ?string $suspendUserUuid = null;

    public function mount(): void
    {
        abort_unless(auth('portal')->user()?->hasPortalPermission('community.moderate'), 403);
    }

    public function reviewReport(string $uuid, string $action, PortalCommunityService $community): void
    {
        $report = PortalCommunityReport::query()->where('uuid', $uuid)->firstOrFail();
        $status = match ($action) {
            'dismiss' => PortalCommunityReportStatus::Dismissed,
            default => PortalCommunityReportStatus::Reviewed,
        };

        $community->reviewReport($report, auth('portal')->user(), $status);
        session()->flash('status', 'Report updated.');
    }

    public function deletePost(string $uuid, PortalCommunityService $community): void
    {
        $post = PortalCommunityPost::query()->where('uuid', $uuid)->firstOrFail();
        $community->deletePost($post, auth('portal')->user());
        session()->flash('status', 'Post deleted.');
    }

    public function openSuspend(string $userUuid): void
    {
        $this->suspendUserUuid = $userUuid;
        $this->suspendReason = '';
    }

    public function suspendUser(PortalCommunityService $community): void
    {
        $this->validate([
            'suspendUserUuid' => 'required',
            'suspendReason' => 'required|string|max:500',
        ]);

        $target = PortalUser::query()->where('uuid', $this->suspendUserUuid)->firstOrFail();
        $community->suspendUser($target, auth('portal')->user(), $this->suspendReason);
        $this->suspendUserUuid = null;
        session()->flash('status', "{$target->name} suspended.");
    }

    public function reinstateUser(string $uuid, PortalCommunityService $community): void
    {
        $target = PortalUser::query()->where('uuid', $uuid)->firstOrFail();
        $community->reinstateUser($target);
        session()->flash('status', "{$target->name} reinstated.");
    }

    public function render(PortalCommunityService $community): mixed
    {
        return view('portal.livewire.admin.moderate-community', [
            'reports' => $community->pendingReports(),
            'recentPosts' => $community->recentPosts(),
            'suspendedUsers' => PortalUser::query()
                ->where('status', PortalUserStatus::Suspended)
                ->latest('suspended_at')
                ->limit(20)
                ->get(),
        ]);
    }
}
