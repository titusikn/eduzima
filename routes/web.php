<?php

use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Admin\AdmissionLetterController;
use App\Http\Controllers\Finance\FinanceInvoiceController;
use App\Http\Controllers\Finance\FinanceReceiptController;
use App\Http\Controllers\Finance\PaymentCallbackController;
use App\Http\Controllers\Finance\PaymentWebhookController;
use App\Http\Controllers\Admin\ResultReportController;
use App\Http\Controllers\Admin\StudentExportController;
use App\Http\Controllers\Admin\StudentIdCardController;
use App\Http\Controllers\WelcomeController;
use App\Livewire\Admin\AdmissionConfiguration;
use App\Livewire\Admin\AdmissionReview;
use App\Livewire\Admin\StudentForm;
use App\Livewire\Admin\StudentProfile;
use App\Livewire\Admin\ParentForm;
use App\Livewire\Admin\ParentShow;
use App\Livewire\Admin\ParentsIndex;
use App\Livewire\Admin\TeacherForm;
use App\Livewire\Admin\TeachersIndex;
use App\Livewire\Admin\StudentsIndex;
use App\Livewire\Admin\AcademicManagement;
use App\Livewire\Admin\AttendanceManagement;
use App\Livewire\Admin\CommunicationManagement;
use App\Livewire\Admin\TimetableBuilder;
use App\Http\Controllers\Admin\TimetablePdfController;
use App\Livewire\Student\StudentTimetable;
use App\Livewire\Admin\FinanceManagement;
use App\Livewire\Admin\LearningManagement;
use App\Livewire\Admin\HostelManagement;
use App\Livewire\Public\AttendanceQrScan;
use App\Http\Controllers\Attendance\BiometricPunchController;
use App\Livewire\Admin\AdmissionsIndex;
use App\Livewire\Admin\ResultAnalytics;
use App\Livewire\Admin\ResultBroadsheet;
use App\Livewire\Admin\ResultReview;
use App\Livewire\Admin\ResultScoreEntry;
use App\Livewire\Admin\ResultsIndex;
use App\Livewire\Admin\Dashboard as AdminDashboard;
use App\Livewire\Admin\TenantBilling;
use App\Livewire\Admin\TenantBillingCheckout;
use App\Livewire\Platform\BillingIndex as PlatformBillingIndex;
use App\Livewire\Platform\PlansIndex as PlatformPlansIndex;
use App\Livewire\Platform\PlatformBroadcastIndex;
use App\Livewire\Platform\PlatformDashboard;
use App\Livewire\Platform\PlatformActivityLogIndex;
use App\Livewire\Platform\PlatformSchedulerIndex;
use App\Livewire\Platform\SchoolManage;
use App\Livewire\Platform\SchoolsIndex as PlatformSchoolsIndex;
use App\Livewire\Public\TenantOnboarding;
use App\Livewire\Teacher\TeacherAttendance;
use App\Livewire\Teacher\TeacherDashboard;
use App\Livewire\Teacher\TeacherHomework;
use App\Livewire\Teacher\TeacherNotifications;
use App\Livewire\Teacher\TeacherProfile;
use App\Livewire\Teacher\TeacherTimetable;
use App\Livewire\Admin\PortalSettings;
use App\Livewire\Admin\SchoolSettings;
use App\Livewire\Admin\UserForm;
use App\Livewire\Admin\UsersIndex;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Auth\VerifyEmail;
use App\Livewire\Parent\ParentAttendance;
use App\Livewire\Parent\ParentDashboard;
use App\Livewire\Parent\ParentFees;
use App\Livewire\Parent\ParentPayFee;
use App\Livewire\Parent\ParentHomework;
use App\Livewire\Parent\ParentNotifications;
use App\Livewire\Parent\ParentResults;
use App\Livewire\Profile\Settings as ProfileSettings;
use App\Livewire\Shared\InAppNotifications;
use App\Livewire\Student\StudentDashboard;
use App\Livewire\Student\StudentHomework;
use App\Livewire\Student\StudentLearning;
use App\Livewire\Student\StudentResults;
use App\Livewire\Student\StudentTakeExam;
use App\Livewire\Public\AdmissionPortal;
use App\Livewire\Public\AdmissionTrack;
use App\Models\Admission;
use App\Models\CbtExamAttempt;
use App\Models\Fee;
use App\Models\Payment;
use App\Models\ResultBatch;
use App\Livewire\Public\StudentRegistrationForm;
use App\Models\School;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/', WelcomeController::class)->name('home');

