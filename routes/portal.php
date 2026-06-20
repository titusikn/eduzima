<?php

use App\Http\Controllers\Portal\PortalExamAnswerController;
use App\Http\Controllers\Portal\StartPortalExamController;
use App\Http\Controllers\Portal\PortalPaymentCallbackController;
use App\Http\Controllers\Portal\PortalPaymentWebhookController;
use App\Http\Controllers\Portal\PortalResultPdfController;
use App\Http\Controllers\Portal\PortalResultVerifyController;
use App\Portal\Enums\PortalPermission;
use App\Portal\Livewire\Admin\BroadcastMessages;
use App\Portal\Livewire\PortalNotifications;
use App\Portal\Livewire\Admin\ManageExamCategories;
use App\Portal\Livewire\Admin\ManageExamPacks;
use App\Portal\Livewire\Admin\ManageExamSubjects;
use App\Portal\Livewire\Admin\ManagePastQuestions;
use App\Portal\Livewire\Admin\ManagePostUtme;
use App\Portal\Livewire\Admin\ManagePostUtmeSchools;
use App\Portal\Livewire\Admin\ManagePayments;
use App\Portal\Livewire\Admin\ManageQuestions;
use App\Portal\Livewire\Admin\ManageStudyGroups;
use App\Portal\Livewire\Admin\ModerateCommunity;
use App\Portal\Livewire\Admin\ManagePortalUsers;
use App\Portal\Livewire\Admin\PortalActivityLogs;
use App\Portal\Livewire\Admin\PortalAdminDashboard;
use App\Portal\Livewire\Admin\PortalSupportDashboard;
use App\Portal\Livewire\Admin\PortalSystemSettings;
use App\Portal\Livewire\PortalProfile;
use App\Portal\Livewire\Auth\PortalLogin;
use App\Portal\Livewire\Auth\PortalRegister;
use App\Portal\Livewire\CommunityFeed;
use App\Portal\Livewire\CommunityPostShow;
use App\Portal\Livewire\JambFreePractice;
use App\Portal\Livewire\JambPastCatalog;
use App\Portal\Livewire\PostUtmeCatalog;
use App\Portal\Livewire\ScholarshipCatalog;
use App\Portal\Livewire\MockExamsCatalog;
use App\Portal\Livewire\NecoPastCatalog;
use App\Portal\Livewire\PastQuestionStudy;
use App\Portal\Livewire\PortalPastCheckout;
use App\Portal\Livewire\PortalBilling;
use App\Portal\Livewire\PortalCheckout;
use App\Portal\Livewire\PortalPaymentHistory;
use App\Portal\Livewire\WaecPastCatalog;
use App\Portal\Livewire\PortalDashboard;
use App\Portal\Livewire\PortalHome;
use App\Portal\Livewire\PortalResultShow;
use App\Portal\Livewire\PortalResultsIndex;
use App\Portal\Livewire\StudyGroupsIndex;
use App\Portal\Livewire\StudyGroupShow;
use App\Portal\Livewire\TakePortalExam;
use App\Http\Controllers\Portal\PortalStudyGroupChatAttachmentController;
use App\Http\Controllers\Portal\PortalStudyGroupChatMessagesController;
use App\Http\Controllers\Portal\PortalStudyGroupChatRelayController;
use App\Http\Controllers\Portal\PortalStudyGroupResourceController;
use Illuminate\Support\Facades\Route;

$prefix = config('cbt_portal.url_prefix', 'learn');

