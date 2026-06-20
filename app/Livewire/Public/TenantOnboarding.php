<?php

namespace App\Livewire\Public;

use App\Rules\UniquePlatformUserEmail;
use App\Services\TenantProvisioningService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Start your free trial')]
class TenantOnboarding extends Component
{
    public string $school_name = '';

    public string $school_email = '';

    public string $admin_name = '';

    public string $admin_email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $completed = false;

    public ?string $schoolSlug = null;

    public function register(TenantProvisioningService $provisioning): void
    {
        $data = $this->validate([
            'school_name' => 'required|string|max:255',
            'school_email' => 'required|email|max:255',
            'admin_name' => 'required|string|max:255',
            'admin_email' => ['required', 'email', 'max:255', new UniquePlatformUserEmail],
            'password' => 'required|string|min:8|confirmed',
        ]);

        $result = $provisioning->onboard(
            [
                'name' => $data['school_name'],
                'email' => $data['school_email'],
            ],
            [
                'name' => $data['admin_name'],
                'email' => $data['admin_email'],
                'password' => $data['password'],
            ],
        );

        auth()->login($result['admin']);
        $this->schoolSlug = $result['school']->slug;
        $this->completed = true;
    }

    public function render()
    {
        return view('livewire.public.tenant-onboarding');
    }
}
