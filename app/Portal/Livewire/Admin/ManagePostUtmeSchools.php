<?php

namespace App\Portal\Livewire\Admin;

use App\Portal\Models\PortalUniversity;
use App\Portal\Services\PortalPostUtmeService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.portal')]
#[Title('Post-UTME Schools')]
class ManagePostUtmeSchools extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showForm = false;

    public ?string $editingUuid = null;

    public string $name = '';

    public string $code = '';

    public string $description = '';

    public bool $is_active = true;

    public int $sort_order = 0;

    public function mount(): void
    {
        abort_unless(auth('portal')->user()?->hasPortalPermission('past_questions.manage'), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(string $uuid): void
    {
        $school = PortalUniversity::query()->where('uuid', $uuid)->firstOrFail();
        $this->editingUuid = $school->uuid;
        $this->name = $school->name;
        $this->code = $school->code;
        $this->description = (string) $school->description;
        $this->is_active = $school->is_active;
        $this->sort_order = $school->sort_order;
        $this->showForm = true;
    }

    public function save(PortalPostUtmeService $postUtme): void
    {
        $existing = $this->editingUuid
            ? PortalUniversity::query()->where('uuid', $this->editingUuid)->first()
            : null;

        $this->validate([
            'name' => 'required|string|max:255',
            'code' => [
                'required',
                'string',
                'max:16',
                Rule::unique(PortalUniversity::class, 'code')->ignore($existing?->id),
            ],
            'description' => 'nullable|string|max:2000',
            'sort_order' => 'integer|min:0|max:9999',
        ]);

        $postUtme->saveUniversity([
            'name' => $this->name,
            'code' => strtoupper($this->code),
            'description' => $this->description,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
        ], $existing);

        $this->resetForm();
        session()->flash('status', 'School saved.');
    }

    public function delete(string $uuid): void
    {
        PortalUniversity::query()->where('uuid', $uuid)->firstOrFail()->delete();
        session()->flash('status', 'School deleted.');
    }

    protected function resetForm(): void
    {
        $this->showForm = false;
        $this->editingUuid = null;
        $this->reset(['name', 'code', 'description', 'is_active', 'sort_order']);
        $this->is_active = true;
        $this->sort_order = 0;
    }

    public function render(PortalPostUtmeService $postUtme): mixed
    {
        return view('portal.livewire.admin.post-utme-schools', [
            'schools' => $postUtme->paginateUniversities(['search' => $this->search]),
        ]);
    }
}
