<?php

use App\Http\Controllers\Portal\Api\AuthController;
use App\Http\Controllers\Portal\Api\CommunityController;
use App\Http\Controllers\Portal\Api\ExamController;
use App\Http\Controllers\Portal\Api\GroupController;
use App\Http\Controllers\Portal\Api\PaymentController;
use App\Http\Controllers\Portal\Api\QuestionController;
use App\Http\Controllers\Portal\Api\ResultController;
use App\Http\Middleware\AuthenticatePortalApi;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| CBT Learning Portal REST API (Laravel Sanctum)
|--------------------------------------------------------------------------
|
| Base URL: /api/v1
| Auth: Bearer token from POST /api/v1/auth/login or /auth/register
|
*/

Route::prefix('api/v1')->name('api.portal.')->group(function () {
    Route::prefix('auth')->name('auth.')->group(function () {
        Route::post('/register', [AuthController::class, 'register'])->name('register')->middleware('throttle:portal-register');
        Route::post('/login', [AuthController::class, 'login'])->name('login')->middleware('throttle:portal-auth');

        Route::middleware(['auth:sanctum', AuthenticatePortalApi::class])->group(function () {
            Route::get('/me', [AuthController::class, 'me'])->name('me');
            Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        });
    });

    Route::middleware(['auth:sanctum', AuthenticatePortalApi::class, 'throttle:portal-api'])->group(function () {
        Route::get('/exams', [ExamController::class, 'index'])->name('exams.index');
        Route::get('/exams/{exam}', [ExamController::class, 'show'])->name('exams.show');
        Route::post('/exams/{exam}/start', [ExamController::class, 'start'])->name('exams.start');

        Route::get('/questions', [QuestionController::class, 'index'])->name('questions.index');
        Route::get('/questions/{question}', [QuestionController::class, 'show'])->name('questions.show');

        Route::get('/results', [ResultController::class, 'index'])->name('results.index');
        Route::get('/results/{result}', [ResultController::class, 'show'])->name('results.show');

        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');

        Route::prefix('community')->name('community.')->group(function () {
            Route::get('/posts', [CommunityController::class, 'index'])->name('posts.index');
            Route::post('/posts', [CommunityController::class, 'store'])->name('posts.store')->middleware('throttle:portal-community');
            Route::get('/posts/{post}', [CommunityController::class, 'show'])->name('posts.show');
            Route::post('/posts/{post}/comments', [CommunityController::class, 'comment'])->name('posts.comment')->middleware('throttle:portal-community');
            Route::post('/posts/{post}/like', [CommunityController::class, 'like'])->name('posts.like')->middleware('throttle:portal-community');
        });

        Route::get('/groups', [GroupController::class, 'index'])->name('groups.index');
        Route::post('/groups', [GroupController::class, 'store'])->name('groups.store');
        Route::get('/groups/{group}', [GroupController::class, 'show'])->name('groups.show');
        Route::post('/groups/{group}/join', [GroupController::class, 'join'])->name('groups.join');
        Route::post('/groups/{group}/leave', [GroupController::class, 'leave'])->name('groups.leave');
    });
});
