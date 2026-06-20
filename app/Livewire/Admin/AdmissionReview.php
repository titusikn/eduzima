<?php

namespace App\Livewire\Admin;

use App\Enums\AdmissionStatus;
use App\Models\Admission;
use App\Models\Section;
use App\Services\AdmissionService;
use App\Services\SchoolSettingsService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Review Application')]
class AdmissionReview extends Component
{
    public Admission $admission;

    public string $newStatus = '';

    public ?int $section_id = null;

    public string $comment = '';

    public string $rejection_reason = '';

    public ?string $exam_score = null;

    public ?string $exam_scheduled_at = null;

    public bool $notify_applicant = true;

    public function mount(Admission $admission, SchoolSettingsService $settings): void
    {
        abort_unless($admission->school_id === $settings->currentSchool()?->id, 404);

        $this->admission = $admission->load(['schoolClass', 'student', 'documents', 'comments.author', 'reviewer']);
        $this->newStatus = $admission->status->value;
        $this->exam_score = $admission->entrance_exam_score !== null ? (string) $admission->entrance_exam_score : null;
        $this->exam_scheduled_at = $admission->entrance_exam_scheduled_at?->format('Y-m-d\TH:i');
    }

    public function updateStatus(AdmissionService $service): void
    {
        $this->validate([
            'newStatus' => 'required|in:'.implode(',', array_column(AdmissionStatus::cases(), 'value')),
            'section_id' => 'nullable|exists:sections,id',
            'rejection_reason' => 'required_if:newStatus,rejected|nullable|string|max:1000',
        ]);

        $status = AdmissionStatus::from($this->newStatus);

        $this->admission = $service->updateStatus(
            $this->admission,
            $status,
            auth()->id(),
            $this->section_id,
            $this->comment ?: null,
            $this->rejection_reason ?: null,
            $this->notify_applicant,
        )->load(['schoolClass', 'student', 'documents', 'comments.author', 'reviewer']);

        $this->comment = '';
        $this->rejection_reason = '';
        $this->dispatch('toast', type: 'success', message: 'Application updated.');
    }

    public function saveExam(AdmissionService $service): void
    {
        $this->validate([
            'exam_score' => 'nullable|numeric|min:0|max:100',
            'exam_scheduled_at' => 'nullable|date',
        ]);

        if ($this->exam_score !== null && $this->exam_score !== '') {
            $service->recordExamScore($this->admission, (float) $this->exam_score, auth()->id());
        }

        if ($this->exam_scheduled_at) {
            $this->admission->update(['entrance_exam_scheduled_at' => $this->exam_scheduled_at]);
            if ($this->admission->status === AdmissionStatus::Submitted) {
                $service->updateStatus($this->admission->fresh(), AdmissionStatus::ExamScheduled, auth()->id(), notifyApplicant: $this->notify_applicant);
            }
        }

        $this->admission = $this->admission->fresh(['schoolClass', 'student', 'documents', 'comments.author', 'reviewer']);
        $this->dispatch('toast', type: 'success', message: 'Exam details saved.');
    }

    public function addComment(AdmissionService $service): void
    {
        $this->validate(['comment' => 'required|string|max:2000']);

        $service->addComment($this->admission, auth()->id(), $this->comment, true);
        $this->comment = '';
        $this->admission = $this->admission->fresh(['comments.author']);
        $this->dispatch('toast', type: 'success', message: 'Comment added.');
    }

    public function render(SchoolSettingsService $settings)
    {
        $sections = Section::withoutGlobalScopes()
            ->where('school_id', $this->admission->school_id)
            ->when($this->admission->class_id, fn ($q) => $q->where('class_id', $this->admission->class_id))
            ->with('schoolClass')
            ->orderBy('name')
            ->get();

        return view('livewire.admin.admission-review', [
            'sections' => $sections,
            'statuses' => AdmissionStatus::workflowOptions(),
        ]);
    }
}
