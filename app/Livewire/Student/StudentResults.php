<?php

namespace App\Livewire\Student;

use App\Models\ResultBatch;
use App\Models\Student;
use App\Services\ResultService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('My Results')]
class StudentResults extends Component
{
    public ?int $selectedSectionId = null;

    public ?string $selectedBatchUuid = null;

    public function mount(): void
    {
        abort_unless(
            Student::withoutGlobalScopes()->where('user_id', auth()->id())->exists(),
            403
        );
    }

    public function updatedSelectedSectionId(): void
    {
        $this->selectedBatchUuid = null;
    }

    public function render(ResultService $service): mixed
    {
        $student = Student::withoutGlobalScopes()->where('user_id', auth()->id())->firstOrFail();
        $sections = $service->classSectionOptionsForStudent($student);
        $batches = $this->selectedSectionId
            ? $service->publishedForStudent($student, $this->selectedSectionId)
            : collect();
        $report = null;

        if ($this->selectedBatchUuid) {
            $batch = ResultBatch::withoutGlobalScopes()
                ->where('uuid', $this->selectedBatchUuid)
                ->where('is_published', true)
                ->first();

            if ($batch && auth()->user()->can('viewPublished', $batch)) {
                $report = $service->studentReportData($batch, $student);
            }
        }

        return view('livewire.student.student-results', compact('batches', 'report', 'student', 'sections'));
    }
}