Route::get('/attendance/scan/{token}', AttendanceQrScan::class)->name('attendance.qr.scan');
Route::post('/api/attendance/biometric/punch', BiometricPunchController::class)->name('api.attendance.biometric.punch');

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
    Route::get('/forgot-password', ForgotPassword::class)->name('password.request');
    Route::get('/reset-password/{token}', ResetPassword::class)->name('password.reset');
    Route::get('/start-trial', TenantOnboarding::class)->name('register-school');
});

Route::post('/logout', LogoutController::class)->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/email/verify', VerifyEmail::class)->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', EmailVerificationController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
});

Route::middleware(['auth', 'verified', 'role:super-admin'])->prefix('platform')->name('platform.')->group(function () {
    Route::get('/dashboard', PlatformDashboard::class)->name('dashboard');
    Route::get('/schools', PlatformSchoolsIndex::class)->name('schools');
    Route::get('/schools/{school}', SchoolManage::class)->name('schools.manage');
    Route::get('/plans', PlatformPlansIndex::class)->name('plans');
    Route::get('/billing', PlatformBillingIndex::class)->name('billing');
    Route::get('/broadcasts', PlatformBroadcastIndex::class)->name('broadcasts');
    Route::get('/scheduler', PlatformSchedulerIndex::class)->name('scheduler');
    Route::get('/activity-log', PlatformActivityLogIndex::class)->name('activity-log');
});

