<?php

namespace App\Livewire\Admin;

use App\Models\ResultBatch;
use App\Services\ResultService;
use App\Services\SchoolSettingsService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Result Analytics')]
class ResultAnalytics extends Component
{
    public ResultBatch $batch;

    public function mount(ResultBatch $batch, SchoolSettingsService $settings): void
    {
        abort_unless($batch->school_id === $settings->currentSchool()?->id, 404);
        $this->authorize('view', $batch);
        $this->batch = $batch;
    }

    public function render(ResultService $service): mixed
    {
        $analytics = $service->analytics($this->batch);

        return view('livewire.admin.result-analytics', compact('analytics'));
    }
}
