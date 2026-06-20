<?php

namespace App\Console\Commands;

use App\Models\CbtExam;
use App\Models\HomeworkAssignment;
use App\Models\LearningAssignment;
use App\Models\QuestionBank;
use App\Models\School;
use App\Models\Section;
use App\Models\StudyMaterial;
use App\Models\Subject;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ConsolidateDemoSchoolContent extends Command
{
    protected $signature = 'school:consolidate-demo-content {--from= : Source school slug} {--to=demo-academy : Target school slug}';

    protected $description = 'Move CBT, study materials, and e-learning assignments into the primary demo school';

    public function handle(): int
    {
        $target = School::query()->where('slug', $this->option('to'))->first();

        if (! $target) {
            $this->error("Target school [{$this->option('to')}] not found.");

            return self::FAILURE;
        }

        $sources = $this->option('from')
            ? School::query()->where('slug', $this->option('from'))->get()
            : School::query()->where('id', '!=', $target->id)->get();

        if ($sources->isEmpty()) {
            $this->info('No source schools to consolidate.');

            return self::SUCCESS;
        }

        $mapSubject = function (?int $subjectId) use ($target): ?int {
            if (! $subjectId) {
                return null;
            }

            $subject = Subject::withoutGlobalScopes()->find($subjectId);
            if (! $subject) {
                return null;
            }

            return Subject::withoutGlobalScopes()->firstOrCreate(
                ['school_id' => $target->id, 'name' => $subject->name],
                ['code' => $subject->code, 'is_active' => true],
            )->id;
        };

        $mapSection = function (?int $sectionId) use ($target): ?int {
            if (! $sectionId) {
                return null;
            }

            $section = Section::withoutGlobalScopes()->with('schoolClass')->find($sectionId);
            if (! $section) {
                return Section::withoutGlobalScopes()->where('school_id', $target->id)->value('id');
            }

            $mapped = Section::withoutGlobalScopes()
                ->where('school_id', $target->id)
                ->where('name', $section->name)
                ->whereHas('schoolClass', fn ($q) => $q->where('name', $section->schoolClass?->name))
                ->value('id');

            return $mapped ?? Section::withoutGlobalScopes()->where('school_id', $target->id)->value('id');
        };

        $totals = ['banks' => 0, 'exams' => 0, 'materials' => 0, 'assignments' => 0, 'homework' => 0];

        DB::transaction(function () use ($sources, $target, $mapSubject, $mapSection, &$totals) {
            foreach ($sources as $source) {
                $this->line("Consolidating from: {$source->name} (id {$source->id})");

                QuestionBank::withoutGlobalScopes()
                    ->withTrashed()
                    ->where('school_id', $source->id)
                    ->each(function (QuestionBank $bank) use ($target, $mapSubject, &$totals) {
                        if ($bank->trashed()) {
                            $bank->restore();
                        }
                        $bank->update([
                            'school_id' => $target->id,
                            'subject_id' => $mapSubject($bank->subject_id),
                        ]);
                        $totals['banks']++;
                    });

                CbtExam::withoutGlobalScopes()
                    ->withTrashed()
                    ->where('school_id', $source->id)
                    ->each(function (CbtExam $exam) use ($target, $mapSubject, $mapSection, &$totals) {
                        if ($exam->trashed()) {
                            $exam->restore();
                        }
                        $exam->update([
                            'school_id' => $target->id,
                            'section_id' => $mapSection($exam->section_id),
                            'subject_id' => $mapSubject($exam->subject_id),
                        ]);
                        $totals['exams']++;
                    });

                StudyMaterial::withoutGlobalScopes()
                    ->withTrashed()
                    ->where('school_id', $source->id)
                    ->each(function (StudyMaterial $material) use ($target, $mapSubject, $mapSection, &$totals) {
                        if ($material->trashed()) {
                            $material->restore();
                        }
                        $material->update([
                            'school_id' => $target->id,
                            'section_id' => $mapSection($material->section_id),
                            'subject_id' => $mapSubject($material->subject_id),
                        ]);
                        $totals['materials']++;
                    });

                LearningAssignment::withoutGlobalScopes()
                    ->where('school_id', $source->id)
                    ->each(function (LearningAssignment $assignment) use ($target, $mapSubject, $mapSection, &$totals) {
                        $assignment->update([
                            'school_id' => $target->id,
                            'section_id' => $mapSection($assignment->section_id),
                            'subject_id' => $mapSubject($assignment->subject_id),
                        ]);
                        $totals['assignments']++;
                    });

                HomeworkAssignment::withoutGlobalScopes()
                    ->where('school_id', $source->id)
                    ->each(function (HomeworkAssignment $hw) use ($target, $mapSubject, $mapSection, &$totals) {
                        $hw->update([
                            'school_id' => $target->id,
                            'section_id' => $mapSection($hw->section_id),
                            'subject_id' => $mapSubject($hw->subject_id),
                        ]);
                        $totals['homework']++;
                    });
            }
        });

        $this->info("Moved into {$target->name}:");
        foreach ($totals as $type => $count) {
            $this->line("  {$type}: {$count}");
        }

        $this->newLine();
        $this->info('Super admins: select “Demo Academy” in the school switcher (top bar) if items still look missing.');
        $this->info('Then refresh Admin → CBT & E-Learning.');

        return self::SUCCESS;
    }
}
