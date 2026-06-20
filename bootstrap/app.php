<?php

use App\Http\Middleware\EnsureAdmissionOpen;
use App\Http\Middleware\EnsureRegistrationOpen;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureTenantActive;
use App\Http\Middleware\EnsureTenantSchoolBound;
use App\Http\Middleware\SetCurrentSchool;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
        then: function () {
            require __DIR__.'/../routes/portal.php';
            require __DIR__.'/../routes/portal-api.php';
            require __DIR__.'/../routes/mobile-api.php';
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: [
            'webhooks/*',
            'learn/webhooks/*',
        ]);

        $middleware->alias([
            'role' => EnsureRole::class,
            'school.context' => SetCurrentSchool::class,
            'tenant.school' => EnsureTenantSchoolBound::class,
            'admission.open' => EnsureAdmissionOpen::class,
            'registration.open' => EnsureRegistrationOpen::class,
            'tenant.active' => EnsureTenantActive::class,
            'portal.permission' => \App\Http\Middleware\EnsurePortalPermission::class,
            'portal.role' => \App\Http\Middleware\EnsurePortalRole::class,
            'portal.api' => \App\Http\Middleware\AuthenticatePortalApi::class,
            'mobile.api' => \App\Http\Middleware\EnsureMobileApiUser::class,
            'portal.admin.log' => \App\Http\Middleware\LogPortalAdminActivity::class,
        ]);

        $middleware->redirectGuestsTo(function ($request) {
            if ($request->is('learn', 'learn/*')) {
                return route('learn.login');
            }

            return '/login';
        });

        $middleware->redirectUsersTo(function ($request) {
        if ($request->is('learn/login', 'learn/register')) {
            $user = auth('portal')->user();

            return $user ? route($user->portalDashboardRoute()) : route('learn.dashboard');
        }

        if (auth('portal')->check() && $request->is('learn', 'learn/*')) {
            $user = auth('portal')->user();
            if ($user->role->isStaff() && $request->is('learn/dashboard') && ! $request->boolean('preview')) {
                return route('learn.admin.dashboard');
            }
        }

            if ($request->user()) {
                return route($request->user()->dashboardRoute());
            }

            return '/';
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