Route::middleware(['auth', 'verified', 'tenant.school', 'school.context', 'tenant.active'])->group(function () {
    Route::get('/profile', ProfileSettings::class)->name('profile.settings');

    Route::middleware('role:super-admin,school-admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', AdminDashboard::class)->name('dashboard');
        Route::get('/admissions', AdmissionsIndex::class)->name('admissions');
        Route::get('/admissions/settings', AdmissionConfiguration::class)->name('admissions.settings');
        Route::get('/admissions/{admission:uuid}', AdmissionReview::class)->name('admissions.show');
        Route::get('/admissions/{admission:uuid}/letter', AdmissionLetterController::class)->name('admissions.letter');
        Route::get('/academic', AcademicManagement::class)->name('academic');
        Route::get('/results', ResultsIndex::class)->name('results.index');
        Route::get('/results/{batch}/scores', ResultScoreEntry::class)->name('results.scores');
        Route::get('/results/{batch}/review', ResultReview::class)->name('results.review');
        Route::get('/results/{batch}/broadsheet', ResultBroadsheet::class)->name('results.broadsheet');
        Route::get('/results/{batch}/analytics', ResultAnalytics::class)->name('results.analytics');
        Route::get('/teachers', TeachersIndex::class)->name('teachers.index');
        Route::get('/teachers/create', TeacherForm::class)->name('teachers.create');
        Route::get('/teachers/{teacher:uuid}/edit', TeacherForm::class)->name('teachers.edit');
        Route::get('/parents', ParentsIndex::class)->name('parents.index');
        Route::get('/parents/create', ParentForm::class)->name('parents.create');
        Route::get('/parents/{parent:uuid}', ParentShow::class)->name('parents.show');
        Route::get('/parents/{parent:uuid}/edit', ParentForm::class)->name('parents.edit');
        Route::get('/students', StudentsIndex::class)->name('students.index');
        Route::get('/students/create', StudentForm::class)->name('students.create');
        Route::get('/students-export', StudentExportController::class)->name('students.export');
        Route::get('/students/{student}/edit', StudentForm::class)->name('students.edit');
        Route::get('/students/{student}/id-card', StudentIdCardController::class)->name('students.id-card');
        Route::get('/students/{student}', StudentProfile::class)->name('students.show');
        Route::get('/portal-settings', PortalSettings::class)->name('portal-settings');
        Route::get('/school-settings', SchoolSettings::class)->name('school-settings');
        Route::get('/users', UsersIndex::class)->name('users.index');
        Route::get('/users/create', UserForm::class)->name('users.create');
        Route::get('/users/{user:uuid}/edit', UserForm::class)->name('users.edit');
        Route::get('/finance', FinanceManagement::class)->name('finance');
        Route::get('/learning', LearningManagement::class)->name('learning');
        Route::get('/hostel', HostelManagement::class)->name('hostel');
        Route::get('/attendance', AttendanceManagement::class)->name('attendance');
        Route::get('/communications', CommunicationManagement::class)->name('communications');
        Route::get('/notifications', InAppNotifications::class)->name('notifications');
        Route::get('/timetable', TimetableBuilder::class)->name('timetable');
        Route::get('/timetable/pdf', TimetablePdfController::class)->name('timetable.pdf');
        Route::get('/billing', TenantBilling::class)->name('billing');
        Route::get('/billing/checkout/{invoiceUuid}', TenantBillingCheckout::class)->name('billing.checkout');
    });

    Route::middleware('role:super-admin,school-admin,accountant,parent')->group(function () {
        Route::get('/finance/receipt/{payment:uuid}', FinanceReceiptController::class)->name('finance.receipt');
        Route::get('/finance/invoice/{fee:uuid}', FinanceInvoiceController::class)->name('finance.invoice');
    });

    Route::middleware('role:teacher')->prefix('teacher')->name('teacher.')->group(function () {
        Route::get('/dashboard', TeacherDashboard::class)->name('dashboard');
        Route::get('/attendance', TeacherAttendance::class)->name('attendance');
        Route::get('/results', ResultsIndex::class)->name('results.index');
        Route::get('/results/{batch}/scores', ResultScoreEntry::class)->name('results.scores');
        Route::get('/results/{batch}/review', ResultReview::class)->name('results.review');
        Route::get('/results/{batch}/broadsheet', ResultBroadsheet::class)->name('results.broadsheet');
        Route::get('/results/{batch}/analytics', ResultAnalytics::class)->name('results.analytics');
        Route::get('/homework', TeacherHomework::class)->name('homework');
        Route::get('/timetable', TeacherTimetable::class)->name('timetable');
        Route::get('/notifications', TeacherNotifications::class)->name('notifications');
        Route::get('/students', StudentsIndex::class)->name('students.index');
        Route::get('/students/{student}', StudentProfile::class)->name('students.show');
        Route::get('/profile', TeacherProfile::class)->name('profile');
        Route::get('/learning', LearningManagement::class)->name('learning');
    });

    Route::middleware('role:parent')->prefix('parent')->name('parent.')->group(function () {
        Route::get('/dashboard', ParentDashboard::class)->name('dashboard');
        Route::get('/attendance', ParentAttendance::class)->name('attendance');
        Route::get('/results', ParentResults::class)->name('results');
        Route::get('/fees', ParentFees::class)->name('fees');
        Route::get('/fees/{feeUuid}/pay', ParentPayFee::class)->name('fees.pay');
        Route::get('/homework', ParentHomework::class)->name('homework');
        Route::get('/notifications', ParentNotifications::class)->name('notifications');
        Route::get('/profile', ProfileSettings::class)->name('profile');
    });

    Route::middleware('role:student')->prefix('student')->name('student.')->group(function () {
        Route::get('/dashboard', StudentDashboard::class)->name('dashboard');
        Route::get('/learning', StudentLearning::class)->name('learning');
        Route::get('/homework', StudentHomework::class)->name('homework');
        Route::get('/exams/attempt/{attempt:uuid}', StudentTakeExam::class)->name('exams.take');
        Route::get('/results', StudentResults::class)->name('results');
        Route::get('/notifications', InAppNotifications::class)->name('notifications');
        Route::get('/timetable', StudentTimetable::class)->name('timetable');
        Route::get('/profile', ProfileSettings::class)->name('profile');
    });

    Route::get('/results/{batch}/{student}/report.pdf', ResultReportController::class)
        ->name('results.report.pdf');

    Route::middleware('role:accountant')->prefix('accountant')->name('accountant.')->group(function () {
        Route::get('/dashboard', FinanceManagement::class)->name('dashboard');
        Route::get('/finance', FinanceManagement::class)->name('finance');
        Route::get('/profile', ProfileSettings::class)->name('profile');
    });
});

