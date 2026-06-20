<?php

namespace App\Livewire\Admin;

use App\Models\ResultBatch;
use App\Services\ResultService;
use App\Services\SchoolSettingsService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Enter Scores')]
class ResultScoreEntry extends Component
{
    public ResultBatch $batch;

    /** @var array<string, array<int, array{ca: string, exam: string}>> */
    public array $scores = [];

    public function mount(ResultBatch $batch, SchoolSettingsService $settings): void
    {
        abort_unless($batch->school_id === $settings->currentSchool()?->id, 404);
        $this->authorize('enter', $batch);
        $this->batch = $batch;

        $grid = app(ResultService::class)->loadScoreGrid($batch);
        $this->scores = $grid['scores'];
    }

    public function save(ResultService $service): void
    {
        $this->persistScores($service, showToast: true);
    }

    public function autoSave(ResultService $service): void
    {
        $this->persistScores($service, showToast: false);
    }

    protected function persistScores(ResultService $service, bool $showToast): void
    {
        $this->authorize('enter', $this->batch);

        try {
            $service->saveScores($this->batch, $this->scores, auth()->id());
        } catch (\Illuminate\Validation\ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?? 'Invalid score.';
            $this->dispatch('toast', type: 'error', message: $message);

            throw $e;
        }

        if ($showToast) {
            $this->dispatch('toast', type: 'success', message: 'Scores saved. Rankings updated.');
        } else {
            $this->dispatch('scores-saved');
        }
    }

    public function submit(ResultService $service): void
    {
        $this->persistScores($service, showToast: false);
        $service->updateWorkflow($this->batch, \App\Enums\ResultBatchStatus::Submitted, auth()->id(), 'Submitted for principal approval.');
        $this->batch = $this->batch->fresh();
        $this->dispatch('toast', type: 'success', message: 'Results submitted for approval.');
    }

    public function render(ResultService $service): mixed
    {
        $grid = $service->loadScoreGrid($this->batch);

        return view('livewire.admin.result-score-entry', [
            'students' => $grid['students'],
            'subjects' => $grid['subjects'],
            'editable' => $this->batch->isEditable(),
        ]);
    }
}
