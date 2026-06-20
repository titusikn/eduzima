<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\SchoolSettingsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

class FinanceReceiptController extends Controller
{
    public function __invoke(Payment $payment, SchoolSettingsService $settings): Response
    {
        $school = $settings->currentSchool();
        abort_unless($school && $payment->school_id === $school->id, 404);

        $user = auth()->user();
        if ($user->hasRole('parent')) {
            abort_unless(
                $user->parentProfile?->students()->where('students.id', $payment->student_id)->exists(),
                403
            );
        } else {
            abort_unless($user->can('fees.view'), 403);
        }

        $payment->load(['student.section.schoolClass', 'fee.feeStructure', 'receiver']);

        $pdf = Pdf::loadView('pdf.payment-receipt', [
            'payment' => $payment,
            'school' => $school,
            'currency' => config('finance.currency_symbol', '₦'),
        ])->setPaper('a4');

        return $pdf->download("receipt-{$payment->receipt_number}.pdf");
    }
}
