<?php

use App\Http\Controllers\Api\V1\AccountantController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DocumentationController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\ParentController;
use App\Http\Controllers\Api\V1\ResultController;
use App\Http\Controllers\Api\V1\StudentController;
use App\Http\Controllers\Api\V1\TeacherController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| School Mobile REST API (Laravel Sanctum)
|--------------------------------------------------------------------------
|
| Base URL: /api/mobile/v1
| Auth: Bearer token from POST /api/mobile/v1/auth/login
|
*/

Route::prefix('api/mobile/v1')->name('api.mobile.')->group(function () {
    Route::get('/docs', [DocumentationController::class, 'index'])->name('docs');

    Route::prefix('auth')->name('auth.')->group(function () {
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:mobile-auth')
            ->name('login');

        Route::middleware(['auth:sanctum', 'mobile.api', 'throttle:mobile-api'])->group(function () {
            Route::get('/me', [AuthController::class, 'me'])->name('me');
            Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        });
    });

    Route::middleware(['auth:sanctum', 'mobile.api', 'throttle:mobile-api'])->group(function () {
        Route::prefix('student')->name('student.')->middleware('mobile.api:student')->group(function () {
            Route::get('/dashboard', [StudentController::class, 'dashboard'])->name('dashboard');
            Route::get('/profile', [StudentController::class, 'profile'])->name('profile');
            Route::get('/attendance', [StudentController::class, 'attendance'])->name('attendance');
        });

        Route::prefix('parent')->name('parent.')->middleware('mobile.api:parent')->group(function () {
            Route::get('/dashboard', [ParentController::class, 'dashboard'])->name('dashboard');
            Route::get('/children', [ParentController::class, 'children'])->name('children.index');
            Route::get('/children/{studentUuid}', [ParentController::class, 'showChild'])->name('children.show');
            Route::get('/children/{studentUuid}/attendance', [ParentController::class, 'childAttendance'])->name('children.attendance');
            Route::get('/fees', [ParentController::class, 'fees'])->name('fees.index');
        });

        Route::prefix('teacher')->name('teacher.')->middleware('mobile.api:teacher')->group(function () {
            Route::get('/dashboard', [TeacherController::class, 'dashboard'])->name('dashboard');
            Route::get('/classes', [TeacherController::class, 'classes'])->name('classes');
            Route::get('/students', [TeacherController::class, 'students'])->name('students.index');
        });

        Route::prefix('accountant')->name('accountant.')->middleware('mobile.api:accountant')->group(function () {
            Route::get('/dashboard', [AccountantController::class, 'dashboard'])->name('dashboard');
            Route::get('/fees', [AccountantController::class, 'fees'])->name('fees.index');
            Route::get('/fees/{feeUuid}', [AccountantController::class, 'showFee'])->name('fees.show');
            Route::get('/payments', [AccountantController::class, 'payments'])->name('payments.index');
        });

        Route::prefix('results')->name('results.')->middleware('mobile.api:student,parent')->group(function () {
            Route::get('/classes', [ResultController::class, 'classes'])->name('classes');
            Route::get('/', [ResultController::class, 'index'])->name('index');
            Route::get('/{batchUuid}', [ResultController::class, 'show'])->name('show');
        });

        Route::prefix('notifications')->name('notifications.')->group(function () {
            Route::get('/', [NotificationController::class, 'index'])->name('index');
            Route::get('/unread-count', [NotificationController::class, 'unreadCount'])->name('unread-count');
            Route::post('/{id}/read', [NotificationController::class, 'markRead'])->name('read');
            Route::post('/read-all', [NotificationController::class, 'markAllRead'])->name('read-all');
        });
    });
});
