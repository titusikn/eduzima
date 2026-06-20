<?php

namespace App\Livewire\Admin;

use App\Models\ParentModel;
use App\Services\ParentManagementService;
use App\Services\SchoolSettingsService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Parents')]
class ParentsIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public function mount(): void
    {
        $this->authorize('viewAny', ParentModel::class);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function delete(string $uuid, ParentManagementService $service, SchoolSettingsService $settings): void
    {
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $parent = $service->findByUuid($uuid, $school->id);
        abort_unless($parent, 404);

        $this->authorize('delete', $parent);

        $service->delete($parent, auth()->user());
        $this->dispatch('toast', type: 'success', message: 'Parent account removed.');
    }

    public function render(ParentManagementService $service, SchoolSettingsService $settings): mixed
    {
        $school = $settings->currentSchool();

        return view('livewire.admin.parents-index', [
            'parents' => $school
                ? $service->paginate($school->id, ['search' => $this->search])
                : collect(),
        ]);
    }
}
