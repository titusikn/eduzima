<?php

namespace App\Livewire\Admin;

use App\Models\Teacher;
use App\Services\SchoolSettingsService;
use App\Services\TeacherService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Teachers')]
class TeachersIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Teacher::class);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function delete(string $uuid, TeacherService $service, SchoolSettingsService $settings): void
    {
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $teacher = $service->findByUuid($uuid, $school->id);
        abort_unless($teacher, 404);

        $this->authorize('delete', $teacher);

        $service->delete($teacher, auth()->user());
        $this->dispatch('toast', type: 'success', message: 'Teacher removed.');
    }

    public function render(TeacherService $service, SchoolSettingsService $settings): mixed
    {
        $school = $settings->currentSchool();

        return view('livewire.admin.teachers-index', [
            'teachers' => $school
                ? $service->paginate($school->id, ['search' => $this->search])
                : collect(),
        ]);
    }
}
