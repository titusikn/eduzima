<?php

namespace App\Portal\Livewire;

use App\Portal\Enums\PortalExamAttemptStatus;
use App\Portal\Enums\PortalPracticeMode;
use App\Portal\Models\PortalExamAttempt;
use App\Portal\Services\PortalCbtExamService;
use App\Portal\Services\PortalPastQuestionService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('JAMB Free Practice')]
class JambFreePractice extends Component
{
    public PortalExamAttempt $attempt;

    public int $currentIndex = 0;

    /** @var array<int, int|null> */
    public array $selections = [];

    /** @var array<int, bool> */
    public array $revealed = [];

    public function mount(PortalExamAttempt $attempt): void
    {
        abort_unless(auth('portal')->check(), 403);
        abort_unless($attempt->user_id === auth('portal')->id(), 403);
        abort_unless($attempt->practice_mode === PortalPracticeMode::Free, 404);
        abort_unless($attempt->status === PortalExamAttemptStatus::InProgress, 404);

        $this->attempt = $attempt->load('pack');

        foreach ($attempt->answers as $ans) {
            $this->selections[$ans->question_id] = $ans->selected_option_id;
            $this->revealed[$ans->question_id] = true;
        }
    }

    public function selectOption(int $questionId, int $optionId, PortalCbtExamService $exams): void
    {
        $this->selections[$questionId] = $optionId;
        $this->revealed[$questionId] = true;
        $exams->saveAnswer($this->attempt, $questionId, $optionId);
    }

    public function finish(PortalPastQuestionService $past): void
    {
        $attempt = $past->completeFreePractice($this->attempt->fresh());
        session()->flash('status', 'Practice session completed.');
        $this->redirect(route('learn.results.show', $attempt), navigate: false);
    }

    public function render(PortalCbtExamService $exams): mixed
    {
        $questions = $exams->questionsForAttempt($this->attempt);

        return view('portal.livewire.jamb-free-practice', [
            'questions' => $questions,
            'pack' => $this->attempt->pack,
            'selections' => $this->selections,
            'revealed' => $this->revealed,
        ]);
    }
}
