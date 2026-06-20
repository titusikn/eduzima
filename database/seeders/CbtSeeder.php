<?php

namespace Database\Seeders;

use App\Enums\QuestionType;
use App\Models\CbtExam;
use App\Models\LearningAssignment;
use App\Models\QuestionBank;
use App\Models\School;
use App\Models\Section;
use App\Models\StudyMaterial;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\CbtService;
use Database\Seeders\Support\ResolvesDemoSchool;
use Illuminate\Database\Seeder;

class CbtSeeder extends Seeder
{
    use ResolvesDemoSchool;

    public function run(): void
    {
        $school = $this->resolveSchool();
        if (! $school) {
            return;
        }

        $section = Section::withoutGlobalScopes()->where('school_id', $school->id)->first();
        $subject = Subject::withoutGlobalScopes()->where('school_id', $school->id)->first();
        $teacher = Teacher::withoutGlobalScopes()->where('school_id', $school->id)->first();

        if (! $section) {
            $this->seedWarn('CbtSeeder: no section found.');

            return;
        }

        $cbt = app(CbtService::class);

        $bank = QuestionBank::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'name' => 'General Science Quiz Bank'],
            ['subject_id' => $subject?->id, 'description' => 'Demo CBT questions', 'is_active' => true],
        );

        $questions = [
            ['What is H2O commonly known as?', QuestionType::Mcq, ['Water', 'Oxygen', 'Hydrogen', 'Salt'], 'Water', 2],
            ['The earth revolves around the sun.', QuestionType::TrueFalse, ['True', 'False'], 'True', 1],
            ['What is the chemical symbol for gold?', QuestionType::ShortAnswer, null, 'Au', 2],
            ['Photosynthesis occurs in plants.', QuestionType::TrueFalse, ['True', 'False'], 'True', 1],
            ['Which planet is closest to the Sun?', QuestionType::Mcq, ['Venus', 'Mercury', 'Mars', 'Earth'], 'Mercury', 2],
        ];

        foreach ($questions as $i => [$stem, $type, $opts, $correct, $marks]) {
            $existing = $bank->questions()->where('stem', $stem)->exists();
            if ($existing) {
                continue;
            }

            $cbt->saveQuestion($bank, [
                'stem' => $stem,
                'type' => $type->value,
                'options' => $opts ? implode("\n", $opts) : '',
                'correct_answer' => $correct,
                'marks' => $marks,
                'sort_order' => $i,
            ]);
        }

        CbtExam::withoutGlobalScopes()->firstOrCreate(
            [
                'school_id' => $school->id,
                'title' => 'Mid-Term CBT — Science',
                'section_id' => $section->id,
            ],
            [
                'question_bank_id' => $bank->id,
                'subject_id' => $subject?->id,
                'teacher_id' => $teacher?->id,
                'duration_minutes' => 30,
                'questions_count' => 5,
                'randomize_questions' => true,
                'randomize_options' => true,
                'anti_cheat_enabled' => true,
                'max_tab_switches' => 3,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addMonth(),
                'is_published' => true,
            ],
        );

        StudyMaterial::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'title' => 'Introduction to Algebra (Video)'],
            [
                'section_id' => $section->id,
                'subject_id' => $subject?->id,
                'teacher_id' => $teacher?->id,
                'type' => 'video',
                'url' => 'https://www.youtube.com/watch?v=NybHckSEQBI',
                'description' => 'Demo video lesson link',
                'is_published' => true,
            ],
        );

        LearningAssignment::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'title' => 'Chapter 3 — Practice problems'],
            [
                'section_id' => $section->id,
                'teacher_id' => $teacher?->id,
                'due_date' => now()->addWeeks(2),
                'description' => 'Submit worked solutions for exercises 1–10.',
                'is_published' => true,
            ],
        );

        $this->seedInfo("CbtSeeder: CBT demo data for {$school->name}.");
    }
}
