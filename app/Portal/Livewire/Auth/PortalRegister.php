<?php

namespace App\Portal\Livewire\Auth;

use App\Portal\Models\PortalUser;
use App\Portal\Services\PortalAuthService;
use App\Portal\Services\PortalSettingsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal-auth')]
#[Title('Create Account')]
class PortalRegister extends Component
{
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $target_exam = 'jamb';

    public function mount(PortalSettingsService $settings): void
    {
        if (! $settings->getBool('registration_enabled', true)) {
            session()->flash('error', 'New registrations are currently closed.');
            $this->redirectRoute('learn.login', navigate: true);
        }
    }

    public function register(PortalAuthService $auth): void
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique(PortalUser::class, 'email')],
            'phone' => 'nullable|string|max:20',
            'password' => ['required', 'confirmed', Password::min(8)],
            'target_exam' => 'required|in:jamb,post_utme,both,other',
        ]);

        $user = $auth->register([
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'password' => $this->password,
            'target_exam' => $this->target_exam,
        ]);

        Auth::guard('portal')->login($user);
        session()->regenerate();

        $this->redirectRoute($user->portalDashboardRoute(), navigate: true);
    }

    public function render()
    {
        return view('portal.livewire.auth.register');
    }
}
