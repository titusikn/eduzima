<?php

namespace App\Livewire\Admin;

use App\Enums\ResultBatchStatus;
use App\Models\AcademicTerm;
use App\Models\ResultBatch;
use App\Models\Section;
use App\Support\ResultRoutes;
use App\Services\ResultService;
use App\Services\SchoolSettingsService;
use App\Services\TeacherAssignmentService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Results')]
class ResultsIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public bool $showCreate = false;

    public bool $showEdit = false;

    public ?string $editingUuid = null;

    public string $title = '';

    public ?int $section_id = null;

    public ?int $academic_term_id = null;

    public int $ca_max = 40;

    public int $exam_max = 60;

    /** @var list<string> */
    public array $selected = [];

    public bool $selectPage = false;

    public function mount(): void
    {
        $this->authorize('viewAny', ResultBatch::class);
    }

    public function createBatch(ResultService $service, SchoolSettingsService $settings): void
    {
        $this->authorize('viewAny', ResultBatch::class);
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $this->validate([
            'title' => 'required|string|max:150',
            'section_id' => 'required|exists:sections,id',
            'academic_term_id' => 'required|exists:academic_terms,id',
            'ca_max' => 'required|integer|min:1|max:100',
            'exam_max' => 'required|integer|min:1|max:100',
        ]);

        abort_unless(
            app(TeacherAssignmentService::class)->canAccessSection(auth()->user(), (int) $this->section_id),
            403,
            'You are not assigned to this class arm.',
        );

        $batch = $service->createBatch($school, $this->only(['title', 'section_id', 'academic_term_id', 'ca_max', 'exam_max']));
        $this->reset(['showCreate', 'title', 'section_id', 'academic_term_id']);
        $this->dispatch('toast', type: 'success', message: 'Result sheet created.');
        $this->redirect(ResultRoutes::scores($batch), navigate: true);
    }

    public function openCreate(): void
    {
        $this->reset(['showEdit', 'editingUuid', 'title', 'section_id', 'academic_term_id', 'ca_max', 'exam_max']);
        $this->ca_max = 40;
        $this->exam_max = 60;
        $this->showCreate = true;
    }

    public function openEdit(string $uuid, SchoolSettingsService $settings): void
    {
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $batch = ResultBatch::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('uuid', $uuid)
            ->firstOrFail();

        $this->authorize('update', $batch);

        $this->showCreate = false;
        $this->showEdit = true;
        $this->editingUuid = $uuid;
        $this->title = $batch->title;
        $this->section_id = $batch->section_id;
        $this->academic_term_id = $batch->academic_term_id;
        $this->ca_max = $batch->ca_max;
        $this->exam_max = $batch->exam_max;
    }

    public function updateBatch(ResultService $service, SchoolSettingsService $settings): void
    {
        $school = $settings->currentSchool();
        abort_unless($school && $this->editingUuid, 404);

        $batch = ResultBatch::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('uuid', $this->editingUuid)
            ->firstOrFail();

        $this->authorize('update', $batch);

        $this->validate([
            'title' => 'required|string|max:150',
            'section_id' => 'required|exists:sections,id',
            'academic_term_id' => 'required|exists:academic_terms,id',
            'ca_max' => 'required|integer|min:1|max:100',
            'exam_max' => 'required|integer|min:1|max:100',
        ]);

        $service->updateBatch($batch, $this->only(['title', 'section_id', 'academic_term_id', 'ca_max', 'exam_max']));
        $this->reset(['showEdit', 'editingUuid', 'title', 'section_id', 'academic_term_id']);
        $this->dispatch('toast', type: 'success', message: 'Result sheet updated.');
    }

    public function cancelForm(): void
    {
        $this->reset(['showCreate', 'showEdit', 'editingUuid', 'title', 'section_id', 'academic_term_id']);
        $this->ca_max = 40;
        $this->exam_max = 60;
    }

    public function updatingSearch(): void
    {
        $this->resetSelection();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetSelection();
    }

    protected function resetSelection(): void
    {
        $this->selected = [];
        $this->selectPage = false;
    }

    public function updatedSelectPage(bool $value): void
    {
        if (! $value) {
            $this->selected = [];

            return;
        }

        $this->selected = $this->currentPageUuids();
    }

    public function updatedSelected(): void
    {
        $pageUuids = $this->currentPageUuids();
        $this->selectPage = ! empty($pageUuids)
            && count(array_intersect($pageUuids, $this->selected)) === count($pageUuids);
    }

    /** @return list<string> */
    protected function currentPageUuids(): array
    {
        $school = app(SchoolSettingsService::class)->currentSchool();
        if (! $school) {
            return [];
        }

        $filters = $this->listFilters();
        if (isset($filters['teacher_section_ids']) && $filters['teacher_section_ids'] === null) {
            unset($filters['teacher_section_ids']);
        }

        return app(ResultService::class)
            ->paginateBatches($school->id, $filters)
            ->getCollection()
            ->pluck('uuid')
            ->all();
    }

    public function bulkPublish(ResultService $service, SchoolSettingsService $settings): void
    {
        $this->runBulk($service, $settings, 'publish');
    }

    public function bulkLock(ResultService $service, SchoolSettingsService $settings): void
    {
        $this->runBulk($service, $settings, 'lock');
    }

    public function bulkUnlock(ResultService $service, SchoolSettingsService $settings): void
    {
        $this->runBulk($service, $settings, 'unlock');
    }

    public function bulkApprove(ResultService $service, SchoolSettingsService $settings): void
    {
        $this->runBulk($service, $settings, 'approve');
    }

    public function bulkReturnToDraft(ResultService $service, SchoolSettingsService $settings): void
    {
        $this->runBulk($service, $settings, 'draft');
    }

    public function publish(string $uuid, ResultService $service, SchoolSettingsService $settings): void
    {
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $batch = ResultBatch::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('uuid', $uuid)
            ->firstOrFail();

        $this->authorize('manage', $batch);

        if (! $batch->canPublishFromIndex()) {
            $this->dispatch('toast', type: 'error', message: 'Only draft or submitted results can be published from this list.');

            return;
        }

        $service->updateWorkflow($batch, ResultBatchStatus::Published, auth()->id(), 'Published for parents and students.');
        $this->dispatch('toast', type: 'success', message: 'Published.');
    }

    public function returnToDraft(string $uuid, ResultService $service, SchoolSettingsService $settings): void
    {
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $batch = ResultBatch::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('uuid', $uuid)
            ->firstOrFail();

        abort_unless(
            auth()->user()?->can('manage', $batch) || auth()->user()?->can('approve', $batch),
            403,
        );

        if ($batch->status === ResultBatchStatus::Draft) {
            $this->dispatch('toast', type: 'error', message: 'This result is already in draft.');

            return;
        }

        $service->updateWorkflow($batch, ResultBatchStatus::Draft, auth()->id(), 'Returned to draft for corrections.');
        $this->dispatch('toast', type: 'success', message: 'Returned to draft.');
    }

    /** @return array{allPublishable: bool, allReturnToDraftEligible: bool, mixed: bool} */
    protected function selectedStatusSummary(): array
    {
        if (empty($this->selected)) {
            return ['allPublishable' => false, 'allReturnToDraftEligible' => false, 'mixed' => false];
        }

        $school = app(SchoolSettingsService::class)->currentSchool();
        if (! $school) {
            return ['allPublishable' => false, 'allReturnToDraftEligible' => false, 'mixed' => false];
        }

        $statuses = ResultBatch::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->whereIn('uuid', $this->selected)
            ->pluck('status');

        if ($statuses->isEmpty()) {
            return ['allPublishable' => false, 'allReturnToDraftEligible' => false, 'mixed' => false];
        }

        $publishable = [ResultBatchStatus::Draft, ResultBatchStatus::Submitted];
        $allPublishable = $statuses->every(fn ($status) => in_array($status, $publishable, true));
        $allReturnToDraftEligible = $statuses->every(
            fn ($status) => ! in_array($status, $publishable, true)
        );

        return [
            'allPublishable' => $allPublishable,
            'allReturnToDraftEligible' => $allReturnToDraftEligible,
            'mixed' => ! $allPublishable && ! $allReturnToDraftEligible,
        ];
    }

    protected function runBulk(ResultService $service, SchoolSettingsService $settings, string $action): void
    {
        $this->authorize('viewAny', ResultBatch::class);
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        if (empty($this->selected)) {
            $this->dispatch('toast', type: 'error', message: 'Select at least one result sheet.');

            return;
        }

        $userId = auth()->id();
        $result = match ($action) {
            'publish' => $service->bulkPublish($school->id, $this->selected, $userId),
            'lock' => $service->bulkLock($school->id, $this->selected, $userId, true),
            'unlock' => $service->bulkLock($school->id, $this->selected, $userId, false),
            'approve' => $service->bulkApprove($school->id, $this->selected, $userId, true),
            'draft' => $service->bulkReturnToDraft($school->id, $this->selected, $userId),
            default => ['processed' => 0, 'skipped' => 0],
        };

        $this->selected = [];
        $this->selectPage = false;

        $message = match ($action) {
            'publish' => "{$result['processed']} published",
            'lock' => "{$result['processed']} locked",
            'unlock' => "{$result['processed']} unlocked",
            'approve' => "{$result['processed']} approved",
            'draft' => "{$result['processed']} returned to draft",
            default => "{$result['processed']} updated",
        };

        if ($result['skipped'] > 0) {
            $message .= ", {$result['skipped']} skipped";
        }

        $this->dispatch('toast', type: $result['processed'] > 0 ? 'success' : 'error', message: $message.'.');
    }

    /** @return array<string, mixed> */
    protected function listFilters(): array
    {
        $teacherSectionIds = app(TeacherAssignmentService::class)->sectionIdsForUser(auth()->user());

        return [
            'search' => $this->search,
            'status' => $this->statusFilter,
            'teacher_section_ids' => $teacherSectionIds === [] ? [-1] : $teacherSectionIds,
        ];
    }

    public function render(ResultService $service, SchoolSettingsService $settings)
    {
        $school = $settings->currentSchool();
        $filters = $school ? $this->listFilters() : [];
        if (isset($filters['teacher_section_ids']) && $filters['teacher_section_ids'] === null) {
            unset($filters['teacher_section_ids']);
        }

        return view('livewire.admin.results-index', [
            'selectionSummary' => $this->selectedStatusSummary(),
            'batches' => $school
                ? $service->paginateBatches($school->id, $filters)
                : collect(),
            'sections' => $school
                ? app(TeacherAssignmentService::class)->sectionsForUser($school->id, auth()->user())
                : collect(),
            'terms' => $school
                ? AcademicTerm::withoutGlobalScopes()->where('school_id', $school->id)->with('academicYear')->orderByDesc('start_date')->get()
                : collect(),
            'canManage' => auth()->user()?->can('results.manage'),
            'canEnter' => auth()->user()?->can('results.enter'),
            'canEditSheet' => auth()->user()?->can('results.enter') || auth()->user()?->can('results.manage'),
            'canApprove' => auth()->user()?->can('results.approve') || auth()->user()?->can('results.manage'),
        ]);
    }
}
