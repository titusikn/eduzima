<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\School;
use App\Services\AdmissionService;
use App\Services\SchoolSettingsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

class AdmissionLetterController extends Controller
{
    public function __invoke(
        Admission $admission,
        SchoolSettingsService $settings,
        AdmissionService $admissionService,
    ): Response {
        $school = $settings->currentSchool();
        abort_unless($school && $admission->school_id === $school->id, 404);
        abort_unless($admission->status->value === 'approved' && $admission->admission_number, 404);

        $admission->load(['schoolClass']);
        $schoolModel = School::find($admission->school_id);

        $pdf = Pdf::loadView('pdf.admission-letter', [
            'admission' => $admission,
            'school' => $schoolModel,
        ])->setPaper('a4');

        $admissionService->markOfferLetterSent($admission);

        return $pdf->download("admission-letter-{$admission->admission_number}.pdf");
    }
}
