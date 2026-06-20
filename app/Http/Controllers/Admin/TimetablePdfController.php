<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Section;
use App\Services\AcademicService;
use App\Services\SchoolSettingsService;
use App\Services\TimetableSchedulingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TimetablePdfController extends Controller
{
    public function __invoke(
        Request $request,
        SchoolSettingsService $settings,
        AcademicService $academic,
        TimetableSchedulingService $scheduler,
    ): Response {
        abort_unless(auth()->user()?->can('academic.view'), 403);

        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $sectionId = (int) $request->query('section');
        $termId = $request->query('term') ? (int) $request->query('term') : null;

        $section = Section::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->with('schoolClass')
            ->findOrFail($sectionId);

        $ttSettings = $scheduler->settingsForSchool($school->id);
        $entries = $academic->getTimetableForSection($section->id, $termId);
        $grid = $scheduler->buildGrid($entries, $ttSettings);

        $pdf = Pdf::loadView('pdf.timetable', [
            'school' => $school,
            'section' => $section,
            'grid' => $grid,
            'entries' => $entries,
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape');

        $filename = 'timetable-'.str_replace(' ', '-', strtolower($section->schoolClass?->name.'-'.$section->name)).'.pdf';

        return $pdf->download($filename);
    }
}
