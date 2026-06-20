<?php

namespace App\Livewire\Parent;

use App\Livewire\Parent\Concerns\ManagesParentChild;
use App\Models\ResultBatch;
use App\Services\ParentPortalService;
use App\Services\ResultService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Results')]
class ParentResults extends Component
{
    use ManagesParentChild;

    public ?int $selectedSectionId = null;

    public ?string $selectedBatchUuid = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->parentProfile, 403);
    }

    public function updatedSelectedStudentUuid(?string $value): void
    {
        session(['parent.selected_student_uuid' => $value ?: null]);
        $this->selectedSectionId = null;
        $this->selectedBatchUuid = null;
    }

    public function updatedSelectedSectionId(): void
    {
        $this->selectedBatchUuid = null;
    }

    public function render(ResultService $service, ParentPortalService $portal): mixed
    {
        $child = $this->selectedChild();
        $sections = $child ? $service->classSectionOptionsForStudent($child) : collect();
        $batches = ($child && $this->selectedSectionId)
            ? $service->publishedForStudent($child, $this->selectedSectionId)
            : collect();
        $report = null;

        if ($child && $this->selectedBatchUuid) {
            $batch = ResultBatch::withoutGlobalScopes()
                ->where('uuid', $this->selectedBatchUuid)
                ->where('is_published', true)
                ->first();

            if ($batch && auth()->user()->can('viewPublished', $batch)) {
                $report = $service->studentReportData($batch, $child);
            }
        }

        $performance = $portal->performanceForStudents($this->scopedStudentIds());

        return view('livewire.parent.parent-results', [
            'batches' => $batches,
            'report' => $report,
            'sections' => $sections,
            'selectedChild' => $child,
            'performance' => $performance,
            'children' => $this->children(),
        ]);
    }
}
