<?php

namespace App\Livewire\Parent;

use App\Livewire\Parent\Concerns\ManagesParentChild;
use App\Services\ParentPortalService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Parent Dashboard')]
class ParentDashboard extends Component
{
    use ManagesParentChild;

    public function mount(): void
    {
        abort_unless(auth()->user()?->parentProfile, 403);
    }

    public function render(ParentPortalService $portal): mixed
    {
        $parent = $this->parentProfile();
        $children = $this->children();
        $selectedChild = $this->selectedChild();

        if ($selectedChild) {
            $snapshot = $portal->childAcademicSnapshot($selectedChild, $parent);
            $overview = $portal->dashboardOverview($parent, [$selectedChild->id]);
            $allSnapshots = null;
        } else {
            $snapshot = null;
            $overview = $portal->dashboardOverview($parent, $children->pluck('id')->all());
            $allSnapshots = $portal->childrenAcademicSnapshots($children, $parent);
        }

        return view('livewire.parent.parent-dashboard', [
            'overview' => $overview,
            'children' => $children,
            'selectedChild' => $selectedChild,
            'snapshot' => $snapshot,
            'allSnapshots' => $allSnapshots,
        ]);
    }
}
