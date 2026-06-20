<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Fee;
use App\Services\SchoolSettingsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

class FinanceInvoiceController extends Controller
{
    public function __invoke(Fee $fee, SchoolSettingsService $settings): Response
    {
        $school = $settings->currentSchool();
        abort_unless($school && $fee->school_id === $school->id, 404);

        $user = auth()->user();
        if ($user->hasRole('parent')) {
            abort_unless(
                $user->parentProfile?->students()->where('students.id', $fee->student_id)->exists(),
                403
            );
        } else {
            abort_unless($user->can('fees.view'), 403);
        }

        $fee->load(['student.section.schoolClass', 'feeStructure', 'scholarship', 'payments']);

        $pdf = Pdf::loadView('pdf.fee-invoice', [
            'fee' => $fee,
            'school' => $school,
            'currency' => config('finance.currency_symbol', '₦'),
        ])->setPaper('a4');

        return $pdf->download("invoice-{$fee->invoice_number}.pdf");
    }
}
