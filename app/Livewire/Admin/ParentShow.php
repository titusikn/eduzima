<?php

namespace App\Livewire\Admin;

use App\Models\ParentModel;
use App\Models\School;
use App\Services\ParentManagementService;
use App\Services\SchoolSettingsService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Parent Profile')]
class ParentShow extends Component
{
    public ParentModel $parent;

    public function mount(ParentModel $parent, SchoolSettingsService $settings): void
    {
        $school = $settings->currentSchool()
            ?? (auth()->user()?->school_id
                ? School::query()->find(auth()->user()->school_id)
                : null);

        if ($school) {
            app()->instance('currentSchool', $school);
        } elseif (auth()->user()?->isSuperAdmin()) {
            session()->flash('status', 'Select a school in School Settings before managing parents.');
            $this->redirect(route('admin.school-settings'), navigate: false);

            return;
        } else {
            abort(403, 'Your account is not linked to a school.');
        }

        abort_unless($parent->school_id === $school->id, 404);
        $this->authorize('view', $parent);

        $this->parent = $parent->load(['user', 'students.section.schoolClass']);
    }

    public function delete(ParentManagementService $service): void
    {
        $this->authorize('delete', $this->parent);
        $service->delete($this->parent, auth()->user());
        $this->dispatch('toast', type: 'success', message: 'Parent account removed.');
        $this->redirect(route('admin.parents.index'), navigate: true);
    }

    public function render(): mixed
    {
        return view('livewire.admin.parent-show', [
            'parent' => $this->parent,
            'user' => $this->parent->user,
            'children' => $this->parent->students,
        ]);
    }
}
