<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Portal\Models\PortalExamAttempt;
use App\Portal\Services\PortalResultService;
use Illuminate\View\View;

class PortalResultVerifyController extends Controller
{
    public function __invoke(PortalExamAttempt $attempt, PortalResultService $results): View
    {
        $payload = $results->verificationPayload($attempt);

        return view('portal.pages.result-verify', [
            'payload' => $payload,
            'attempt' => $attempt,
            'portalName' => config('cbt_portal.name'),
        ]);
    }
}
