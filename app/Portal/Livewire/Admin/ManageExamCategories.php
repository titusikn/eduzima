<?php

namespace App\Portal\Livewire\Admin;

use App\Portal\Models\PortalExamCategory;
use App\Portal\Services\PortalCbtExamService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.portal')]
#[Title('Exam Categories')]
class ManageExamCategories extends Component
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

    public string $access_fee = '0';

    public string $plan_attempt_limit = '5';

    public function mount(): void
    {
        abort_unless(auth('portal')->user()?->hasPortalPermission('exams.manage'), 403);
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(string $uuid): void
    {
        $category = PortalExamCategory::query()->with('product.plans')->where('uuid', $uuid)->firstOrFail();
        $this->editingUuid = $category->uuid;
        $this->name = $category->name;
        $this->slug = $category->slug;
        $this->description = (string) $category->description;
        $this->is_active = $category->is_active;
        $this->sort_order = $category->sort_order;
        $this->access_fee = (string) $category->access_fee;
        $plan = $category->product?->plans->first();
        $this->plan_attempt_limit = (string) ($plan?->attempt_limit ?? config('cbt_portal.default_plan_attempts', 5));
        $this->showForm = true;
    }

    public function save(PortalCbtExamService $service): void
    {
        $this->validate([
            'name' => 'required|string|max:120',
            'slug' => 'nullable|string|max:120',
            'description' => 'nullable|string|max:2000',
            'sort_order' => 'integer|min:0|max:9999',
            'access_fee' => 'required|numeric|min:0|max:9999999',
            'plan_attempt_limit' => 'required|integer|min:1|max:999',
        ]);

        $existing = $this->editingUuid
            ? PortalExamCategory::query()->where('uuid', $this->editingUuid)->first()
            : null;

        $service->saveCategory([
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
            'access_fee' => $this->access_fee,
            'plan_attempt_limit' => $this->plan_attempt_limit,
        ], $existing);

        $this->resetForm();
        session()->flash('status', 'Category saved.');
    }

    public function delete(string $uuid): void
    {
        PortalExamCategory::query()->where('uuid', $uuid)->firstOrFail()->delete();
        session()->flash('status', 'Category deleted.');
    }

    protected function resetForm(): void
    {
        $this->showForm = false;
        $this->editingUuid = null;
        $this->reset(['name', 'slug', 'description', 'is_active', 'sort_order', 'access_fee', 'plan_attempt_limit']);
        $this->is_active = true;
        $this->access_fee = '0';
        $this->plan_attempt_limit = (string) config('cbt_portal.default_plan_attempts', 5);
    }

    public function render(PortalCbtExamService $service): mixed
    {
        return view('portal.livewire.admin.exam-categories', [
            'categories' => $service->paginateCategories(['search' => $this->search]),
        ]);
    }
}
