<?php

namespace App\Portal\Livewire\Admin;

use App\Portal\Models\PortalStudyGroup;
use App\Portal\Services\PortalStudyGroupService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.portal')]
#[Title('Manage Study Groups')]
class ManageStudyGroups extends Component
{
    use WithPagination;

    public function mount(): void
    {
        abort_unless(auth('portal')->user()?->hasPortalPermission('study_groups.manage'), 403);
    }

    public function toggleActive(string $uuid, PortalStudyGroupService $groups): void
    {
        $group = PortalStudyGroup::query()->where('uuid', $uuid)->firstOrFail();

        if ($group->is_active) {
            $groups->deactivateGroup($group);
            session()->flash('status', 'Group deactivated.');
        } else {
            $groups->activateGroup($group);
            session()->flash('status', 'Group activated.');
        }
    }

    public function deleteGroup(string $uuid, PortalStudyGroupService $groups): void
    {
        $group = PortalStudyGroup::query()->where('uuid', $uuid)->firstOrFail();
        $groups->deleteGroup($group);
        session()->flash('status', 'Group deleted.');
    }

    public function render(PortalStudyGroupService $groups): mixed
    {
        return view('portal.livewire.admin.manage-study-groups', [
            'groups' => $groups->adminGroups(),
        ]);
    }
}
