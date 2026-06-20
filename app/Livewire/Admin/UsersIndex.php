<?php

namespace App\Livewire\Admin;

use App\Enums\RoleName;
use App\Models\School;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('User Management')]
class UsersIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public string $roleFilter = '';

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function deleteUser(string $uuid): void
    {
        $user = User::where('uuid', $uuid)->firstOrFail();
        $this->authorize('delete', $user);
        $user->delete();
        $this->dispatch('toast', type: 'success', message: 'User deleted.');
    }

    public function render()
    {
        $query = User::query()->with(['roles', 'school']);

        if (! auth()->user()->isSuperAdmin()) {
            $query->where('school_id', auth()->user()->school_id);
        }

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('name', 'ilike', "%{$this->search}%")
                    ->orWhere('email', 'ilike', "%{$this->search}%");
            });
        }

        if ($this->roleFilter) {
            $query->role($this->roleFilter);
        }

        return view('livewire.admin.users-index', [
            'users' => $query->latest()->paginate(12),
            'roles' => RoleName::cases(),
            'schools' => auth()->user()->isSuperAdmin() ? School::orderBy('name')->get() : collect(),
        ]);
    }
}
