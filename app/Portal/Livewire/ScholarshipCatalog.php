<?php

namespace App\Portal\Livewire;

use App\Portal\Enums\PortalExamType;
use App\Portal\Services\PortalEntitlementService;
use App\Portal\Services\PortalPastQuestionService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('Scholarship Past Questions')]
class ScholarshipCatalog extends Component
{
    public ?int $year = null;

    public ?int $subjectId = null;

    public function mount(PortalPastQuestionService $past): void
    {
        abort_unless(auth('portal')->user()?->hasPortalPermission('exams.take'), 403);
        $this->year = $past->defaultCatalogYear(PortalExamType::Scholarship);
    }

    public function render(PortalPastQuestionService $past, PortalEntitlementService $entitlements): mixed
    {
        $user = auth('portal')->user();
        $type = PortalExamType::Scholarship;
        $access = $entitlements->pastQuestionAccessInfo($user, $type);

        return view('portal.livewire.past-questions-catalog', [
            'title' => 'Scholarship past questions',
            'examType' => $type,
            'years' => $past->availableYears($type),
            'subjects' => \App\Portal\Models\PortalExamSubject::query()->where('is_active', true)->orderBy('name')->get(),
            'packs' => $past->publishedPacks($this->year, $this->subjectId, $type),
            'hasAccess' => $access['has_access'],
            'accessExpiresAt' => $access['expires_at'],
            'accessViaMock' => $access['via_mock'],
        ]);
    }
}
