<?php

namespace App\Livewire\Admin;

use App\Enums\AdmissionStatus;
use App\Models\Admission;
use App\Repositories\Contracts\AdmissionRepositoryInterface;
use App\Services\AdmissionService;
use App\Services\SchoolSettingsService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Admissions')]
class AdmissionsIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    /** @var list<string> */
    public array $selected = [];

    public bool $selectPage = false;

    public string $bulkRejectionReason = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('admissions.view'), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetSelection();
        $this->resetPage();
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

        return app(AdmissionRepositoryInterface::class)
            ->paginateForSchool($school->id, $this->listFilters(), 15)
            ->getCollection()
            ->pluck('uuid')
            ->all();
    }

    /** @return array<string, mixed> */
    protected function listFilters(): array
    {
        return [
            'search' => $this->search,
            'status' => $this->statusFilter,
        ];
    }

    public function bulkApprove(AdmissionService $service, SchoolSettingsService $settings): void
    {
        $this->runBulk('approve', $service, $settings);
    }

    public function bulkReject(AdmissionService $service, SchoolSettingsService $settings): void
    {
        $this->validate([
            'bulkRejectionReason' => 'required|string|max:1000',
        ]);
        $this->runBulk('reject', $service, $settings);
    }

    public function bulkMarkUnderReview(AdmissionService $service, SchoolSettingsService $settings): void
    {
        $this->runBulk('under_review', $service, $settings);
    }

    protected function runBulk(string $action, AdmissionService $service, SchoolSettingsService $settings): void
    {
        abort_unless(auth()->user()?->can('admissions.manage'), 403);

        $school = $settings->currentSchool();
        abort_unless($school, 404);

        if (empty($this->selected)) {
            $this->dispatch('toast', type: 'error', message: 'Select at least one application.');

            return;
        }

        $repo = app(AdmissionRepositoryInterface::class);
        $processed = 0;
        $skipped = 0;
        $reviewerId = auth()->id();

        foreach ($this->selected as $uuid) {
            $admission = $repo->findByUuid($uuid);
            if (! $admission || $admission->school_id !== $school->id) {
                $skipped++;

                continue;
            }

            $ok = match ($action) {
                'approve' => $this->applyBulkApprove($admission, $service, $reviewerId),
                'reject' => $this->applyBulkReject($admission, $service, $reviewerId),
                'under_review' => $this->applyBulkUnderReview($admission, $service, $reviewerId),
                default => false,
            };

            if ($ok) {
                $processed++;
            } else {
                $skipped++;
            }
        }

        $this->resetSelection();

        $label = match ($action) {
            'approve' => 'approved',
            'reject' => 'rejected',
            'under_review' => 'marked under review',
            default => 'updated',
        };

        $message = "{$processed} application(s) {$label}";
        if ($skipped > 0) {
            $message .= ", {$skipped} skipped";
        }

        $this->dispatch('toast', type: $processed > 0 ? 'success' : 'error', message: $message.'.');
    }

    protected function applyBulkApprove(Admission $admission, AdmissionService $service, int $reviewerId): bool
    {
        if ($admission->status === AdmissionStatus::Approved && $admission->student_id) {
            return false;
        }

        if ($admission->status === AdmissionStatus::Rejected) {
            return false;
        }

        $service->updateStatus($admission, AdmissionStatus::Approved, $reviewerId, notifyApplicant: true);

        return true;
    }

    protected function applyBulkReject(Admission $admission, AdmissionService $service, int $reviewerId): bool
    {
        if (in_array($admission->status, [AdmissionStatus::Approved, AdmissionStatus::Rejected], true)) {
            return false;
        }

        $service->updateStatus(
            $admission,
            AdmissionStatus::Rejected,
            $reviewerId,
            rejectionReason: $this->bulkRejectionReason,
            notifyApplicant: true,
        );

        return true;
    }

    protected function applyBulkUnderReview(Admission $admission, AdmissionService $service, int $reviewerId): bool
    {
        if (in_array($admission->status, [AdmissionStatus::Approved, AdmissionStatus::Rejected], true)) {
            return false;
        }

        if ($admission->status === AdmissionStatus::UnderReview) {
            return false;
        }

        $service->updateStatus($admission, AdmissionStatus::UnderReview, $reviewerId, notifyApplicant: false);

        return true;
    }

    public function render(AdmissionRepositoryInterface $repo, SchoolSettingsService $settings)
    {
        $school = $settings->currentSchool();
        $canManage = auth()->user()?->can('admissions.manage') ?? false;

        return view('livewire.admin.admissions-index', [
            'admissions' => $school
                ? $repo->paginateForSchool($school->id, $this->listFilters())
                : \App\Models\Admission::withoutGlobalScopes()->whereRaw('0 = 1')->paginate(15),
            'canManage' => $canManage,
        ]);
    }
}
