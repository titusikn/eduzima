<?php

namespace App\Portal\Livewire;

use App\Portal\Enums\PortalUserRole;
use App\Portal\Models\PortalUser;
use App\Portal\Services\PortalUserManagementService;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('My Profile')]
class PortalProfile extends Component
{
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $target_exam = 'jamb';

    public string $institution_interest = '';

    public function mount(): void
    {
        $user = auth('portal')->user();
        abort_unless($user, 403);

        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = (string) $user->phone;
        $this->target_exam = $user->target_exam ?? 'jamb';
        $this->institution_interest = (string) $user->institution_interest;
    }

    public function save(PortalUserManagementService $users): void
    {
        /** @var PortalUser $user */
        $user = auth('portal')->user();

        $rules = [
            'name' => 'required|string|max:255',
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique(PortalUser::class, 'email')->ignore($user->id),
            ],
            'phone' => 'nullable|string|max:32',
        ];

        if ($user->role === PortalUserRole::Student) {
            $rules['target_exam'] = 'required|in:jamb,post_utme,both,other';
            $rules['institution_interest'] = 'nullable|string|max:120';
        }

        if ($this->password !== '') {
            $rules['password'] = ['required', 'confirmed', Password::min(8)];
        }

        $this->validate($rules);

        $users->updateProfile($user, [
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'password' => $this->password ?: null,
            'target_exam' => $this->target_exam,
            'institution_interest' => $this->institution_interest,
        ]);

        $this->password = '';
        $this->password_confirmation = '';

        session()->flash('status', 'Profile updated successfully.');
    }

    public function render(): mixed
    {
        return view('portal.livewire.portal-profile', [
            'user' => auth('portal')->user(),
        ]);
    }
}
