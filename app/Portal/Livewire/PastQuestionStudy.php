<?php

namespace App\Portal\Livewire;

use App\Portal\Enums\PortalExamType;
use App\Portal\Models\PortalExamPack;
use App\Portal\Services\PortalEntitlementService;
use App\Portal\Services\PortalPastQuestionService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('Study Past Questions')]
class PastQuestionStudy extends Component
{
    #[Locked]
    public PortalExamPack $pack;

    public int $currentIndex = 0;

    public function mount(
        PortalExamPack $pack,
        PortalPastQuestionService $past,
        PortalEntitlementService $entitlements,
    ): void {
        abort_unless(auth('portal')->user()?->hasPortalPermission('exams.take'), 403);
        abort_unless($entitlements->pastExamTypeForPack($pack) !== null, 404);

        $this->pack = $pack->load('subject');
        $past->studyQuestionsForPack($pack, auth('portal')->user());
    }

    public function render(PortalPastQuestionService $past, PortalEntitlementService $entitlements): mixed
    {
        $user = auth('portal')->user();
        $questions = $past->studyQuestionsForPack($this->pack, $user);
        $pastType = $entitlements->pastExamTypeForPack($this->pack);
        $access = $entitlements->pastQuestionAccessInfo($user, $pastType);

        $catalogRoute = match ($pastType) {
            PortalExamType::Jamb => 'learn.jamb',
            PortalExamType::PostUtme => 'learn.post-utme',
            PortalExamType::Scholarship => 'learn.scholarship',
            PortalExamType::Neco => 'learn.neco',
            PortalExamType::Waec => 'learn.waec',
            default => 'learn.jamb',
        };

        return view('portal.livewire.past-question-study', [
            'questions' => $questions,
            'catalogRoute' => $catalogRoute,
            'accessExpiresAt' => $access['expires_at'],
            'accessViaMock' => $access['via_mock'],
            'examType' => $pastType,
        ]);
    }
}
