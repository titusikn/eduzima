<?php

namespace App\Portal\Livewire\Admin;

use App\Portal\Models\PortalDepartment;
use App\Portal\Models\PortalExamSubject;
use App\Portal\Models\PortalFaculty;
use App\Portal\Models\PortalQuestion;
use App\Portal\Models\PortalUniversity;
use App\Portal\Services\PortalPostUtmeService;
use App\Portal\Services\PortalQuestionImportService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.portal')]
#[Title('Post-UTME Management')]
class ManagePostUtme extends Component
{
    use WithFileUploads, WithPagination;

    public string $activeTab = 'universities';

    public ?int $university_id = null;

    public ?int $faculty_id = null;

    public ?int $department_id = null;

    public int $year;

    public ?int $subject_id = null;

    public string $search = '';

    public bool $showUniversityForm = false;

    public bool $showFacultyForm = false;

    public bool $showDepartmentForm = false;

    public bool $showQuestionForm = false;

    public bool $showImport = false;

    public ?string $editingUniversityUuid = null;

    public ?string $editingFacultyUuid = null;

    public ?string $editingDepartmentUuid = null;

    public ?string $editingQuestionUuid = null;

    public string $uni_name = '';

    public string $uni_code = '';

    public string $uni_description = '';

    public string $faculty_name = '';

    public string $department_name = '';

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

    public function updatedUniversityId(): void
    {
        $this->faculty_id = null;
        $this->department_id = null;
        $this->resetPage();
    }

    public function updatedFacultyId(): void
    {
        $this->department_id = null;
        $this->resetPage();
    }

    public function updatedDepartmentId(): void
    {
        $this->resetPage();
    }

    public function createUniversity(): void
    {
        $this->resetUniversityForm();
        $this->showUniversityForm = true;
    }

    public function editUniversity(string $uuid): void
    {
        $uni = PortalUniversity::query()->where('uuid', $uuid)->firstOrFail();
        $this->editingUniversityUuid = $uni->uuid;
        $this->uni_name = $uni->name;
        $this->uni_code = $uni->code;
        $this->uni_description = (string) $uni->description;
        $this->showUniversityForm = true;
    }

    public function saveUniversity(PortalPostUtmeService $postUtme): void
    {
        $this->validate([
            'uni_name' => 'required|string|max:255',
            'uni_code' => 'required|string|max:16',
        ]);

        $existing = $this->editingUniversityUuid
            ? PortalUniversity::query()->where('uuid', $this->editingUniversityUuid)->first()
            : null;

        $postUtme->saveUniversity([
            'name' => $this->uni_name,
            'code' => $this->uni_code,
            'description' => $this->uni_description,
        ], $existing);

        $this->resetUniversityForm();
        session()->flash('status', 'University saved.');
    }

    public function deleteUniversity(string $uuid): void
    {
        PortalUniversity::query()->where('uuid', $uuid)->delete();
        if ($this->university_id) {
            $this->university_id = null;
            $this->faculty_id = null;
            $this->department_id = null;
        }
        session()->flash('status', 'University deleted.');
    }

    public function createFaculty(): void
    {
        abort_unless($this->university_id, 422);
        $this->resetFacultyForm();
        $this->showFacultyForm = true;
    }

    public function saveFaculty(PortalPostUtmeService $postUtme): void
    {
        $this->validate([
            'university_id' => 'required|integer',
            'faculty_name' => 'required|string|max:255',
        ]);

        $existing = $this->editingFacultyUuid
            ? PortalFaculty::query()->where('uuid', $this->editingFacultyUuid)->first()
            : null;

        $postUtme->saveFaculty([
            'university_id' => $this->university_id,
            'name' => $this->faculty_name,
        ], $existing);

        $this->resetFacultyForm();
        session()->flash('status', 'Faculty saved.');
    }

    public function deleteFaculty(string $uuid): void
    {
        PortalFaculty::query()->where('uuid', $uuid)->delete();
        $this->faculty_id = null;
        $this->department_id = null;
        session()->flash('status', 'Faculty deleted.');
    }

    public function createDepartment(): void
    {
        abort_unless($this->faculty_id, 422);
        $this->resetDepartmentForm();
        $this->showDepartmentForm = true;
    }

    public function saveDepartment(PortalPostUtmeService $postUtme): void
    {
        $this->validate([
            'faculty_id' => 'required|integer',
            'department_name' => 'required|string|max:255',
        ]);

        $existing = $this->editingDepartmentUuid
            ? PortalDepartment::query()->where('uuid', $this->editingDepartmentUuid)->first()
            : null;

        $postUtme->saveDepartment([
            'faculty_id' => $this->faculty_id,
            'name' => $this->department_name,
        ], $existing);

        $this->resetDepartmentForm();
        session()->flash('status', 'Department saved.');
    }

