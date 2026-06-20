<?php

namespace App\Providers;

use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Department;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\ParentModel;
use App\Models\Teacher;
use App\Models\Subject;
use App\Models\ResultBatch;
use App\Models\Timetable;
use App\Policies\AcademicPolicy;
use App\Policies\ResultPolicy;
use App\Policies\StudentPolicy;
use App\Policies\ParentPolicy;
use App\Policies\TeacherPolicy;
use App\Repositories\AdmissionRepository;
use App\Repositories\Contracts\AdmissionRepositoryInterface;
use App\Repositories\Contracts\SchoolRepositoryInterface;
use App\Repositories\Contracts\SchoolSettingRepositoryInterface;
use App\Repositories\Contracts\StudentRepositoryInterface;
use App\Repositories\SchoolRepository;
use App\Repositories\SchoolSettingRepository;
use App\Repositories\StudentRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use App\Models\School;
use App\Models\User;
use App\Policies\SchoolPolicy;
use App\Policies\UserPolicy;
use App\Contracts\WhatsAppGatewayInterface;
use App\Services\HttpWhatsAppGateway;
use App\Services\LogWhatsAppGateway;
use App\Support\SchoolBranding;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(WhatsAppGatewayInterface::class, function () {
            if (config('communications.whatsapp.enabled') && config('communications.whatsapp.api_url')) {
                return new HttpWhatsAppGateway;
            }

            return new LogWhatsAppGateway;
        });

        $this->app->bind(SchoolRepositoryInterface::class, SchoolRepository::class);
        $this->app->bind(AdmissionRepositoryInterface::class, AdmissionRepository::class);
        $this->app->bind(SchoolSettingRepositoryInterface::class, SchoolSettingRepository::class);
        $this->app->bind(StudentRepositoryInterface::class, StudentRepository::class);
    }

    public function boot(): void
    {
        Gate::policy(School::class, SchoolPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Student::class, StudentPolicy::class);
        Gate::policy(Teacher::class, TeacherPolicy::class);
        Gate::policy(ParentModel::class, ParentPolicy::class);

        foreach ([
            AcademicYear::class,
            AcademicSession::class,
            AcademicTerm::class,
            Department::class,
            Subject::class,
            SchoolClass::class,
            Section::class,
            Timetable::class,
        ] as $model) {
            Gate::policy($model, AcademicPolicy::class);
        }

        Gate::policy(ResultBatch::class, ResultPolicy::class);
        $this->configureBroadcasting();
        $this->configureRateLimiting();
        $this->configureGates();
        $this->configureViewComposers();
    }

    protected function configureBroadcasting(): void
    {
        Broadcast::routes([
            'middleware' => ['web', 'auth:portal'],
            'prefix' => 'learn',
            'as' => 'learn.',
        ]);
    }

    protected function configureViewComposers(): void
    {
        View::composer(
            ['layouts.app', 'layouts.guest', 'layouts.auth', 'components.sidebar', 'components.topbar', 'components.school-brand'],
            fn ($view) => $view->with('brandingSchool', SchoolBranding::resolve())
        );
    }

    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        RateLimiter::for('admission', fn (Request $request) => Limit::perMinute(3)->by($request->ip()));

        RateLimiter::for('portal-auth', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('portal-register', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        RateLimiter::for('portal-api', function (Request $request) {
            $key = $request->user('sanctum')?->id ?: $request->ip();

            return Limit::perMinute(120)->by($key);
        });

        RateLimiter::for('portal-community', function (Request $request) {
            $key = auth('portal')->id() ?: $request->user('sanctum')?->id ?: $request->ip();

            return Limit::perMinute(30)->by($key);
        });

        RateLimiter::for('mobile-auth', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('mobile-api', function (Request $request) {
            $key = $request->user('sanctum')?->id ?: $request->ip();

            return Limit::perMinute(120)->by($key);
        });
    }

    protected function configureGates(): void
    {
        Gate::before(function ($user, $ability) {
            if ($user instanceof User && $user->isSuperAdmin()) {
                return true;
            }
        });
    }
}
