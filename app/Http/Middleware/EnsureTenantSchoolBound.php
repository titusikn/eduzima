<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantSchoolBound
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isSuperAdmin()) {
            abort_unless(
                $user->school_id,
                403,
                'Your account is not linked to a school. Contact your administrator.'
            );
        }

        return $next($request);
    }
}