Route::middleware('web')->prefix($prefix)->name('learn.')->group(function () {
    Route::get('/', PortalHome::class)->name('home');

    Route::post('/webhooks/paystack', [PortalPaymentWebhookController::class, 'paystack'])->name('webhooks.paystack');
    Route::post('/webhooks/flutterwave', [PortalPaymentWebhookController::class, 'flutterwave'])->name('webhooks.flutterwave');

    Route::get('/results/verify/{attempt}', PortalResultVerifyController::class)->name('results.verify');

    Route::middleware('guest:portal')->group(function () {
        Route::get('/login', PortalLogin::class)->name('login');
        Route::get('/register', PortalRegister::class)->name('register');
    });

    Route::middleware('auth:portal')->group(function () {
        Route::post('/logout', App\Http\Controllers\Portal\PortalLogoutController::class)->name('logout');

        Route::get('/dashboard', PortalDashboard::class)->name('dashboard');
        Route::get('/support', PortalSupportDashboard::class)->name('support.dashboard');
        Route::get('/profile', PortalProfile::class)->name('profile');
        Route::get('/notifications', PortalNotifications::class)->name('notifications');

        Route::prefix('admin')->name('admin.')->middleware('portal.admin.log')->group(function () {
            Route::get('/', PortalAdminDashboard::class)->name('dashboard');

            Route::middleware('portal.permission:'.PortalPermission::ManageExams->value)->group(function () {
                Route::get('/categories', ManageExamCategories::class)->name('categories');
                Route::get('/exams', ManageExamPacks::class)->name('exams');
            });

            Route::middleware('portal.permission:'.PortalPermission::ManageSubjects->value)->group(function () {
                Route::get('/subjects', ManageExamSubjects::class)->name('subjects');
            });

            Route::middleware('portal.permission:'.PortalPermission::ManageQuestions->value)->group(function () {
                Route::get('/questions', ManageQuestions::class)->name('questions');
            });

            Route::middleware('portal.permission:'.PortalPermission::ManagePastQuestions->value)->group(function () {
                Route::get('/past-questions', ManagePastQuestions::class)->name('past-questions');
                Route::get('/post-utme-schools', ManagePostUtmeSchools::class)->name('post-utme-schools');
                Route::get('/post-utme', ManagePostUtme::class)->name('post-utme');
            });

            Route::middleware('portal.permission:'.PortalPermission::ManagePayments->value)->group(function () {
                Route::get('/payments', ManagePayments::class)->name('payments');
            });

            Route::middleware('portal.permission:'.PortalPermission::ManageStudyGroups->value)->group(function () {
                Route::get('/study-groups', ManageStudyGroups::class)->name('study-groups');
            });

            Route::middleware('portal.permission:'.PortalPermission::ModerateCommunity->value)->group(function () {
                Route::get('/community', ModerateCommunity::class)->name('community');
            });

            Route::middleware('portal.permission:'.PortalPermission::ManageUsers->value)->group(function () {
                Route::get('/users', ManagePortalUsers::class)->name('users');
            });

            Route::middleware('portal.permission:'.PortalPermission::SendBroadcasts->value)->group(function () {
                Route::get('/broadcasts', BroadcastMessages::class)->name('broadcasts');
            });

            Route::middleware('portal.permission:'.PortalPermission::SystemSettings->value)->group(function () {
                Route::get('/activity-logs', PortalActivityLogs::class)->name('activity-logs');
                Route::get('/settings', PortalSystemSettings::class)->name('settings');
            });
        });

        Route::middleware('portal.permission:'.PortalPermission::TakeExam->value)->group(function () {
            Route::get('/mock-exams', MockExamsCatalog::class)->name('mock-exams');
            Route::get('/mock-exams/{pack}/start', StartPortalExamController::class)->name('mock-exams.start');
            Route::get('/exam/{attempt}/take', TakePortalExam::class)->name('exam.take');
            Route::post('/exam/{attempt}/answer', [PortalExamAnswerController::class, 'store'])->name('exam.answer');
            Route::post('/exam/{attempt}/violation', [PortalExamAnswerController::class, 'violation'])->name('exam.violation');
            Route::get('/jamb', JambPastCatalog::class)->name('jamb');
            Route::get('/neco', NecoPastCatalog::class)->name('neco');
            Route::get('/waec', WaecPastCatalog::class)->name('waec');
            Route::get('/post-utme', PostUtmeCatalog::class)->name('post-utme');
            Route::get('/scholarship', ScholarshipCatalog::class)->name('scholarship');
            Route::get('/past/study/{pack}', PastQuestionStudy::class)->name('past.study');
        });

        Route::middleware('portal.permission:'.PortalPermission::ViewResults->value)->group(function () {
            Route::get('/results', PortalResultsIndex::class)->name('results');
            Route::get('/results/{attempt}', PortalResultShow::class)->name('results.show');
            Route::get('/results/{attempt}/pdf', PortalResultPdfController::class)->name('results.pdf');
        });

        Route::middleware('portal.permission:'.PortalPermission::DownloadMaterials->value)->group(function () {
            Route::view('/materials', 'portal.pages.coming-soon', ['title' => 'Study Materials'])->name('materials');
        });

        Route::middleware('portal.permission:'.PortalPermission::ParticipateCommunity->value)->group(function () {
            Route::get('/community', CommunityFeed::class)->name('community');
            Route::get('/community/{post}', CommunityPostShow::class)->name('community.show');
        });

        Route::middleware('portal.permission:'.PortalPermission::JoinGroups->value)->group(function () {
            Route::get('/study-groups', StudyGroupsIndex::class)->name('study-groups');
            Route::get('/study-groups/resources/{resource}/download', PortalStudyGroupResourceController::class)->name('study-groups.resources.download');
            Route::get('/study-groups/{group}/chat/messages', PortalStudyGroupChatMessagesController::class)->name('study-groups.chat.messages');
            Route::post('/study-groups/{group}/chat/relay', PortalStudyGroupChatRelayController::class)->name('study-groups.chat.relay');
            Route::post('/study-groups/{group}/chat/attachment', [PortalStudyGroupChatAttachmentController::class, 'store'])->name('study-groups.chat.attachment.store');
            Route::get('/study-groups/{group}/chat/attachment/{file}', [PortalStudyGroupChatAttachmentController::class, 'show'])->name('study-groups.chat.attachment.show');
            Route::get('/study-groups/{group}', StudyGroupShow::class)->name('study-groups.show');
        });

        Route::middleware('portal.permission:'.PortalPermission::PayForExam->value)->group(function () {
            Route::get('/billing', PortalBilling::class)->name('billing');
            Route::get('/billing/checkout/{category}', PortalCheckout::class)->name('billing.checkout');
            Route::get('/billing/checkout/past/{product}', PortalPastCheckout::class)->name('billing.checkout.past');
            Route::get('/payments', PortalPaymentHistory::class)->name('payments');
            Route::get('/payments/callback/{gateway}', PortalPaymentCallbackController::class)->name('payments.callback');
        });
    });
});
