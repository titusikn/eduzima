<?php

namespace App\Providers;

use App\Portal\Enums\PortalPermission;
use App\Portal\Models\PortalCommunityPost;
use App\Portal\Models\PortalExamCategory;
use App\Portal\Models\PortalExamPack;
use App\Portal\Models\PortalExamSubject;
use App\Portal\Models\PortalPayment;
use App\Portal\Models\PortalQuestion;
use App\Portal\Models\PortalStudyGroup;
use App\Portal\Models\PortalUser;
use App\Portal\Observers\PortalAdminAuditObserver;
use App\Portal\Policies\PortalCommunityPostPolicy;
use App\Portal\Policies\PortalExamAttemptPolicy;
use App\Portal\Policies\PortalExamPackPolicy;
use App\Portal\Policies\PortalPaymentPolicy;
use App\Portal\Policies\PortalQuestionPolicy;
use App\Portal\Policies\PortalStudyGroupPolicy;
use App\Portal\Models\PortalExamAttempt;
use App\Portal\Services\PortalActivityLogService;
use App\Portal\Services\PortalAuthorizationService;
use App\Portal\Services\PortalSettingsService;
use App\Portal\Services\PortalUserManagementService;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use App\Portal\Livewire\CommunityNotificationBell;
use App\Portal\Livewire\PortalNotifications;

class PortalServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PortalAuthorizationService::class);
        $this->app->singleton(PortalActivityLogService::class);
        $this->app->singleton(PortalSettingsService::class);
        $this->app->singleton(PortalUserManagementService::class);
    }

    public function boot(): void
    {
        Sanctum::usePersonalAccessTokenModel(PortalPersonalAccessToken::class);

        $this->registerGates();
        $this->registerPolicies();
        $this->registerAuditObservers();
        $this->registerBladeDirectives();
        $this->registerLivewireComponents();
    }

    protected function registerGates(): void
    {
        Gate::before(function ($user, $ability) {
            if ($user instanceof PortalUser && $user->isSuperAdmin()) {
                return true;
            }
        });

        foreach (PortalPermission::cases() as $permission) {
            Gate::define(
                'portal.'.$permission->value,
                fn (?PortalUser $user) => $user && app(PortalAuthorizationService::class)->allows($user, $permission)
            );
        }
    }

    protected function registerPolicies(): void
    {
        Gate::policy(PortalUser::class, \App\Portal\Policies\PortalUserPolicy::class);
        Gate::policy(PortalExamPack::class, PortalExamPackPolicy::class);
        Gate::policy(PortalQuestion::class, PortalQuestionPolicy::class);
        Gate::policy(PortalPayment::class, PortalPaymentPolicy::class);
        Gate::policy(PortalCommunityPost::class, PortalCommunityPostPolicy::class);
        Gate::policy(PortalStudyGroup::class, PortalStudyGroupPolicy::class);
        Gate::policy(PortalExamAttempt::class, PortalExamAttemptPolicy::class);
    }

    protected function registerAuditObservers(): void
    {
        $observer = PortalAdminAuditObserver::class;
        foreach ([
            PortalUser::class,
            PortalExamCategory::class,
            PortalExamSubject::class,
            PortalExamPack::class,
            PortalQuestion::class,
            PortalPayment::class,
            PortalCommunityPost::class,
            PortalStudyGroup::class,
        ] as $model) {
            $model::observe($observer);
        }
    }

    protected function registerBladeDirectives(): void
    {
        Blade::if('portalCan', function (string $permission) {
            $user = auth('portal')->user();

            return $user && Gate::forUser($user)->check('portal.'.$permission);
        });

        Blade::if('portalStaff', function () {
            $user = auth('portal')->user();

            return $user && $user->role->isStaff();
        });
    }

    protected function registerLivewireComponents(): void
    {
        Livewire::addLocation(classNamespace: 'App\\Portal\\Livewire');

        Livewire::component('portal.community-notification-bell', CommunityNotificationBell::class);
        Livewire::component('portal.notifications', PortalNotifications::class);
    }
}
