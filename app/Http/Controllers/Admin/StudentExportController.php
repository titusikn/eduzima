<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\SchoolSettingsService;
use App\Services\StudentService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StudentExportController extends Controller
{
    public function __invoke(StudentService $service, SchoolSettingsService $settings): BinaryFileResponse
    {
        $this->authorize('viewAny', Student::class);

        $school = $settings->currentSchool();
        abort_unless($school, 403);

        $path = $service->exportToCsv($school);

        return response()->download($path, 'students-'.$school->slug.'-'.date('Y-m-d').'.csv')
            ->deleteFileAfterSend(true);
    }
}
