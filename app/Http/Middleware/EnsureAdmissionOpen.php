<?php

namespace App\Http\Middleware;

use App\Services\SchoolSettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmissionOpen
{
    public function __construct(protected SchoolSettingsService $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        $school = app('currentSchool') ?? $request->user()?->school;

        if (! $school || ! $this->settings->isAdmissionOpen($school)) {
            abort(403, 'Admission is currently closed. Please check back later.');
        }

        return $next($request);
    }
}
