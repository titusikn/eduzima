<?php

namespace App\Http\Middleware;

use App\Services\SubscriptionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantActive
{
    public function handle(Request $request, Closure $next): Response
    {
        // Platform operations are central (super-admin), not tenant-gated.
        if ($request->routeIs('platform.*', 'admin.billing*', 'profile.*')) {
            return $next($request);
        }

        $user = $request->user();

        if ($user?->isSuperAdmin()) {
            return $next($request);
        }

        if (! app()->bound('currentSchool')) {
            return $next($request);
        }

        $school = app('currentSchool');

        if (! $school || app(SubscriptionService::class)->tenantCanOperate($school)) {
            return $next($request);
        }

        $message = 'Your school subscription is inactive or has expired. A school administrator must renew it to restore access.';

        // School admin is the renewal owner: redirect to subscription renewal.
        if ($user?->hasRole('school-admin')) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 403);
            }

            return redirect()
                ->route('admin.billing')
                ->with('error', $message);
        }

        // Non-admin tenant users are blocked until the school admin renews.
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        abort(403, $message);
    }
}
