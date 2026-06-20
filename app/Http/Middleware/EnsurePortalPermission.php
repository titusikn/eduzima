<?php

namespace App\Http\Middleware;

use App\Portal\Services\PortalAuthorizationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortalPermission
{
    public function __construct(
        protected PortalAuthorizationService $authorization,
    ) {}

    /**
     * @param  string  ...$permissions  Permission keys (any match grants access)
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = auth('portal')->user();

        if (! $user) {
            abort(403);
        }

        if ($permissions === []) {
            return $next($request);
        }

        if (! $this->authorization->allowsAny($user, $permissions)) {
            abort(403, 'You do not have permission to access this area.');
        }

        return $next($request);
    }
}
