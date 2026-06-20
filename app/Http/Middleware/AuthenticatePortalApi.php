<?php

namespace App\Http\Middleware;

use App\Portal\Enums\PortalUserStatus;
use App\Portal\Models\PortalUser;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticatePortalApi
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof PortalUser) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if ($user->status !== PortalUserStatus::Active) {
            return response()->json(['message' => 'Your account is suspended or inactive.'], 403);
        }

        auth('portal')->setUser($user);
        Auth::shouldUse('portal');

        return $next($request);
    }
}
