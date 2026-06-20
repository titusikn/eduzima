<?php

namespace App\Portal\Livewire\Admin;

use App\Portal\Enums\PortalQuestionDifficulty;
use App\Portal\Enums\PortalQuestionType;
use App\Portal\Models\PortalExamPack;
use App\Portal\Models\PortalExamSubject;
use App\Portal\Models\PortalQuestion;
use App\Portal\Services\PortalCbtExamService;
use App\Portal\Services\PortalQuestionImportService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.portal')]
#[Title('Question Bank')]
class ManageQuestions extends Component
{
    use WithFileUploads, WithPagination;

    public string $search = '';

    public ?int $filter_subject_id = null;

    public bool $showForm = false;

    public bool $showImport = false;

    public ?string $editingUuid = null;

    public ?int $subject_id = null;

    public ?int $pack_id = null;

    public string $body = '';

    public string $explanation = '';

    public string $question_type = 'text';

    public string $difficulty = 'medium';

    public int $marks = 1;

    public string $option_a = '';

    public string $option_b = '';

    public string $option_c = '';

    public string $option_d = '';

    public string $correct_label = 'A';

    public $image;

    public $importFile;

    public ?int $import_subject_id = null;

    public function mount(): void
    {
        abort_unless(auth('portal')->user()?->hasPortalPermission('questions.manage'), 403);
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
        $this->pack_id = $question->pack_id;
        $this->body = $question->body;
        $this->explanation = (string) $question->explanation;
        $this->question_type = $question->question_type->value;
        $this->difficulty = $question->difficulty->value;
        $this->marks = $question->marks;

        $opts = $question->options->keyBy('label');
        $this->option_a = $opts->get('A')?->body ?? '';
        $this->option_b = $opts->get('B')?->body ?? '';
        $this->option_c = $opts->get('C')?->body ?? '';
        $this->option_d = $opts->get('D')?->body ?? '';
        $this->correct_label = $question->options->firstWhere('is_correct', true)?->label ?? 'A';
        $this->showForm = true;
    }

    public function save(PortalCbtExamService $service): void
    {
        $this->validate([
            'subject_id' => 'required|exists:cbt_portal.portal_exam_subjects,id',
            'body' => 'required|string|max:10000',
            'question_type' => 'required|in:'.implode(',', array_column(PortalQuestionType::cases(), 'value')),
            'difficulty' => 'required|in:'.implode(',', array_column(PortalQuestionDifficulty::cases(), 'value')),
            'marks' => 'required|integer|min:1|max:100',
            'option_a' => 'required|string|max:5000',
            'option_b' => 'required|string|max:5000',
            'option_c' => 'required|string|max:5000',
            'option_d' => 'required|string|max:5000',
            'correct_label' => 'required|in:A,B,C,D',
            'image' => 'nullable|image|max:4096',
        ]);

        $existing = $this->editingUuid
            ? PortalQuestion::query()->where('uuid', $this->editingUuid)->first()
            : null;

        $imagePath = $existing?->image_path;
        if ($this->image) {
            $imagePath = $this->image->store('portal/questions', 'public');
        }

        $service->saveQuestion([
            'subject_id' => $this->subject_id,
            'pack_id' => $this->pack_id,
            'body' => $this->body,
            'explanation' => $this->explanation,
            'question_type' => $this->question_type,
            'difficulty' => $this->difficulty,
            'marks' => $this->marks,
            'image_path' => $imagePath,
            'options' => [
                ['label' => 'A', 'body' => $this->option_a],
                ['label' => 'B', 'body' => $this->option_b],
                ['label' => 'C', 'body' => $this->option_c],
                ['label' => 'D', 'body' => $this->option_d],
            ],
            'correct_label' => $this->correct_label,
        ], $existing);

        $this->resetForm();
        session()->flash('status', 'Question saved.');
    }

    public function import(PortalQuestionImportService $importService): void
    {
        $this->validate([
            'import_subject_id' => 'required|exists:cbt_portal.portal_exam_subjects,id',
            'importFile' => 'required|file|max:10240',
        ]);

        $ext = strtolower($this->importFile->getClientOriginalExtension());
        $result = match ($ext) {
            'json' => $importService->importFromJson($this->importFile, $this->import_subject_id, $this->pack_id),
            'xlsx', 'xls' => $importService->importFromXlsx($this->importFile, $this->import_subject_id, $this->pack_id),
            default => ['imported' => 0, 'skipped' => 0, 'errors' => ['Unsupported file type. Use .json or .xlsx']],
        };

        $this->showImport = false;
        $this->importFile = null;
        session()->flash('status', "Imported {$result['imported']} questions, skipped {$result['skipped']}.");
        if (! empty($result['errors'])) {
            session()->flash('import_errors', $result['errors']);
        }
    }

    public function delete(string $uuid, PortalCbtExamService $service): void
    {
        $question = PortalQuestion::query()->where('uuid', $uuid)->firstOrFail();
        $pack = $question->pack;
        $question->delete();
        if ($pack) {
            $service->syncPackStats($pack);
        }
        session()->flash('status', 'Question deleted.');
    }

    protected function resetForm(): void
    {
        $this->showForm = false;
        $this->editingUuid = null;
        $this->reset([
            'subject_id', 'pack_id', 'body', 'explanation', 'option_a', 'option_b', 'option_c', 'option_d', 'image',
        ]);
        $this->question_type = 'text';
        $this->difficulty = 'medium';
        $this->marks = 1;
        $this->correct_label = 'A';
    }

    public function render(PortalCbtExamService $service): mixed
    {
        return view('portal.livewire.admin.questions', [
            'questions' => $service->paginateQuestions([
                'search' => $this->search,
                'subject_id' => $this->filter_subject_id,
            ]),
            'subjects' => PortalExamSubject::query()->orderBy('name')->get(),
            'packs' => PortalExamPack::query()->orderBy('title')->get(),
            'questionTypes' => PortalQuestionType::cases(),
            'difficulties' => PortalQuestionDifficulty::cases(),
        ]);
    }
}
