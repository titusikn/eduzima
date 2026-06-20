<?php

namespace App\Livewire\Parent;

use App\Livewire\Parent\Concerns\ManagesParentChild;
use App\Services\ParentPortalService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Homework & E-Learning')]
class ParentHomework extends Component
{
    use ManagesParentChild;

    public function mount(): void
    {
        abort_unless(auth()->user()?->parentProfile, 403);
    }

    public function render(ParentPortalService $portal): mixed
    {
        $assignments = $portal->homeworkForParent($this->parentProfile(), $this->scopedStudentIds());
        $learningAssignments = $portal->learningAssignmentsForParent($this->parentProfile(), $this->scopedStudentIds());

        return view('livewire.parent.parent-homework', [
            'assignments' => $assignments,
            'learningAssignments' => $learningAssignments,
            'children' => $this->children(),
            'scopedStudentIds' => $this->scopedStudentIds(),
        ]);
    }
}
