<?php

use App\Http\Controllers\Api\MobileAuthController;
use App\Http\Controllers\Api\MobileDriverDashboardController;
use App\Http\Controllers\Api\MobileFcmTokenController;
use App\Http\Controllers\Api\MobileParentDashboardController;
use App\Http\Controllers\Api\MobileStudentDashboardController;
use App\Http\Controllers\Api\MobileStudentQrController;
use App\Http\Controllers\Driver\DriverQrValidationController;
use App\Http\Controllers\Driver\DriverWaitingStateController;
use App\Http\Controllers\StudentWaitingStateController;
use Illuminate\Support\Facades\Route;

Route::prefix('mobile')->group(function (): void {
    Route::post('/login', [MobileAuthController::class, 'login'])
        ->name('api.mobile.login');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/me', [MobileAuthController::class, 'me'])
            ->name('api.mobile.me');

        Route::post('/logout', [MobileAuthController::class, 'logout'])
            ->name('api.mobile.logout');

        Route::post('/fcm-token', [MobileFcmTokenController::class, 'store'])
            ->name('api.mobile.fcm-token.store');

        Route::delete('/fcm-token', [MobileFcmTokenController::class, 'destroy'])
            ->name('api.mobile.fcm-token.destroy');

        Route::get('/student/dashboard', [MobileStudentDashboardController::class, 'show'])
            ->name('api.mobile.student.dashboard');

        Route::post('/student/waiting-state', [StudentWaitingStateController::class, 'store'])
            ->name('api.mobile.student.waiting-state.store');

        Route::post('/student/waiting-state/clear', [StudentWaitingStateController::class, 'clear'])
            ->name('api.mobile.student.waiting-state.clear');

        Route::get('/student/qr-token', [MobileStudentQrController::class, 'show'])
            ->name('api.mobile.student.qr-token.show');

        Route::post('/student/qr-token/refresh', [MobileStudentQrController::class, 'refresh'])
            ->name('api.mobile.student.qr-token.refresh');

        Route::get('/parent/dashboard', [MobileParentDashboardController::class, 'show'])
            ->name('api.mobile.parent.dashboard');

        Route::get('/driver/dashboard', [MobileDriverDashboardController::class, 'show'])
            ->name('api.mobile.driver.dashboard');

        Route::post('/driver/waiting-states/{studentWaitingState}/respond', [DriverWaitingStateController::class, 'respond'])
            ->name('api.mobile.driver.waiting-states.respond');

        Route::post('/driver/waiting-states/{studentWaitingState}/done', [DriverWaitingStateController::class, 'markDone'])
            ->name('api.mobile.driver.waiting-states.done');

        Route::post('/driver/qr-validation', [DriverQrValidationController::class, 'store'])
            ->name('api.mobile.driver.qr-validation.store');
    });
});
