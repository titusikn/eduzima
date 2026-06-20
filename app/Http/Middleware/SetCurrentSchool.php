<?php

namespace App\Http\Middleware;

use App\Models\School;
use App\Support\SchoolContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetCurrentSchool
{
    public function handle(Request $request, Closure $next): Response
    {
        $school = null;

        if ($request->route('school')) {
            $school = $request->route('school') instanceof School
                ? $request->route('school')
                : School::query()->where('slug', $request->route('school'))->first();
        } elseif ($user = $request->user()) {
            if ($user->isSuperAdmin()) {
                $school = $user->school_id
                    ? School::query()->find($user->school_id)
                    : SchoolContext::resolveForUser($user);
            } else {
                abort_unless(
                    $user->school_id,
                    403,
                    'Your account is not linked to a school. Contact your administrator.'
                );

                $school = School::query()->find($user->school_id);

                abort_unless($school, 403, 'Your school could not be found.');
            }
        }

        if ($school) {
            app()->instance('currentSchool', $school);

            if ($school->usesDedicatedDatabase()) {
                app(\App\Services\TenantDatabaseManager::class)->configureConnection($school);
            }

            if (auth()->check()) {
                session(['branding_school_id' => $school->id]);
            }
        }

        return $next($request);
    }
}
