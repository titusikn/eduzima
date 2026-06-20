<?php

namespace App\Http\Middleware;

use App\Services\SchoolSettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRegistrationOpen
{
    public function __construct(protected SchoolSettingsService $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        $school = app('currentSchool') ?? $request->user()?->school;

        if (! $school || ! $this->settings->isRegistrationOpen($school)) {
            abort(403, 'Student registration is currently closed. Please check back later.');
        }

        return $next($request);
    }
}
