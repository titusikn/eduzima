<?php

namespace App\Portal\Livewire;

use App\Portal\Enums\PortalExamAttemptStatus;
use App\Portal\Models\PortalExamAttempt;
use App\Portal\Services\PortalCbtExamService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal-exam')]
#[Title('Exam in progress')]
class TakePortalExam extends Component
{
    public PortalExamAttempt $attempt;

    public function mount(PortalExamAttempt $attempt): void
    {
        abort_unless(auth('portal')->check(), 403);
        abort_unless($attempt->user_id === auth('portal')->id(), 403);

        $this->attempt = $attempt->load('pack');

        if ($attempt->status !== PortalExamAttemptStatus::InProgress) {
            $this->redirect(route('learn.results.show', $attempt), navigate: true);

            return;
        }

        if ($attempt->isExpired()) {
            $submitted = app(PortalCbtExamService::class)->submitAttempt($attempt, auto: true);
            session()->flash('status', 'Time expired. Exam auto-submitted.');
            $this->redirect(route('learn.results.show', $submitted), navigate: true);
        }
    }

    public function recordViolation(string $type, PortalCbtExamService $service): array
    {
        return $service->recordViolation($this->attempt->fresh(), $type);
    }

    public function submit(PortalCbtExamService $service): void
    {
        $service->submitAttempt($this->attempt->fresh());
        session()->flash('status', 'Exam submitted successfully.');
        $this->redirect(route('learn.results.show', $this->attempt->fresh()), navigate: false);
    }

    public function render(PortalCbtExamService $service): mixed
    {
        $questions = $service->questionsForAttempt($this->attempt);
        $answers = $this->attempt->answers()->pluck('selected_option_id', 'question_id');

        return view('portal.livewire.take-exam', [
            'questions' => $questions,
            'answers' => $answers,
            'pack' => $this->attempt->pack,
            'remaining' => $this->attempt->remainingSeconds(),
        ]);
    }
}
