<?php

namespace App\Portal\Livewire;

use App\Portal\Enums\PortalExamType;
use App\Portal\Services\PortalEntitlementService;
use App\Portal\Services\PortalPostUtmeService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('Post-UTME Past Questions')]
class PostUtmeCatalog extends Component
{
    public ?int $universityId = null;

    public ?int $facultyId = null;

    public ?int $departmentId = null;

    public ?int $year = null;

    public ?int $subjectId = null;

    public function mount(PortalPostUtmeService $postUtme): void
    {
        abort_unless(auth('portal')->user()?->hasPortalPermission('exams.take'), 403);
        $this->year = $postUtme->defaultCatalogYear();
    }

    public function updatedUniversityId(): void
    {
        $this->facultyId = null;
        $this->departmentId = null;
    }

    public function updatedFacultyId(): void
    {
        $this->departmentId = null;
    }

    public function render(PortalPostUtmeService $postUtme, PortalEntitlementService $entitlements): mixed
    {
        $user = auth('portal')->user();
        $type = PortalExamType::PostUtme;
        $access = $entitlements->pastQuestionAccessInfo($user, $type);

        $packs = $postUtme->publishedPacks(
            $this->universityId,
            $this->facultyId,
            $this->departmentId,
            $this->year,
            $this->subjectId,
        );

        $recommendations = $postUtme->smartRecommendations(
            $user,
            $this->universityId,
            $this->facultyId,
            $this->departmentId,
            $this->year,
        );

        return view('portal.livewire.post-utme-catalog', [
            'universities' => $postUtme->activeUniversities(),
            'faculties' => $postUtme->facultiesForUniversity($this->universityId),
            'departments' => $postUtme->departmentsForFaculty($this->facultyId),
            'subjects' => \App\Portal\Models\PortalExamSubject::query()->where('is_active', true)->orderBy('name')->get(),
            'years' => $postUtme->availableYears(),
            'packs' => $packs,
            'recommendations' => $recommendations,
            'hasAccess' => $access['has_access'],
            'accessExpiresAt' => $access['expires_at'],
            'accessViaMock' => $access['via_mock'],
            'examType' => $type,
        ]);
    }
}
