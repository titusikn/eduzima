<?php

namespace App\Listeners;

use App\Services\AuthService;
use Illuminate\Auth\Events\Login;

class LogSuccessfulLogin
{
    public function __construct(protected AuthService $authService) {}

    public function handle(Login $event): void
    {
        if ($event->user) {
            $this->authService->recordLogin($event->user, request()->ip());
        }
    }
}
