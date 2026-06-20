<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Portal\Enums\PortalExamAttemptStatus;
use App\Portal\Models\PortalExamAttempt;
use App\Portal\Services\PortalResultService;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

class PortalResultPdfController extends Controller
{
    public function __invoke(PortalExamAttempt $attempt, PortalResultService $results): Response
    {
        abort_unless(auth('portal')->check(), 403);
        abort_unless($attempt->user_id === auth('portal')->id(), 403);
        abort_unless(in_array($attempt->status, [
            PortalExamAttemptStatus::Submitted,
            PortalExamAttemptStatus::Flagged,
            PortalExamAttemptStatus::Expired,
        ], true), 404);

        $summary = $results->summary($attempt);
        $qr = $results->qrCodeDataUri($attempt);

        $pdf = Pdf::loadView('portal.pdf.result-slip', [
            'summary' => $summary,
            'qrDataUri' => $qr,
            'verifyUrl' => route('learn.results.verify', $attempt),
            'portalName' => config('cbt_portal.name'),
        ])->setPaper('a4');

        $filename = 'result-slip-'.str($attempt->pack->title)->slug().'.pdf';

        return $pdf->download($filename);
    }
}
