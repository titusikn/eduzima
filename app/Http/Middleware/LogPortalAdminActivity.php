<?php

namespace App\Http\Middleware;

use App\Portal\Services\PortalActivityLogService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogPortalAdminActivity
{
    public function __construct(
        protected PortalActivityLogService $activityLog,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->isSuccessful() && $request->routeIs('learn.admin.*')) {
            $this->activityLog->logAdminRequest($request);
        }

        return $response;
    }
}
