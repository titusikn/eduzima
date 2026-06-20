<?php

namespace App\Livewire\Admin;

use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Models\School;
use App\Models\User;
use App\Rules\UniquePlatformUserEmail;
use App\Services\UserManagementService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Manage User')]
class UserForm extends Component
{
    public ?User $user = null;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public string $status = 'active';

    public ?int $school_id = null;

    public array $roles = [];

    public bool $send_verification = true;

    public function mount(?User $user = null): void
    {
        if ($user) {
            $this->authorize('update', $user);
            $this->user = $user;
            $this->name = $user->name;
            $this->email = $user->email;
            $this->phone = $user->phone ?? '';
            $this->status = $user->status->value;
            $this->school_id = $user->school_id;
            $this->roles = $user->roles->pluck('name')->toArray();
        } else {
            $this->authorize('create', User::class);
            if (! auth()->user()->isSuperAdmin()) {
                $this->school_id = auth()->user()->school_id;
            }
        }
    }

    public function save(UserManagementService $service): void
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', new UniquePlatformUserEmail($this->user?->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'in:active,inactive,suspended'],
            'roles' => ['required', 'array', 'min:1'],
        ];

        if (! $this->user) {
            $rules['password'] = ['required', 'min:8'];
        } else {
            $rules['password'] = ['nullable', 'min:8'];
        }

        if (auth()->user()->isSuperAdmin()) {
            $rules['school_id'] = ['nullable', 'exists:schools,id'];
        }

        $this->validate($rules);

        $data = [
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'password' => $this->password,
            'status' => UserStatus::from($this->status),
            'school_id' => $this->school_id,
            'roles' => $this->roles,
            'send_verification' => $this->send_verification,
        ];

        if ($this->user) {
            $this->authorize('update', $this->user);
            $service->update($this->user, $data, auth()->user());
            session()->flash('status', 'User updated successfully.');
        } else {
            $service->create($data, auth()->user());
            session()->flash('status', 'User created successfully.');
        }

        $this->redirect(route('admin.users.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.admin.user-form', [
            'roleOptions' => RoleName::cases(),
            'schools' => auth()->user()->isSuperAdmin() ? School::orderBy('name')->get() : collect(),
        ]);
    }
}
