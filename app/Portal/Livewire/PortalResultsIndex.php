<?php

namespace App\Portal\Livewire;

use App\Portal\Services\PortalCbtExamService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.portal')]
#[Title('My Results')]
class PortalResultsIndex extends Component
{
    use WithPagination;

    public function mount(): void
    {
        abort_unless(auth('portal')->user()?->hasPortalPermission('results.view'), 403);
    }

    public function render(PortalCbtExamService $service): mixed
    {
        return view('portal.livewire.results-index', [
            'results' => $service->resultsForUser(auth('portal')->user()),
        ]);
    }
}
