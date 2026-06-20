<?php

namespace App\Portal\Livewire\Admin;

use App\Portal\Enums\PortalExamType;
use App\Portal\Enums\PortalQuestionDifficulty;
use App\Portal\Enums\PortalQuestionType;
use App\Portal\Models\PortalExamSubject;
use App\Portal\Models\PortalQuestion;
use App\Portal\Services\PortalPastQuestionService;
use App\Portal\Services\PortalQuestionImportService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.portal')]
#[Title('Past Questions')]
class ManagePastQuestions extends Component
{
    use WithFileUploads, WithPagination;

    public string $examType = 'jamb_past';

    public int $year;

    public ?int $subject_id = null;

    public string $search = '';

    public bool $showForm = false;

    public bool $showImport = false;

    public ?string $editingUuid = null;

    public string $body = '';

    public string $explanation = '';

    public string $option_a = '';

    public string $option_b = '';

    public string $option_c = '';

    public string $option_d = '';

    public string $correct_label = 'A';

    public string $difficulty = 'medium';

    public $importFile;

    public function mount(): void
    {
        abort_unless(auth('portal')->user()?->hasPortalPermission('past_questions.manage'), 403);
        $this->year = (int) date('Y');
    }

    protected function selectedExamType(): PortalExamType
    {
        return PortalExamType::tryFrom($this->examType) ?? PortalExamType::Jamb;
    }

    public function updatedExamType(): void
    {
        $this->resetForm();
        $this->showImport = false;
        $this->resetPage();
    }

    public function updatedYear(): void
    {
        $this->resetPage();
    }

    public function updatedSubjectId(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(string $uuid): void
    {
        $question = PortalQuestion::query()->with('options')->where('uuid', $uuid)->firstOrFail();
        $this->editingUuid = $question->uuid;
        $this->subject_id = $question->subject_id;
        $this->body = $question->body;
        $this->explanation = (string) $question->explanation;
        $this->difficulty = $question->difficulty->value;
        $opts = $question->options->keyBy('label');
        $this->option_a = $opts->get('A')?->body ?? '';
        $this->option_b = $opts->get('B')?->body ?? '';
        $this->option_c = $opts->get('C')?->body ?? '';
        $this->option_d = $opts->get('D')?->body ?? '';
        $this->correct_label = $question->options->firstWhere('is_correct', true)?->label ?? 'A';
        $this->showForm = true;
    }

    public function save(PortalPastQuestionService $past): void
    {
        $this->validate([
            'year' => 'required|integer|min:2000|max:2100',
            'subject_id' => 'required|integer',
            'body' => 'required|string|max:10000',
            'option_a' => 'required|string|max:5000',
            'option_b' => 'required|string|max:5000',
            'option_c' => 'required|string|max:5000',
            'option_d' => 'required|string|max:5000',
            'correct_label' => 'required|in:A,B,C,D',
        ]);

        $existing = $this->editingUuid
            ? PortalQuestion::query()->where('uuid', $this->editingUuid)->first()
            : null;

        $past->savePastQuestion($this->selectedExamType(), $this->year, [
            'subject_id' => $this->subject_id,
            'body' => $this->body,
            'explanation' => $this->explanation,
            'difficulty' => $this->difficulty,
            'question_type' => 'text',
            'marks' => 1,
            'options' => [
                ['label' => 'A', 'body' => $this->option_a],
                ['label' => 'B', 'body' => $this->option_b],
                ['label' => 'C', 'body' => $this->option_c],
                ['label' => 'D', 'body' => $this->option_d],
            ],
            'correct_label' => $this->correct_label,
        ], $existing);

        $this->resetForm();
        session()->flash('status', 'Past question saved.');
    }

    public function import(PortalPastQuestionService $past, PortalQuestionImportService $importService): void
    {
        $this->validate([
            'year' => 'required|integer',
            'subject_id' => 'required|integer',
            'importFile' => 'required|file|max:10240',
        ]);

        $pack = $past->ensurePack($this->selectedExamType(), $this->year, $this->subject_id);
        $ext = strtolower($this->importFile->getClientOriginalExtension());
        $result = match ($ext) {
            'json' => $importService->importFromJson($this->importFile, $this->subject_id, $pack->id),
            'xlsx', 'xls' => $importService->importFromXlsx($this->importFile, $this->subject_id, $pack->id),
            default => ['imported' => 0, 'skipped' => 0, 'errors' => ['Use .json or .xlsx']],
        };

        $this->showImport = false;
        $this->importFile = null;
        session()->flash('status', "Imported {$result['imported']} questions.");
    }

    public function export(string $format, PortalPastQuestionService $past, PortalQuestionImportService $importService)
    {
        $this->validate([
            'year' => 'required|integer',
            'subject_id' => 'required|integer',
        ]);

        $type = $this->selectedExamType();
        $questions = $past->questionsForExport($type, $this->year, $this->subject_id);

        if ($questions->isEmpty()) {
            session()->flash('error', 'No questions to export for this selection.');

            return null;
        }

        $subjectName = PortalExamSubject::query()->whereKey($this->subject_id)->value('name') ?? 'subject';
        $base = \Illuminate\Support\Str::slug("{$type->value}-{$this->year}-{$subjectName}");

        if ($format === 'json') {
            $content = $importService->exportToJson($questions);

            return response()->streamDownload(
                fn () => print($content),
                "{$base}.json",
                ['Content-Type' => 'application/json'],
            );
        }

        $path = $importService->exportToXlsx($questions);

        return response()->download($path, "{$base}.xlsx")->deleteFileAfterSend(true);
    }

    public function delete(string $uuid, PortalPastQuestionService $past): void
    {
        $question = PortalQuestion::query()->where('uuid', $uuid)->firstOrFail();
        $pack = $question->pack;
        $question->delete();
        if ($pack) {
            app(\App\Portal\Services\PortalCbtExamService::class)->syncPackStats($pack);
        }
        session()->flash('status', 'Question deleted.');
    }

    protected function resetForm(): void
    {
        $this->showForm = false;
        $this->editingUuid = null;
        $this->reset(['body', 'explanation', 'option_a', 'option_b', 'option_c', 'option_d']);
        $this->correct_label = 'A';
        $this->difficulty = 'medium';
    }

    public function render(PortalPastQuestionService $past): mixed
    {
        $examType = $this->selectedExamType();

        return view('portal.livewire.admin.past-questions', [
            'years' => $past->availableYears($examType),
            'subjects' => PortalExamSubject::query()->where('is_active', true)->orderBy('name')->get(),
            'questions' => $this->subject_id
                ? $past->paginatePastQuestions($examType, $this->year, $this->subject_id, ['search' => $this->search])
                : null,
            'difficulties' => PortalQuestionDifficulty::cases(),
            'examTypes' => $past->manageableTypes(),
            'examTypeLabel' => $examType->label(),
        ]);
    }
}
