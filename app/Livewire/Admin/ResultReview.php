<?php

namespace App\Livewire\Admin;

use App\Enums\ResultBatchStatus;
use App\Models\ResultBatch;
use App\Models\ResultSummary;
use App\Services\ResultService;
use App\Services\SchoolSettingsService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Review Results')]
class ResultReview extends Component
{
    public ResultBatch $batch;

    public string $workflow_comment = '';

    public bool $lock_on_approve = true;

    /** @var array<int, array{teacher: string, principal: string}> */
    public array $studentComments = [];

    public function mount(ResultBatch $batch, SchoolSettingsService $settings): void
    {
        abort_unless($batch->school_id === $settings->currentSchool()?->id, 404);
        $this->authorize('view', $batch);
        $this->batch = $batch->load(['section.schoolClass', 'academicTerm.academicYear', 'comments.author', 'submitter', 'approver']);
        $this->loadStudentComments();
    }

    protected function loadStudentComments(): void
    {
        $this->studentComments = ResultSummary::withoutGlobalScopes()
            ->where('result_batch_id', $this->batch->id)
            ->with('student')
            ->get()
            ->mapWithKeys(fn (ResultSummary $s) => [
                $s->student_id => [
                    'teacher' => $s->teacher_comment ?? '',
                    'principal' => $s->principal_comment ?? '',
                ],
            ])
            ->all();
    }

    public function toggleApproval(ResultService $service): void
    {
        $this->authorize('approve', $this->batch);

        if ($this->batch->isInternallyApproved()) {
            $service->revokeApproval(
                $this->batch,
                auth()->id(),
                $this->workflow_comment ?: 'Principal approval revoked.',
            );
            $this->refreshBatch();
            $this->dispatch('toast', type: 'success', message: 'Approval revoked. Result is awaiting approval again.');

            return;
        }

        abort_unless($this->batch->canPrincipalApprove(), 422, 'Only submitted results can be approved.');

        $service->updateWorkflow(
            $this->batch,
            ResultBatchStatus::Approved,
            auth()->id(),
            $this->workflow_comment ?: 'Approved by principal.',
            $this->lock_on_approve,
        );
        $this->refreshBatch();
        $this->dispatch('toast', type: 'success', message: 'Results approved internally.');
    }

    public function publish(ResultService $service): void
    {
        $this->authorize('manage', $this->batch);
        abort_unless($this->batch->canPublish(), 422, 'This result is already published.');
        $service->updateWorkflow($this->batch, ResultBatchStatus::Published, auth()->id(), $this->workflow_comment ?: 'Published for parents and students.');
        $this->refreshBatch();
        $this->dispatch('toast', type: 'success', message: 'Results published.');
    }

    public function revokePublish(ResultService $service): void
    {
        $this->authorize('manage', $this->batch);
        abort_unless($this->batch->canRevokePublish(), 422, 'This result is not published.');
        $service->revokePublish($this->batch, auth()->id(), $this->workflow_comment ?: 'Publication revoked — hidden from parents and students.');
        $this->refreshBatch();
        $this->dispatch('toast', type: 'success', message: 'Publication revoked.');
    }

    protected function refreshBatch(): void
    {
        $this->batch = $this->batch->fresh(['section.schoolClass', 'academicTerm.academicYear', 'comments.author', 'submitter', 'approver']);
        $this->workflow_comment = '';
    }

    public function toggleLock(ResultService $service): void
    {
        $this->authorize('manage', $this->batch);
        $locking = ! $this->batch->is_locked;
        $comment = $locking
            ? ($this->workflow_comment ?: 'Result locked — scores cannot be edited.')
            : ($this->workflow_comment ?: 'Result unlocked — scores can be edited again.');
        $service->setLocked($this->batch, $locking, auth()->id(), $comment);
        $this->refreshBatch();
        $this->dispatch('toast', type: 'success', message: $locking ? 'Result locked.' : 'Result unlocked.');
    }

    public function reject(ResultService $service): void
    {
        $this->authorize('approve', $this->batch);
        $service->updateWorkflow($this->batch, ResultBatchStatus::Draft, auth()->id(), $this->workflow_comment ?: 'Returned to draft for corrections.');
        $this->refreshBatch();
        $this->dispatch('toast', type: 'success', message: 'Returned to draft.');
    }

    public function saveStudentComments(ResultService $service): void
    {
        $this->authorize('view', $this->batch);
        foreach ($this->studentComments as $studentId => $comments) {
            $service->updateSummaryComments(
                $this->batch,
                (int) $studentId,
                $comments['teacher'] ?: null,
                $comments['principal'] ?: null,
            );
        }
        $this->dispatch('toast', type: 'success', message: 'Student comments saved.');
    }

    public function addComment(ResultService $service): void
    {
        $this->validate(['workflow_comment' => 'required|string|max:2000']);
        $service->addComment($this->batch, auth()->id(), $this->workflow_comment, true);
        $this->workflow_comment = '';
        $this->batch = $this->batch->fresh(['comments.author']);
    }

    public function render(): mixed
    {
        $summaries = ResultSummary::withoutGlobalScopes()
            ->where('result_batch_id', $this->batch->id)
            ->with('student')
            ->orderBy('position')
            ->get();

        return view('livewire.admin.result-review', [
            'canApprove' => auth()->user()?->can('results.approve') || auth()->user()?->can('results.manage'),
            'canManage' => auth()->user()?->can('results.manage'),
            'summaries' => $summaries,
            'canPublish' => $this->batch->canPublish(),
            'canRevokePublish' => $this->batch->canRevokePublish(),
            'isInternallyApproved' => $this->batch->isInternallyApproved(),
            'canPrincipalApprove' => $this->batch->canPrincipalApprove(),
        ]);
    }
}
