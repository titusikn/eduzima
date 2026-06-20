<?php

namespace App\Portal\Livewire\Admin;

use App\Portal\Enums\PortalUserRole;
use App\Portal\Enums\PortalUserStatus;
use App\Portal\Models\PortalUser;
use App\Portal\Services\PortalUserManagementService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.portal')]
#[Title('Portal Users')]
class ManagePortalUsers extends Component
{
    use WithPagination;

    public string $search = '';

    public string $roleFilter = '';

    public string $statusFilter = '';

    public bool $showForm = false;

    public ?string $editingUuid = null;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $role = '';

    public string $status = '';

    public string $target_exam = 'jamb';

    public string $institution_interest = '';

    public string $suspension_reason = '';

    public function mount(): void
    {
        abort_unless(Gate::forUser(auth('portal')->user())->allows('viewAny', PortalUser::class), 403);
        $this->role = PortalUserRole::Student->value;
        $this->status = PortalUserStatus::Active->value;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRoleFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(string $uuid): void
    {
        $user = PortalUser::query()->where('uuid', $uuid)->firstOrFail();
        abort_unless(Gate::forUser(auth('portal')->user())->allows('update', $user), 403);

        $this->editingUuid = $user->uuid;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = (string) $user->phone;
        $this->role = $user->role->value;
        $this->status = $user->status->value;
        $this->target_exam = $user->target_exam ?? 'jamb';
        $this->institution_interest = (string) $user->institution_interest;
        $this->suspension_reason = (string) $user->suspension_reason;
        $this->password = '';
        $this->showForm = true;
    }

    public function save(PortalUserManagementService $users): void
    {
        $actor = auth('portal')->user();
        $existing = $this->editingUuid
            ? PortalUser::query()->where('uuid', $this->editingUuid)->firstOrFail()
            : null;

        if ($existing) {
            abort_unless(Gate::forUser($actor)->allows('update', $existing), 403);
        } else {
            abort_unless(Gate::forUser($actor)->allows('create', PortalUser::class), 403);
        }

        $rules = [
            'name' => 'required|string|max:255',
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique(PortalUser::class, 'email')->ignore($existing?->id),
            ],
            'phone' => 'nullable|string|max:32',
            'role' => ['required', Rule::enum(PortalUserRole::class)],
            'status' => ['required', Rule::enum(PortalUserStatus::class)],
            'target_exam' => 'nullable|in:jamb,post_utme,both,other',
            'institution_interest' => 'nullable|string|max:120',
            'suspension_reason' => 'nullable|string|max:500',
        ];

        if (! $existing) {
            $rules['password'] = ['required', 'confirmed', Password::min(8)];
        } elseif ($this->password !== '') {
            $rules['password'] = ['confirmed', Password::min(8)];
        }

        $this->validate($rules);

        $users->save($actor, [
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'password' => $this->password ?: null,
            'role' => $this->role,
            'status' => $this->status,
            'target_exam' => $this->target_exam,
            'institution_interest' => $this->institution_interest,
            'suspension_reason' => $this->suspension_reason,
        ], $existing);

        $this->resetForm();
        session()->flash('status', $existing ? 'User updated.' : 'User created.');
    }

    public function export(PortalUserManagementService $users): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        abort_unless(Gate::forUser(auth('portal')->user())->allows('viewAny', PortalUser::class), 403);

        $filters = [
            'search' => $this->search,
            'role' => $this->roleFilter,
            'status' => $this->statusFilter,
        ];

        $filename = 'portal-users-'.now()->format('Y-m-d_His').'.csv';

        return response()->streamDownload(function () use ($users, $filters) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM so Excel renders accented characters correctly.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Name', 'Email', 'Phone', 'Role', 'Status',
                'Target exam', 'Institution interest', 'Last login', 'Registered',
            ]);

            foreach ($users->exportCursor($filters) as $user) {
                fputcsv($handle, [
                    $user->name,
                    $user->email,
                    $user->phone,
                    $user->role->label(),
                    $user->status->label(),
                    $user->target_exam,
                    $user->institution_interest,
                    $user->last_login_at?->format('Y-m-d H:i'),
                    $user->created_at?->format('Y-m-d H:i'),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function delete(string $uuid, PortalUserManagementService $users): void
    {
        $target = PortalUser::query()->where('uuid', $uuid)->firstOrFail();
        abort_unless(Gate::forUser(auth('portal')->user())->allows('delete', $target), 403);

        $users->delete(auth('portal')->user(), $target);
        session()->flash('status', 'User removed.');
    }

    protected function resetForm(): void
    {
        $this->showForm = false;
        $this->editingUuid = null;
        $this->reset(['name', 'email', 'phone', 'password', 'password_confirmation', 'institution_interest', 'suspension_reason']);
        $this->role = PortalUserRole::Student->value;
        $this->status = PortalUserStatus::Active->value;
        $this->target_exam = 'jamb';
    }

    public function render(PortalUserManagementService $users): mixed
    {
        $actor = auth('portal')->user();

        return view('portal.livewire.admin.portal-users', [
            'users' => $users->paginate([
                'search' => $this->search,
                'role' => $this->roleFilter,
                'status' => $this->statusFilter,
            ]),
            'roles' => $users->assignableRoles($actor),
            'statuses' => PortalUserStatus::cases(),
            'allRoles' => PortalUserRole::cases(),
        ]);
    }
}
