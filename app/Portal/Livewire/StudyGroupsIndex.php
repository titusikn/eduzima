<?php

namespace App\Portal\Livewire;

use App\Portal\Enums\PortalStudyGroupVisibility;
use App\Portal\Services\PortalStudyGroupService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.portal')]
#[Title('Study Groups')]
class StudyGroupsIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public string $examFocus = '';

    public bool $showCreate = false;

    public string $name = '';

    public string $description = '';

    public string $exam_focus = 'JAMB';

    public string $visibility = 'public';

    public bool $unlimitedMembers = true;

    public ?int $max_members = null;

    public function mount(): void
    {
        abort_unless(auth('portal')->user()?->hasPortalPermission('study_groups.join'), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedExamFocus(): void
    {
        $this->resetPage();
    }

    public function createGroup(PortalStudyGroupService $groups): void
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'exam_focus' => 'nullable|string|max:64',
            'visibility' => 'required|in:public,private,invite_only',
            'max_members' => 'nullable|integer|min:2|max:5000',
        ]);

        try {
            $group = $groups->createGroup(auth('portal')->user(), [
                'name' => $this->name,
                'description' => $this->description,
                'exam_focus' => $this->exam_focus,
                'visibility' => $this->visibility,
                'max_members' => $this->unlimitedMembers ? null : $this->max_members,
            ]);

            $this->reset(['name', 'description', 'showCreate', 'max_members']);
            $this->unlimitedMembers = true;
            session()->flash('status', 'Study group created!');
            $this->redirect(route('learn.study-groups.show', $group), navigate: true);
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render(PortalStudyGroupService $groups): mixed
    {
        $user = auth('portal')->user();

        return view('portal.livewire.study-groups-index', [
            'groups' => $groups->browse($this->search ?: null, $this->examFocus ?: null),
            'myGroups' => $groups->groupsForUser($user),
            'examFocusOptions' => $groups->examFocusOptions(),
            'visibilities' => PortalStudyGroupVisibility::cases(),
        ]);
    }
}
