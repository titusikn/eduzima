<?php

namespace App\Portal\Livewire\Admin;

use App\Portal\Enums\PortalPermission;
use App\Portal\Enums\PortalUserRole;
use App\Portal\Models\PortalUser;
use App\Portal\Services\PortalAdminAnalyticsService;
use App\Portal\Services\PortalAuthorizationService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('Admin Dashboard')]
class PortalAdminDashboard extends Component
{
    public function mount(): void
    {
        abort_unless(auth('portal')->user()?->role->isFullAdmin(), 403);
    }

    public function render(
        PortalAuthorizationService $authorization,
        PortalAdminAnalyticsService $analytics,
    ): mixed {
        $user = auth('portal')->user();
        $dashboard = $analytics->dashboard();

        return view('portal.livewire.admin.dashboard', [
            'user' => $user,
            'permissions' => $authorization->permissionsFor($user),
            'summary' => $dashboard['summary'],
            'charts' => $dashboard['charts'],
            'adminModules' => $this->adminModules($user),
            'roleMatrix' => $this->roleMatrix(),
        ]);
    }

    /**
     * @return list<array{route: string, label: string, description: string, permission: string}>
     */
    protected function adminModules($user): array
    {
        $modules = [
            ['route' => 'learn.admin.categories', 'label' => 'Categories', 'description' => 'JAMB, WAEC, NECO, Post-UTME, and scholarship mock categories.', 'permission' => PortalPermission::ManageExams->value],
            ['route' => 'learn.admin.exams', 'label' => 'Exams', 'description' => 'Create and publish CBT mock examinations with scheduling and anti-cheat.', 'permission' => PortalPermission::ManageExams->value],
            ['route' => 'learn.admin.subjects', 'label' => 'Subjects', 'description' => 'Organize JAMB, Post-UTME, and mock exam subjects.', 'permission' => PortalPermission::ManageSubjects->value],
            ['route' => 'learn.admin.questions', 'label' => 'Question bank', 'description' => 'Add, edit, and import MCQ questions.', 'permission' => PortalPermission::ManageQuestions->value],
            ['route' => 'learn.admin.past-questions', 'label' => 'Past questions', 'description' => 'Manage JAMB, Post-UTME, and Scholarship past question packs by year and subject.', 'permission' => PortalPermission::ManagePastQuestions->value],
            ['route' => 'learn.admin.post-utme-schools', 'label' => 'Post-UTME schools', 'description' => 'Add, edit, and deactivate universities for Post-UTME mock exams and past questions.', 'permission' => PortalPermission::ManagePastQuestions->value],
            ['route' => 'learn.admin.post-utme', 'label' => 'Post-UTME', 'description' => 'Faculties, departments, and Post-UTME past questions.', 'permission' => PortalPermission::ManagePastQuestions->value],
            ['route' => 'learn.admin.payments', 'label' => 'Payments', 'description' => 'Review transactions, plans, and entitlements.', 'permission' => PortalPermission::ManagePayments->value],
            ['route' => 'learn.admin.study-groups', 'label' => 'Study groups', 'description' => 'Oversee groups, membership, and settings.', 'permission' => PortalPermission::ManageStudyGroups->value],
            ['route' => 'learn.admin.community', 'label' => 'Community moderation', 'description' => 'Review posts, comments, and reports.', 'permission' => PortalPermission::ModerateCommunity->value],
            ['route' => 'learn.admin.users', 'label' => 'Portal users', 'description' => 'Manage learner and staff accounts.', 'permission' => PortalPermission::ManageUsers->value],
            ['route' => 'learn.admin.activity-logs', 'label' => 'Activity log', 'description' => 'Audit trail of all staff admin actions.', 'permission' => PortalPermission::SystemSettings->value],
            ['route' => 'learn.admin.settings', 'label' => 'System settings', 'description' => 'Portal configuration and integrations.', 'permission' => PortalPermission::SystemSettings->value],
        ];

        return array_values(array_filter(
            $modules,
            fn (array $m) => $user->hasPortalPermission($m['permission'])
        ));
    }

    /**
     * @return list<array{role: string, description: string, permissions: list<string>}>
     */
    protected function roleMatrix(): array
    {
        $auth = app(PortalAuthorizationService::class);

        return collect(PortalUserRole::cases())->map(function (PortalUserRole $role) use ($auth) {
            $fake = new PortalUser(['role' => $role]);

            return [
                'role' => $role->label(),
                'description' => $role->description(),
                'permissions' => collect($auth->permissionsFor($fake))
                    ->map(fn (string $p) => PortalPermission::tryFrom($p)?->label() ?? $p)
                    ->values()
                    ->all(),
            ];
        })->all();
    }
}
