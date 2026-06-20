<?php

namespace App\Portal\Livewire\Admin;

use App\Portal\Models\PortalExamSubject;
use App\Portal\Services\PortalCbtExamService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.portal')]
#[Title('Subjects')]
class ManageExamSubjects extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showForm = false;

    public ?string $editingUuid = null;

    public string $name = '';

    public string $slug = '';

    public string $description = '';

    public bool $is_active = true;

    public int $sort_order = 0;

    public function mount(): void
    {
        abort_unless(auth('portal')->user()?->hasPortalPermission('subjects.manage'), 403);
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(string $uuid): void
    {
        $subject = PortalExamSubject::query()->where('uuid', $uuid)->firstOrFail();
        $this->editingUuid = $subject->uuid;
        $this->name = $subject->name;
        $this->slug = $subject->slug;
        $this->description = (string) $subject->description;
        $this->is_active = $subject->is_active;
        $this->sort_order = $subject->sort_order;
        $this->showForm = true;
    }

    public function save(PortalCbtExamService $service): void
    {
        $this->validate([
            'name' => 'required|string|max:120',
            'slug' => 'nullable|string|max:120',
            'description' => 'nullable|string|max:2000',
        ]);

        $existing = $this->editingUuid
            ? PortalExamSubject::query()->where('uuid', $this->editingUuid)->first()
            : null;

        $service->saveSubject([
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
        ], $existing);

        $this->resetForm();
        session()->flash('status', 'Subject saved.');
    }

    public function delete(string $uuid): void
    {
        PortalExamSubject::query()->where('uuid', $uuid)->firstOrFail()->delete();
        session()->flash('status', 'Subject deleted.');
    }

    protected function resetForm(): void
    {
        $this->showForm = false;
        $this->editingUuid = null;
        $this->reset(['name', 'slug', 'description', 'is_active', 'sort_order']);
        $this->is_active = true;
    }

    public function render(PortalCbtExamService $service): mixed
    {
        return view('portal.livewire.admin.exam-subjects', [
            'subjects' => $service->paginateSubjects(['search' => $this->search]),
        ]);
    }
}
