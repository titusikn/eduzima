<?php

namespace App\Policies;

use App\Enums\ResultBatchStatus;
use App\Models\ResultBatch;
use App\Models\User;
use App\Services\TeacherAssignmentService;

class ResultPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('results.view');
    }

    public function view(User $user, ResultBatch $batch): bool
    {
        if (! $user->can('results.view')) {
            return false;
        }

        if (! $this->sameSchool($user, $batch)) {
            return false;
        }

        return $this->canAccessBatchSection($user, $batch);
    }

    public function enter(User $user, ResultBatch $batch): bool
    {
        if (! $user->can('results.enter') && ! $user->can('results.manage')) {
            return false;
        }

        return $this->sameSchool($user, $batch)
            && $batch->isEditable()
            && $this->canAccessBatchSection($user, $batch);
    }

    public function manage(User $user, ResultBatch $batch): bool
    {
        if (! $user->can('results.manage')) {
            return false;
        }

        return $this->sameSchool($user, $batch);
    }

    /** Edit draft result sheet metadata (title, class/arm, term, CA/exam max). */
    public function update(User $user, ResultBatch $batch): bool
    {
        if ($batch->status !== ResultBatchStatus::Draft) {
            return false;
        }

        if (! $user->can('results.enter') && ! $user->can('results.manage')) {
            return false;
        }

        return $this->sameSchool($user, $batch) && $this->canAccessBatchSection($user, $batch);
    }

    public function approve(User $user, ResultBatch $batch): bool
    {
        if (! $user->can('results.approve') && ! $user->can('results.manage')) {
            return false;
        }

        return $this->sameSchool($user, $batch);
    }

    public function viewPublished(User $user, ResultBatch $batch): bool
    {
        if (! $batch->is_published) {
            return false;
        }

        if ($user->hasRole('parent')) {
            $parent = $user->parentProfile;

            if (! $parent) {
                return false;
            }

            $resultService = app(\App\Services\ResultService::class);

            return \App\Models\Student::withoutGlobalScopes()
                ->where('parent_id', $parent->id)
                ->get()
                ->contains(fn ($child) => in_array(
                    $batch->section_id,
                    $resultService->sectionIdsWithResultHistory($child),
                    true,
                ));
        }

        if ($user->hasRole('student')) {
            $student = \App\Models\Student::withoutGlobalScopes()
                ->where('user_id', $user->id)
                ->first();

            if (! $student) {
                return false;
            }

            return in_array(
                $batch->section_id,
                app(\App\Services\ResultService::class)->sectionIdsWithResultHistory($student),
                true,
            );
        }

        return $this->view($user, $batch);
    }

    protected function sameSchool(User $user, ResultBatch $batch): bool
    {
        return $user->isSuperAdmin() || $user->school_id === $batch->school_id;
    }

    protected function canAccessBatchSection(User $user, ResultBatch $batch): bool
    {
        if ($user->can('results.manage')) {
            return true;
        }

        return app(TeacherAssignmentService::class)->canAccessSection($user, $batch->section_id);
    }
}
