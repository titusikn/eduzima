<?php

namespace App\Livewire\Parent\Concerns;

use App\Models\ParentModel;
use App\Models\Student;
use Illuminate\Support\Collection;

trait ManagesParentChild
{
    public ?string $selectedStudentUuid = null;

    public function bootManagesParentChild(): void
    {
        $this->initializeParentChildSelection();
    }

    protected function initializeParentChildSelection(): void
    {
        if ($this->selectedStudentUuid === null) {
            $this->selectedStudentUuid = session('parent.selected_student_uuid');
        }

        if (! $this->selectedStudentUuid && $this->children()->count() === 1) {
            $this->selectedStudentUuid = $this->children()->first()->uuid;
            session(['parent.selected_student_uuid' => $this->selectedStudentUuid]);
        }
    }

    public function updatedSelectedStudentUuid(?string $value): void
    {
        session(['parent.selected_student_uuid' => $value ?: null]);
    }

    protected function parentProfile(): ParentModel
    {
        $parent = auth()->user()?->parentProfile;
        abort_unless($parent, 403);

        return $parent;
    }

    /** @return Collection<int, Student> */
    protected function children(): Collection
    {
        return Student::withoutGlobalScopes()
            ->where('parent_id', $this->parentProfile()->id)
            ->with(['section.schoolClass'])
            ->orderBy('first_name')
            ->get();
    }

    protected function selectedChild(): ?Student
    {
        if (! $this->selectedStudentUuid) {
            return null;
        }

        return $this->children()->firstWhere('uuid', $this->selectedStudentUuid);
    }

    /** @return list<int> */
    protected function scopedStudentIds(): array
    {
        $child = $this->selectedChild();
        if ($child) {
            return [$child->id];
        }

        return $this->children()->pluck('id')->all();
    }
}