Route::prefix('school/{school:slug}')
    ->middleware(['school.context'])
    ->name('public.')
    ->group(function () {
        Route::get('/admission', AdmissionPortal::class)
            ->middleware('admission.open')
            ->name('admission');
        Route::get('/admission/track', AdmissionTrack::class)->name('admission.track');

        Route::get('/register', StudentRegistrationForm::class)
            ->middleware('registration.open')
            ->name('registration');
    });

Route::bind('school', function (string $value) {
    $query = School::query()->withTrashed();

    if (Str::isUuid($value)) {
        return $query->where('uuid', $value)->firstOrFail();
    }

    return $query->where('slug', $value)->firstOrFail();
});

Route::bind('student', fn (string $value) => Student::withoutGlobalScopes()
    ->withTrashed()
    ->where('uuid', $value)
    ->firstOrFail());

Route::bind('admission', fn (string $value) => Admission::withoutGlobalScopes()
    ->where('uuid', $value)
    ->firstOrFail());

Route::bind('batch', fn (string $value) => ResultBatch::withoutGlobalScopes()
    ->where('uuid', $value)
    ->firstOrFail());

Route::bind('teacher', fn (string $value) => Teacher::withoutGlobalScopes()
    ->withTrashed()
    ->where('uuid', $value)
    ->firstOrFail());

Route::bind('fee', fn (string $value) => Fee::withoutGlobalScopes()
    ->where('uuid', $value)
    ->firstOrFail());

Route::bind('payment', fn (string $value) => Payment::withoutGlobalScopes()
    ->where('uuid', $value)
    ->firstOrFail());

Route::bind('attempt', function (string $value, \Illuminate\Routing\Route $route) {
    // Portal attempts must resolve on every request (including Livewire updates).
    // Livewire replays the original route through middleware while the active
    // request URI is still /livewire/update, so we cannot gate on request()->is('learn/*').
    $portalAttempt = \App\Portal\Models\PortalExamAttempt::query()->where('uuid', $value)->first();

    if ($portalAttempt) {
        return $portalAttempt;
    }

    $isLearnRoute = str_starts_with((string) $route->getName(), 'learn.');

    if ($isLearnRoute || request()->is('learn', 'learn/*')) {
        $pack = \App\Portal\Models\PortalExamPack::query()->where('uuid', $value)->first();

        if ($pack && auth('portal')->check() && request()->isMethod('GET')) {
            $service = app(\App\Portal\Services\PortalCbtExamService::class);
            $user = auth('portal')->user();

            if ($active = $service->activeAttemptFor($pack, $user)) {
                return $active;
            }

            try {
                return $service->startAttempt($pack, $user);
            } catch (\App\Portal\Exceptions\PortalExamMaxAttemptsReachedException $e) {
                if ($e->latestAttempt) {
                    return $e->latestAttempt;
                }

                abort(403, $e->getMessage());
            } catch (\Throwable $e) {
                abort(403, $e->getMessage());
            }
        }

        abort(404);
    }

    return CbtExamAttempt::query()->where('uuid', $value)->firstOrFail();
});

Route::post('/webhooks/paystack', [PaymentWebhookController::class, 'paystack'])->name('webhooks.paystack');
Route::post('/webhooks/flutterwave', [PaymentWebhookController::class, 'flutterwave'])->name('webhooks.flutterwave');
Route::get('/payments/callback/{gateway}', PaymentCallbackController::class)
    ->middleware(['auth', 'verified'])
    ->name('payments.callback');
