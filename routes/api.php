<?php

use App\Http\Controllers\Api\MobileAuthController;
use App\Http\Controllers\Api\MobileDriverDashboardController;
use App\Http\Controllers\Api\MobileDriverWaitingStateSnapshotController;
use App\Http\Controllers\Api\MobileAdminDashboardController;
use App\Http\Controllers\Api\MobileFcmTokenController;
use App\Http\Controllers\Api\MobileFirebaseTokenController;
use App\Http\Controllers\Api\MobileNotificationController;
use App\Http\Controllers\Api\MobileParentDashboardController;
use App\Http\Controllers\Api\MobilePrivacyAgreementController;
use App\Http\Controllers\Api\MobileSuperAdminDashboardController;
use App\Http\Controllers\Api\MobileParentWaitingStateStatusController;
use App\Http\Controllers\Api\MobileStudentDashboardController;
use App\Http\Controllers\Api\MobileStudentBusSelectionController;
use App\Http\Controllers\Api\MobileStudentQrController;
use App\Http\Controllers\Api\MobileStudentRouteDetailController;
use App\Http\Controllers\Api\MobileStudentWaitingStateStatusController;
use App\Http\Controllers\Driver\DriverBoardingController;
use App\Http\Controllers\Driver\DriverLocationController;
use App\Http\Controllers\Driver\DriverQrValidationController;
use App\Http\Controllers\Driver\DriverTripController;
use App\Http\Controllers\Driver\DriverWaitingStateController;
use App\Http\Controllers\StudentFeedbackController;
use App\Http\Controllers\StudentWaitingStateController;
use App\Http\Controllers\WaitingStateMessageController;
use Illuminate\Support\Facades\Route;

