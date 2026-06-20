<?php

namespace App\Livewire\Student;

use App\Enums\ExamAttemptStatus;
use App\Models\CbtExamAttempt;
use App\Services\CbtService;
use App\Support\ResolvesStudent;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Take exam')]
class StudentTakeExam extends Component
{
    use ResolvesStudent;

    public CbtExamAttempt $attempt;

    /** @var array<int, string> */
    public array $responses = [];

    public int $currentIndex = 0;

    public function mount(CbtExamAttempt $attempt, CbtService $cbt): void
    {
        $student = $this->currentStudent();
        abort_unless($student && $attempt->student_id === $student->id, 403);

        $this->attempt = $attempt->load('exam');

        if ($attempt->isExpired() && $attempt->status === ExamAttemptStatus::InProgress) {
            $cbt->submitAttempt($attempt, auto: true);
            $this->redirect(route('student.learning'), navigate: false);

            return;
        }

        abort_unless($attempt->status === ExamAttemptStatus::InProgress, 404);

        foreach ($attempt->answers as $ans) {
            $this->responses[$ans->question_id] = $ans->answer['value'] ?? '';
        }
    }

    public function updatedResponses(): void
    {
        $qid = $this->currentQuestionId();
        if ($qid && isset($this->responses[$qid])) {
            app(CbtService::class)->saveAnswer($this->attempt, $qid, $this->responses[$qid]);
        }
    }

    public function recordTabSwitch(): void
    {
        app(CbtService::class)->recordViolation($this->attempt->fresh(), 'tab_switch');
        $this->attempt = $this->attempt->fresh();
    }

    public function tickTimer(CbtService $cbt): void
    {
        $this->attempt = $this->attempt->fresh();
        if ($this->attempt->isExpired()) {
            $cbt->submitAttempt($this->attempt, auto: true);
            session()->flash('status', 'Time expired. Exam auto-submitted.');
            $this->redirect(route('student.learning'), navigate: false);
        }
    }

    public function submit(CbtService $cbt): void
    {
        foreach ($this->responses as $qid => $val) {
            $cbt->saveAnswer($this->attempt, (int) $qid, $val);
        }

        $cbt->submitAttempt($this->attempt->fresh());
        session()->flash('status', 'Exam submitted successfully.');
        $this->redirect(route('student.learning'), navigate: false);
    }

    protected function currentQuestionId(): ?int
    {
        $questions = app(CbtService::class)->questionsForAttempt($this->attempt, $this->attempt->exam);

        return $questions[$this->currentIndex]?->id;
    }

    public function render(CbtService $cbt): mixed
    {
        $questions = $cbt->questionsForAttempt($this->attempt, $this->attempt->exam);
        $exam = $this->attempt->exam;

        return view('livewire.student.student-take-exam', [
            'questions' => $questions,
            'exam' => $exam,
            'remaining' => $this->attempt->remainingSeconds(),
        ]);
    }
}