    public function deleteDepartment(string $uuid): void
    {
        PortalDepartment::query()->where('uuid', $uuid)->delete();
        $this->department_id = null;
        session()->flash('status', 'Department deleted.');
    }

    public function createQuestion(): void
    {
        $this->resetQuestionForm();
        $this->showQuestionForm = true;
    }

    public function editQuestion(string $uuid): void
    {
        $question = PortalQuestion::query()->with('options')->where('uuid', $uuid)->firstOrFail();
        $this->editingQuestionUuid = $question->uuid;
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
        $this->showQuestionForm = true;
    }

    public function saveQuestion(PortalPostUtmeService $postUtme): void
    {
        $this->validate([
            'university_id' => 'required|integer',
            'faculty_id' => 'required|integer',
            'department_id' => 'required|integer',
            'year' => 'required|integer|min:2000|max:2100',
            'subject_id' => 'required|integer',
            'body' => 'required|string|max:10000',
            'option_a' => 'required|string|max:5000',
            'option_b' => 'required|string|max:5000',
            'option_c' => 'required|string|max:5000',
            'option_d' => 'required|string|max:5000',
            'correct_label' => 'required|in:A,B,C,D',
        ]);

        $existing = $this->editingQuestionUuid
            ? PortalQuestion::query()->where('uuid', $this->editingQuestionUuid)->first()
            : null;

        $postUtme->savePostUtmeQuestion(
            $this->university_id,
            $this->faculty_id,
            $this->department_id,
            $this->year,
            [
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
            ],
            $existing,
        );

        $this->resetQuestionForm();
        session()->flash('status', 'Post-UTME question saved.');
    }

    public function import(PortalPostUtmeService $postUtme, PortalQuestionImportService $importService): void
    {
        $this->validate([
            'university_id' => 'required|integer',
            'faculty_id' => 'required|integer',
            'department_id' => 'required|integer',
            'year' => 'required|integer',
            'subject_id' => 'required|integer',
            'importFile' => 'required|file|max:10240',
        ]);

        $pack = $postUtme->ensurePostUtmePack(
            $this->university_id,
            $this->faculty_id,
            $this->department_id,
            $this->year,
            $this->subject_id,
        );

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

    public function deleteQuestion(string $uuid): void
    {
        $question = PortalQuestion::query()->where('uuid', $uuid)->firstOrFail();
        $pack = $question->pack;
        $question->delete();
        if ($pack) {
            app(\App\Portal\Services\PortalCbtExamService::class)->syncPackStats($pack);
        }
        session()->flash('status', 'Question deleted.');
    }

    protected function resetUniversityForm(): void
    {
        $this->showUniversityForm = false;
        $this->editingUniversityUuid = null;
        $this->reset(['uni_name', 'uni_code', 'uni_description']);
    }

    protected function resetFacultyForm(): void
    {
        $this->showFacultyForm = false;
        $this->editingFacultyUuid = null;
        $this->faculty_name = '';
    }

    protected function resetDepartmentForm(): void
    {
        $this->showDepartmentForm = false;
        $this->editingDepartmentUuid = null;
        $this->department_name = '';
    }

    protected function resetQuestionForm(): void
    {
        $this->showQuestionForm = false;
        $this->editingQuestionUuid = null;
        $this->reset(['body', 'explanation', 'option_a', 'option_b', 'option_c', 'option_d']);
        $this->correct_label = 'A';
        $this->difficulty = 'medium';
    }

    public function render(PortalPostUtmeService $postUtme): mixed
    {
        $universities = PortalUniversity::query()->orderBy('sort_order')->orderBy('name')->get();
        $faculties = $postUtme->facultiesForUniversity($this->university_id);
        $departments = $postUtme->departmentsForFaculty($this->faculty_id);

        $questions = ($this->activeTab === 'questions' && $this->university_id && $this->faculty_id && $this->department_id && $this->subject_id)
            ? $postUtme->paginatePostUtmeQuestions(
                $this->university_id,
                $this->faculty_id,
                $this->department_id,
                $this->year,
                $this->subject_id,
                ['search' => $this->search],
            )
            : null;

        return view('portal.livewire.admin.post-utme', [
            'universities' => $universities,
            'faculties' => $faculties,
            'departments' => $departments,
            'subjects' => PortalExamSubject::query()->where('is_active', true)->orderBy('name')->get(),
            'years' => $postUtme->availableYears(),
            'questions' => $questions,
        ]);
    }
}
