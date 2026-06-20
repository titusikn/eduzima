<?php

namespace App\Livewire\Admin;

use App\Models\ResultBatch;
use App\Services\ResultService;
use App\Services\SchoolSettingsService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Broadsheet')]
class ResultBroadsheet extends Component
{
    public ResultBatch $batch;

    public function mount(ResultBatch $batch, SchoolSettingsService $settings): void
    {
        abort_unless($batch->school_id === $settings->currentSchool()?->id, 404);
        $this->authorize('view', $batch);
        $this->batch = $batch->load(['section.schoolClass', 'academicTerm.academicYear']);
    }

    public function render(ResultService $service): mixed
    {
        return view('livewire.admin.result-broadsheet', [
            'rows' => $service->broadsheetData($this->batch),
        ]);
    }
}
