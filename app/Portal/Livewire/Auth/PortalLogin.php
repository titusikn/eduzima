<?php



namespace App\Portal\Livewire\Auth;



use App\Portal\Enums\PortalUserStatus;

use Illuminate\Support\Facades\Auth;

use Illuminate\Support\Facades\RateLimiter;

use Illuminate\Validation\ValidationException;

use Livewire\Attributes\Layout;

use Livewire\Attributes\Title;

use Livewire\Component;



#[Layout('layouts.portal-auth')]

#[Title('Sign In')]

class PortalLogin extends Component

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



        $key = 'portal-login.'.$this->email;



        if (RateLimiter::tooManyAttempts($key, 5)) {

            throw ValidationException::withMessages([

                'email' => 'Too many login attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',

            ]);

        }



        if (! Auth::guard('portal')->attempt(

            ['email' => $this->email, 'password' => $this->password],

            $this->remember,

        )) {

            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([

                'email' => 'These credentials do not match our records.',

            ]);

        }



        $user = Auth::guard('portal')->user();



        if ($user && $user->status !== PortalUserStatus::Active) {

            Auth::guard('portal')->logout();

            throw ValidationException::withMessages([

                'email' => 'Your account is suspended or inactive. Contact support.',

            ]);

        }



        RateLimiter::clear($key);

        session()->regenerate();



        try {

            app(\App\Portal\Services\PortalAuthService::class)->recordLogin($user, request()->ip());

        } catch (\Throwable) {

            // Do not block login if last-login metadata fails to save.

        }



        session()->flash('status', 'Welcome back, '.$user->name.'!');



        $this->redirectRoute($user->portalDashboardRoute(), navigate: true);

    }



    public function render()

    {

        return view('portal.livewire.auth.login');

    }

}


