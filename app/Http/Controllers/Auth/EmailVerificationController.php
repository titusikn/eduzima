<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

class EmailVerificationController extends Controller
{
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();

        activity()
            ->causedBy($request->user())
            ->performedOn($request->user())
            ->log('Email verified');

        return redirect()
            ->route($request->user()->dashboardRoute())
            ->with('status', 'Your email has been verified successfully.');
    }
}
