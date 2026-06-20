<?php

namespace App\Http\Middleware;

use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Models\School;
use App\Services\MobileApiService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMobileApiUser
{
    public function __construct(
        protected MobileApiService $mobileApi,
    ) {}

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_unless($user, 401);

        if ($user->status !== UserStatus::Active) {
            return response()->json([
                'success' => false,
                'message' => 'Your account is inactive or suspended.',
            ], 403);
        }

        abort_unless(
            $this->mobileApi->hasMobileRole($user),
            403,
            'This account is not enabled for the mobile API.',
        );

        if ($roles !== []) {
            if (count($roles) === 1 && str_contains($roles[0], ',')) {
                $roles = array_map('trim', explode(',', $roles[0]));
            }

            abort_unless(
                collect($roles)->contains(fn (string $role) => $user->hasRole($role)),
                403,
                'You do not have permission to access this resource.',
            );
        }

        abort_unless($user->school_id, 403, 'Your account is not linked to a school.');

        $school = School::query()->find($user->school_id);
        abort_unless($school, 403, 'Your school could not be found.');

        app()->instance('currentSchool', $school);

        if ($school->usesDedicatedDatabase()) {
            app(\App\Services\TenantDatabaseManager::class)->configureConnection($school);
        }

        return $next($request);
    }
}
