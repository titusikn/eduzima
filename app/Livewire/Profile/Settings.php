<?php

namespace App\Livewire\Profile;

use App\Services\ProfileService;
use App\Rules\UniquePlatformUserEmail;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Profile Settings')]
class Settings extends Component
{
    use WithFileUploads;

    public string $activeTab = 'profile';

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public $avatarUpload;

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $user = auth()->user();
        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = $user->phone ?? '';
    }

    public function updateProfile(ProfileService $profile): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', new UniquePlatformUserEmail(auth()->id())],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $profile->updateProfile(auth()->user(), [
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
        ]);

        if (auth()->user()->email !== $this->email) {
            auth()->user()->sendEmailVerificationNotification();
            session()->flash('status', 'Profile updated. Please verify your new email address.');
        } else {
            $this->dispatch('toast', type: 'success', message: 'Profile updated successfully.');
        }
    }

    public function updatePassword(ProfileService $profile): void
    {
        $this->validate([
            'current_password' => ['required'],
            'password' => ['required', 'min:8', 'confirmed'],
        ]);

        try {
            $profile->updatePassword(auth()->user(), $this->current_password, $this->password);
            $this->reset(['current_password', 'password', 'password_confirmation']);
            if (method_exists(auth()->guard(), 'logoutOtherDevices')) {
                auth()->logoutOtherDevices($this->current_password);
            }
            $this->dispatch('toast', type: 'success', message: 'Password changed successfully.');
        } catch (\InvalidArgumentException $e) {
            $this->addError('current_password', $e->getMessage());
        }
    }

    public function uploadAvatar(ProfileService $profile): void
    {
        $this->validate([
            'avatarUpload' => ['required', 'image', 'max:2048'],
        ]);

        $profile->uploadAvatar(auth()->user(), $this->avatarUpload);
        $this->reset('avatarUpload');
        $this->dispatch('toast', type: 'success', message: 'Avatar updated.');
    }

    public function removeAvatar(ProfileService $profile): void
    {
        $profile->removeAvatar(auth()->user());
        $this->dispatch('toast', type: 'success', message: 'Avatar removed.');
    }

    public function render()
    {
        return view('livewire.profile.settings', [
            'user' => auth()->user()->load('roles', 'school'),
        ]);
    }
}
