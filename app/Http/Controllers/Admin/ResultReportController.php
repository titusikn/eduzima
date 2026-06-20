<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ResultBatch;
use App\Models\Student;
use App\Services\ResultService;
use App\Services\SchoolSettingsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

class ResultReportController extends Controller
{
    public function __invoke(
        ResultBatch $batch,
        Student $student,
        SchoolSettingsService $settings,
        ResultService $results,
    ): Response {
        abort_unless($batch->school_id === $settings->currentSchool()?->id, 404);
        abort_unless($student->school_id === $batch->school_id, 404);

        $user = auth()->user();
        if ($user->hasRole('parent')) {
            abort_unless($student->parent_id === $user->parentProfile?->id, 403);
            abort_unless(
                in_array($batch->section_id, $results->sectionIdsWithResultHistory($student), true),
                403,
            );
        } elseif ($user->hasRole('student')) {
            abort_unless($student->user_id === $user->id, 403);
            abort_unless(
                in_array($batch->section_id, $results->sectionIdsWithResultHistory($student), true),
                403,
            );
        } else {
            $this->authorize('view', $batch);
        }

        if ($user->hasAnyRole(['parent', 'student'])) {
            abort_unless($batch->is_published, 403);
        }

        $data = $results->studentReportData($batch, $student);
        abort_unless($data, 404);

        $pdf = Pdf::loadView('pdf.student-result', $data)->setPaper('a4');

        return $pdf->download("result-{$student->admission_number}-{$batch->title}.pdf");
    }
}
