<?php

namespace App\Http\Middleware;

use App\Portal\Enums\PortalUserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortalRole
{
    /**
     * @param  string  ...$roles  Role values (any match grants access)
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = auth('portal')->user();

        if (! $user) {
            abort(403);
        }

        $allowed = collect($roles)
            ->map(fn (string $role) => PortalUserRole::tryFrom($role))
            ->filter()
            ->all();

        if ($allowed === [] || ! in_array($user->role, $allowed, true)) {
            abort(403, 'This area is restricted to authorized portal roles.');
        }

        return $next($request);
    }
}
