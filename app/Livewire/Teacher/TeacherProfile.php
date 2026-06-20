<?php

namespace App\Livewire\Teacher;

use App\Rules\UniquePlatformUserEmail;
use App\Services\ProfileService;
use App\Services\TeacherAssignmentService;
use App\Services\TeacherPortalService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('My Profile')]
class TeacherProfile extends Component
{
    use WithFileUploads;

    public string $activeTab = 'profile';

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public $avatarUpload;

    public string $employee_id = '';

    public string $qualification = '';

    public ?string $joining_date = null;

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(TeacherAssignmentService $assignments): void
    {
        abort_unless(auth()->user()?->hasRole('teacher'), 403);

        $user = auth()->user();
        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = $user->phone ?? '';

        $teacher = $assignments->teacherForUser($user);
        if ($teacher) {
            $this->employee_id = $teacher->employee_id ?? '';
            $this->qualification = $teacher->qualification ?? '';
            $this->joining_date = $teacher->joining_date?->format('Y-m-d');
        }
    }

    public function updateProfile(ProfileService $profile, TeacherPortalService $portal, TeacherAssignmentService $assignments): void
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', new UniquePlatformUserEmail(auth()->id())],
            'phone' => 'nullable|string|max:20',
            'employee_id' => 'nullable|string|max:50',
            'qualification' => 'nullable|string|max:255',
            'joining_date' => 'nullable|date',
        ]);

        $profile->updateProfile(auth()->user(), [
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
        ]);

        $teacher = $assignments->teacherForUser(auth()->user());
        if ($teacher) {
            $portal->updateTeacherProfile($teacher, [
                'employee_id' => $this->employee_id,
                'qualification' => $this->qualification,
                'joining_date' => $this->joining_date,
            ]);
        }

        $this->dispatch('toast', type: 'success', message: 'Profile updated.');
    }

    public function updatePassword(ProfileService $profile): void
    {
        $this->validate([
            'current_password' => 'required',
            'password' => 'required|min:8|confirmed',
        ]);

        try {
            $profile->updatePassword(auth()->user(), $this->current_password, $this->password);
            $this->reset(['current_password', 'password', 'password_confirmation']);
            $this->dispatch('toast', type: 'success', message: 'Password changed.');
        } catch (\InvalidArgumentException $e) {
            $this->addError('current_password', $e->getMessage());
        }
    }

    public function uploadAvatar(ProfileService $profile): void
    {
        $this->validate(['avatarUpload' => 'required|image|max:2048']);
        $profile->uploadAvatar(auth()->user(), $this->avatarUpload);
        $this->reset('avatarUpload');
        $this->dispatch('toast', type: 'success', message: 'Avatar updated.');
    }

    public function render(TeacherAssignmentService $assignments): mixed
    {
        $teacher = $assignments->teacherForUser(auth()->user());

        return view('livewire.teacher.teacher-profile', [
            'user' => auth()->user()->load('school'),
            'teacher' => $teacher,
            'subjectAssignments' => $teacher ? $assignments->subjectAssignments($teacher) : collect(),
            'sections' => $teacher ? $assignments->sectionsForUser($teacher->school_id, auth()->user()) : collect(),
        ]);
    }
}
