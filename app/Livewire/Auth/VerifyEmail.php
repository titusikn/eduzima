<?php

namespace App\Livewire\Auth;

use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.auth')]
#[Title('Verify Email')]
class VerifyEmail extends Component
{
    public function resend(): void
    {
        if (auth()->user()->hasVerifiedEmail()) {
            $this->redirect(route(auth()->user()->dashboardRoute()), navigate: false);

            return;
        }

        auth()->user()->sendEmailVerificationNotification();
        session()->flash('status', 'A new verification link has been sent to your email address.');
    }

    public function render()
    {
        return view('livewire.auth.verify-email');
    }
}
