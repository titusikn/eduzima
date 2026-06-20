<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.auth')]
#[Title('Sign In')]
class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function login(): void
    {
        $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $key = 'login.'.$this->email;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many login attempts. Please try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        RateLimiter::clear($key);
        session()->regenerate();

        $user = auth()->user();
        $user->load('roles');

        if (! $user->isSuperAdmin() && ! $user->school_id) {
            Auth::logout();
            throw ValidationException::withMessages([
                'email' => 'Your account is not linked to a school. Contact your administrator.',
            ]);
        }

        if ($user->school_id) {
            session(['branding_school_id' => $user->school_id]);
        } elseif ($user->isSuperAdmin()) {
            session()->forget('branding_school_id');
        }

        if (! $user->hasVerifiedEmail()) {
            $this->redirect(route('verification.notice'), navigate: false);

            return;
        }

        $this->redirect(route($user->dashboardRoute()), navigate: false);
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