Route::prefix('mobile')->group(function (): void {
    Route::post('/login', [MobileAuthController::class, 'login'])
        ->middleware('throttle:mobile-login')
        ->name('api.mobile.login');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/logout', [MobileAuthController::class, 'logout'])
            ->name('api.mobile.logout');

        Route::middleware('mobile.active')->group(function (): void {
            Route::get('/me', [MobileAuthController::class, 'me'])
                ->name('api.mobile.me');

            Route::get('/privacy-agreement/status', [MobilePrivacyAgreementController::class, 'show'])
                ->name('api.mobile.privacy-agreement.status');

            Route::post('/privacy-agreement/accept', [MobilePrivacyAgreementController::class, 'store'])
                ->name('api.mobile.privacy-agreement.accept');

            Route::delete('/fcm-token', [MobileFcmTokenController::class, 'destroy'])
                ->name('api.mobile.fcm-token.destroy');

            Route::middleware('mobile.privacy')->group(function (): void {
                Route::post('/fcm-token', [MobileFcmTokenController::class, 'store'])
                    ->name('api.mobile.fcm-token.store');

                Route::post('/firebase/custom-token', [MobileFirebaseTokenController::class, 'issue'])
                    ->name('api.mobile.firebase.custom-token');

                Route::get('/notifications', [MobileNotificationController::class, 'index'])
                    ->name('api.mobile.notifications.index');

                Route::post('/notifications/{notification}/dismiss', [MobileNotificationController::class, 'dismiss'])
                    ->name('api.mobile.notifications.dismiss');

                Route::get('/student/dashboard', [MobileStudentDashboardController::class, 'show'])
                    ->name('api.mobile.student.dashboard');

                Route::put('/student/selected-bus', [MobileStudentBusSelectionController::class, 'update'])
                    ->name('api.mobile.student.selected-bus.update');

                Route::get('/student/buses/{bus}/route-detail', [MobileStudentRouteDetailController::class, 'show'])
                    ->name('api.mobile.student.buses.route-detail');

                Route::post('/student/waiting-state', [StudentWaitingStateController::class, 'store'])
                    ->name('api.mobile.student.waiting-state.store');

                Route::post('/student/waiting-state/clear', [StudentWaitingStateController::class, 'clear'])
                    ->name('api.mobile.student.waiting-state.clear');

                Route::post('/student/feedback', [StudentFeedbackController::class, 'store'])
                    ->name('api.mobile.student.feedback.store');

                Route::get('/student/feedback', [StudentFeedbackController::class, 'index'])
                    ->name('api.mobile.student.feedback.index');

                Route::post('/student/feedback/{feedback}/dismiss', [StudentFeedbackController::class, 'dismiss'])
                    ->name('api.mobile.student.feedback.dismiss');

                Route::get('/student/waiting-state/status', [MobileStudentWaitingStateStatusController::class, 'show'])
                    ->name('api.mobile.student.waiting-state.status');
                Route::get('/student/waiting-states/{studentWaitingState}/messages', [WaitingStateMessageController::class, 'index'])
                    ->name('api.mobile.student.waiting-states.messages.index');
                Route::post('/student/waiting-states/{studentWaitingState}/messages', [WaitingStateMessageController::class, 'store'])
                    ->middleware('throttle:waiting-state-messages')
                    ->name('api.mobile.student.waiting-states.messages.store');

                Route::get('/student/qr-token', [MobileStudentQrController::class, 'show'])
                    ->name('api.mobile.student.qr-token.show');

                Route::post('/student/qr-token/refresh', [MobileStudentQrController::class, 'refresh'])
                    ->name('api.mobile.student.qr-token.refresh');

                Route::post('/student/qr-token/reusable', [MobileStudentQrController::class, 'generateReusable'])
                    ->name('api.mobile.student.qr-token.reusable.generate');

                Route::post('/student/qr-token/reusable/replace', [MobileStudentQrController::class, 'replaceReusable'])
                    ->name('api.mobile.student.qr-token.reusable.replace');

                Route::get('/parent/dashboard', [MobileParentDashboardController::class, 'show'])
                    ->name('api.mobile.parent.dashboard');

                Route::get('/parent/waiting-state/status', [MobileParentWaitingStateStatusController::class, 'show'])
                    ->name('api.mobile.parent.waiting-state.status');

                Route::get('/driver/dashboard', [MobileDriverDashboardController::class, 'show'])
                    ->name('api.mobile.driver.dashboard');

                Route::get('/admin/dashboard', [MobileAdminDashboardController::class, 'show'])
                    ->name('api.mobile.admin.dashboard');

                Route::get('/super-admin/dashboard', [MobileSuperAdminDashboardController::class, 'show'])
                    ->name('api.mobile.super-admin.dashboard');

                Route::get('/driver/waiting-states/snapshot', [MobileDriverWaitingStateSnapshotController::class, 'show'])
                    ->name('api.mobile.driver.waiting-states.snapshot');

                Route::post('/driver/trips/start', [DriverTripController::class, 'start'])
                    ->name('api.mobile.driver.trips.start');

                Route::post('/driver/trips/depart-for-barangay-route', [DriverTripController::class, 'departForBarangayRoute'])
                    ->name('api.mobile.driver.trips.depart-for-barangay-route');

                Route::post('/driver/trips/depart-for-school', [DriverTripController::class, 'departForSchool'])
                    ->name('api.mobile.driver.trips.depart-for-school');

                Route::post('/driver/trips/end', [DriverTripController::class, 'end'])
                    ->name('api.mobile.driver.trips.end');

                Route::post('/driver/location/update', [DriverLocationController::class, 'update'])
                    ->name('api.mobile.driver.location.update');

                Route::post('/driver/boarding/preview', [DriverBoardingController::class, 'preview'])
                    ->name('api.mobile.driver.boarding.preview');

                Route::post('/driver/boarding', [DriverBoardingController::class, 'store'])
                    ->name('api.mobile.driver.boarding.store');

                Route::post('/driver/waiting-states/{studentWaitingState}/respond', [DriverWaitingStateController::class, 'respond'])
                    ->name('api.mobile.driver.waiting-states.respond');

                Route::post('/driver/waiting-states/{studentWaitingState}/done', [DriverWaitingStateController::class, 'markDone'])
                    ->name('api.mobile.driver.waiting-states.done');
                Route::get('/driver/waiting-states/{studentWaitingState}/messages', [WaitingStateMessageController::class, 'index'])
                    ->name('api.mobile.driver.waiting-states.messages.index');
                Route::post('/driver/waiting-states/{studentWaitingState}/messages', [WaitingStateMessageController::class, 'store'])
                    ->middleware('throttle:waiting-state-messages')
                    ->name('api.mobile.driver.waiting-states.messages.store');

                Route::post('/driver/qr-validation/preview', [DriverQrValidationController::class, 'preview'])
                    ->name('api.mobile.driver.qr-validation.preview');

                Route::post('/driver/qr-validation', [DriverQrValidationController::class, 'store'])
                    ->name('api.mobile.driver.qr-validation.store');
            });
        });
    });
});
