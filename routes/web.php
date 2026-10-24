<?php

use App\Http\Controllers\Admin\ParentManagementController;
use App\Http\Controllers\Admin\ReviewerAccountController;
use App\Http\Controllers\Admin\StudentManagementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmailAvailabilityController;
use App\Http\Controllers\ParentDashboardController;
use App\Http\Controllers\ParentRegistrationController;
use App\Http\Controllers\PrivacyAgreementController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StudentDashboardController;
use App\Http\Controllers\StudentRegistrationController;
use App\Http\Controllers\SuperAdmin\BarangayAdminManagementController;
use App\Http\Controllers\SuperAdmin\PsgcController;
use App\Http\Controllers\FcmTokenController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FileAccessController;
use App\Http\Controllers\Admin\DriverManagementController;
use App\Http\Controllers\DriverDashboardController;
use App\Http\Controllers\Admin\BusManagementController;
use App\Http\Controllers\Admin\RouteManagementController;
use App\Http\Controllers\Admin\ScheduleManagementController;
use App\Http\Controllers\Admin\PickupPointManagementController;
use App\Http\Controllers\StudentWaitingStateController;
use App\Http\Controllers\WaitingStateMessageController;
use App\Http\Controllers\Driver\DriverWaitingStateController;
use App\Http\Controllers\Driver\DriverBoardingController;
use App\Http\Controllers\Driver\DriverBoardingHistoryController;
use App\Http\Controllers\StudentQrController;
use App\Http\Controllers\Driver\DriverQrValidationController;
use App\Http\Controllers\Driver\DriverTripController;
use App\Http\Controllers\Driver\DriverLocationController;
use App\Http\Controllers\Firebase\FirebaseTokenController;
use App\Http\Controllers\Admin\AnnouncementManagementController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\AdminAnalyticsController;
use App\Http\Controllers\Admin\AdminLiveMonitoringController;
use App\Http\Controllers\Admin\AdminOverspeedController;
use App\Http\Controllers\StudentFeedbackController;
use App\Http\Controllers\Admin\StudentFeedbackManagementController;
use App\Http\Controllers\Admin\AdminTripHistoryController;
use App\Http\Controllers\ContactRequestController;
use App\Http\Controllers\NotificationInboxController;
use App\Http\Controllers\SuperAdmin\ContactRequestInboxController;


Route::get('/', function () {
    return view('welcome');
});

Route::get('/privacy-notice-user-agreement', [PrivacyAgreementController::class, 'show'])
    ->name('privacy.agreement');

Route::get('/firebase-messaging-sw-config.js', [FcmTokenController::class, 'serviceWorkerConfig'])
    ->name('firebase.messaging.sw-config');

Route::get('/student/register', [StudentRegistrationController::class, 'create'])
    ->name('student.register.create');

Route::post('/student/register', [StudentRegistrationController::class, 'store'])
    ->middleware('throttle:student-registration')
    ->name('student.register.store');

Route::get('/parent/register', [ParentRegistrationController::class, 'create'])
    ->name('parent.register.create');

Route::post('/parent/register', [ParentRegistrationController::class, 'store'])
    ->middleware('throttle:parent-registration')
    ->name('parent.register.store');

Route::post('/contact-requests', [ContactRequestController::class, 'store'])
    ->middleware('throttle:contact-request')
    ->name('contact-requests.store');

// POST keeps the typed email out of URLs and server logs.
Route::post('/account/email-availability', EmailAvailabilityController::class)
    ->middleware('throttle:60,1')
    ->name('account.email-availability');

Route::middleware(['auth', 'auth.nocache'])->group(function () {
    Route::get('/privacy-notice-user-agreement/accept', [PrivacyAgreementController::class, 'accept'])
        ->name('privacy.accept');

    Route::post('/privacy-notice-user-agreement/accept', [PrivacyAgreementController::class, 'store'])
        ->name('privacy.accept.store');
});

Route::middleware(['auth', 'auth.nocache', 'privacy.terms'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'redirect'])->name('dashboard');

    Route::get('/notifications', [NotificationInboxController::class, 'index'])
        ->name('notifications.index');

    Route::post('/notifications/{notification}/dismiss', [NotificationInboxController::class, 'dismiss'])
        ->name('notifications.dismiss');

    Route::get('/files/student-id/{student}', [FileAccessController::class, 'studentId'])
        ->name('files.student-id');

    Route::get('/files/parent-proof/{parent}', [FileAccessController::class, 'parentProof'])
        ->name('files.parent-proof');

    Route::get('/files/driver-license/{driver}', [FileAccessController::class, 'driverLicense'])
        ->name('files.driver-license');

    Route::get('/files/company-business-permit/{companyId}', [FileAccessController::class, 'companyBusinessPermit'])
        ->whereNumber('companyId')
        ->name('files.company-business-permit');

    Route::middleware(['role:super_admin'])->prefix('superadmin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'superAdminDashboard'])
            ->name('superadmin.dashboard');

        Route::get('/management', [BarangayAdminManagementController::class, 'index'])
            ->name('superadmin.management');

        Route::get('/management/companies', [BarangayAdminManagementController::class, 'companies'])
            ->name('superadmin.management.companies');

        Route::get('/management/companies/create', [BarangayAdminManagementController::class, 'createCompany'])
            ->name('superadmin.management.companies.create');

        Route::get('/management/company-admins', [BarangayAdminManagementController::class, 'admins'])
            ->name('superadmin.management.admins');

        Route::get('/management/company-admins/create', [BarangayAdminManagementController::class, 'createAdmin'])
            ->name('superadmin.management.admins.create');

        Route::get('/management/archives', [BarangayAdminManagementController::class, 'archives'])
            ->name('superadmin.management.archives');

        Route::get('/management/maintenance', [BarangayAdminManagementController::class, 'maintenance'])
            ->name('superadmin.management.maintenance');

        Route::get('/geography/provinces', [PsgcController::class, 'provinces'])->name('superadmin.geography.provinces');
        Route::get('/geography/localities', [PsgcController::class, 'localities'])->name('superadmin.geography.localities');
        Route::get('/geography/barangays', [PsgcController::class, 'barangays'])->name('superadmin.geography.barangays');

        Route::get('/barangays/{barangay}/summary', [DashboardController::class, 'superAdminBarangaySummary'])
            ->name('superadmin.barangays.summary');

        Route::get('/contact-requests', [ContactRequestInboxController::class, 'index'])
            ->name('superadmin.contact-requests.index');

        Route::get('/contact-requests/archived', [ContactRequestInboxController::class, 'archived'])
            ->name('superadmin.contact-requests.archived');

        Route::patch('/contact-requests/{contactRequest}/read', [ContactRequestInboxController::class, 'markAsRead'])
            ->name('superadmin.contact-requests.read');

        Route::patch('/contact-requests/{contactRequest}/archive', [ContactRequestInboxController::class, 'archive'])
            ->name('superadmin.contact-requests.archive');

        Route::patch('/contact-requests/{contactRequest}/restore', [ContactRequestInboxController::class, 'restore'])
            ->name('superadmin.contact-requests.restore');

        Route::delete('/contact-requests/{contactRequest}', [ContactRequestInboxController::class, 'destroy'])
            ->name('superadmin.contact-requests.destroy');

        Route::post('/barangays', [BarangayAdminManagementController::class, 'storeBarangay'])
            ->name('superadmin.barangays.store');

        Route::get('/barangays/{barangay}/edit', [BarangayAdminManagementController::class, 'editBarangay'])
            ->name('superadmin.barangays.edit');

        Route::put('/barangays/{barangay}', [BarangayAdminManagementController::class, 'updateBarangay'])
            ->name('superadmin.barangays.update');

        Route::delete('/barangays/{barangay}', [BarangayAdminManagementController::class, 'destroyBarangay'])
            ->name('superadmin.barangays.destroy');

        Route::post('/barangays/{id}/restore', [BarangayAdminManagementController::class, 'restoreBarangay'])
            ->name('superadmin.barangays.restore');

        Route::delete('/barangays/{id}/force-delete', [BarangayAdminManagementController::class, 'forceDeleteBarangay'])
            ->name('superadmin.barangays.forceDelete');

        Route::post('/admins', [BarangayAdminManagementController::class, 'storeAdmin'])
            ->name('superadmin.admins.store');

        Route::get('/admins/{admin}/edit', [BarangayAdminManagementController::class, 'editAdmin'])
            ->name('superadmin.admins.edit');

        Route::put('/admins/{admin}', [BarangayAdminManagementController::class, 'updateAdmin'])
            ->name('superadmin.admins.update');

        Route::post('/admins/{admin}/resend-confirmation', [BarangayAdminManagementController::class, 'resendAdminVerification'])
            ->middleware('throttle:6,1')
            ->name('superadmin.admins.resend-verification');

        Route::delete('/admins/{admin}', [BarangayAdminManagementController::class, 'destroyAdmin'])
            ->name('superadmin.admins.destroy');

        Route::post('/admins/{id}/restore', [BarangayAdminManagementController::class, 'restoreAdmin'])
            ->name('superadmin.admins.restore');

        Route::delete('/admins/{id}/force-delete', [BarangayAdminManagementController::class, 'forceDeleteAdmin'])
            ->name('superadmin.admins.forceDelete');
    });
    
    Route::middleware(['role:admin'])->prefix('admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'adminDashboard'])
            ->name('admin.dashboard');

        Route::get('/students', [StudentManagementController::class, 'index'])
            ->name('admin.students.index');

        Route::get('/students/{student}', [StudentManagementController::class, 'show'])
            ->name('admin.students.show');

        Route::post('/students/{student}/approve', [StudentManagementController::class, 'approve'])
            ->name('admin.students.approve');

        Route::post('/students/{student}/reject', [StudentManagementController::class, 'reject'])
            ->name('admin.students.reject');

        Route::post('/students/{student}/deactivate', [StudentManagementController::class, 'deactivate'])
            ->name('admin.students.deactivate');

        Route::post('/students/{student}/reactivate', [StudentManagementController::class, 'reactivate'])
            ->name('admin.students.reactivate');

        Route::get('/parents', [ParentManagementController::class, 'index'])
            ->name('admin.parents.index');

        Route::get('/reviewer-accounts/create', [ReviewerAccountController::class, 'create'])
            ->name('admin.reviewer-accounts.create');

        Route::post('/reviewer-accounts', [ReviewerAccountController::class, 'store'])
            ->name('admin.reviewer-accounts.store');

        Route::post('/parents/{parent}/approve', [ParentManagementController::class, 'approve'])
            ->name('admin.parents.approve');

        Route::post('/parents/{parent}/reject', [ParentManagementController::class, 'reject'])
            ->name('admin.parents.reject');

        Route::post('/parents/{parent}/deactivate', [ParentManagementController::class, 'deactivate'])
            ->name('admin.parents.deactivate');

        Route::post('/parents/{parent}/reactivate', [ParentManagementController::class, 'reactivate'])
            ->name('admin.parents.reactivate');

        Route::get('/drivers', [DriverManagementController::class, 'index'])
            ->name('admin.drivers.index');

        Route::get('/drivers/create', [DriverManagementController::class, 'create'])
            ->name('admin.drivers.create');

        Route::post('/drivers', [DriverManagementController::class, 'store'])
            ->name('admin.drivers.store');

        Route::get('/drivers/{driver}/edit', [DriverManagementController::class, 'edit'])
            ->name('admin.drivers.edit');

        Route::put('/drivers/{driver}', [DriverManagementController::class, 'update'])
            ->name('admin.drivers.update');

        Route::patch('/drivers/{driver}/status', [DriverManagementController::class, 'toggleStatus'])
            ->name('admin.drivers.toggle-status');

        Route::post('/drivers/{driver}/resend-confirmation', [DriverManagementController::class, 'resendVerification'])
            ->middleware('throttle:6,1')
            ->name('admin.drivers.resend-verification');

        Route::delete('/drivers/{driver}', [DriverManagementController::class, 'destroy'])
            ->name('admin.drivers.destroy');

        Route::post('/drivers/{driverId}/restore', [DriverManagementController::class, 'restore'])
            ->name('admin.drivers.restore');

        Route::delete('/drivers/{driverId}/force-delete', [DriverManagementController::class, 'forceDelete'])
           ->name('admin.drivers.forceDelete');
        
        Route::get('/buses', [BusManagementController::class, 'index'])
            ->name('admin.buses.index');

        Route::get('/buses/create', [BusManagementController::class, 'create'])
            ->name('admin.buses.create');

        Route::post('/buses', [BusManagementController::class, 'store'])
            ->name('admin.buses.store');

        Route::get('/buses/{bus}/edit', [BusManagementController::class, 'edit'])
            ->name('admin.buses.edit');

        Route::put('/buses/{bus}', [BusManagementController::class, 'update'])
            ->name('admin.buses.update');

        Route::delete('/buses/{bus}', [BusManagementController::class, 'destroy'])
            ->name('admin.buses.destroy');

        Route::post('/buses/{busId}/restore', [BusManagementController::class, 'restore'])
            ->name('admin.buses.restore');

        Route::delete('/buses/{busId}/force-delete', [BusManagementController::class, 'forceDelete'])
            ->name('admin.buses.forceDelete');

        Route::get('/routes', [RouteManagementController::class, 'index'])
            ->name('admin.routes.index');

        Route::get('/routes/create', [RouteManagementController::class, 'create'])
            ->name('admin.routes.create');

        Route::post('/routes', [RouteManagementController::class, 'store'])
            ->name('admin.routes.store');

        Route::get('/routes/{route}/edit', [RouteManagementController::class, 'edit'])
            ->name('admin.routes.edit');

        Route::put('/routes/{route}', [RouteManagementController::class, 'update'])
            ->name('admin.routes.update');

        Route::delete('/routes/{route}', [RouteManagementController::class, 'destroy'])
            ->name('admin.routes.destroy');

        Route::post('/routes/{routeId}/restore', [RouteManagementController::class, 'restore'])
            ->name('admin.routes.restore');

        Route::delete('/routes/{routeId}/force-delete', [RouteManagementController::class, 'forceDelete'])
            ->name('admin.routes.forceDelete');

        Route::get('/schedules', [ScheduleManagementController::class, 'index'])
            ->name('admin.schedules.index');

        Route::get('/schedules/create', [ScheduleManagementController::class, 'create'])
            ->name('admin.schedules.create');

        Route::post('/schedules', [ScheduleManagementController::class, 'store'])
            ->name('admin.schedules.store');

        Route::get('/schedules/{schedule}/edit', [ScheduleManagementController::class, 'edit'])
            ->name('admin.schedules.edit');

        Route::put('/schedules/{schedule}', [ScheduleManagementController::class, 'update'])
            ->name('admin.schedules.update');

        Route::delete('/schedules/{schedule}', [ScheduleManagementController::class, 'destroy'])
            ->name('admin.schedules.destroy');

        Route::post('/schedules/{scheduleId}/restore', [ScheduleManagementController::class, 'restore'])
            ->name('admin.schedules.restore');

        Route::delete('/schedules/{scheduleId}/force-delete', [ScheduleManagementController::class, 'forceDelete'])
            ->name('admin.schedules.forceDelete');

        Route::get('/pickup-points', [PickupPointManagementController::class, 'index'])
            ->name('admin.pickup-points.index');

        Route::get('/pickup-points/create', [PickupPointManagementController::class, 'create'])
            ->name('admin.pickup-points.create');

        Route::post('/pickup-points', [PickupPointManagementController::class, 'store'])
            ->name('admin.pickup-points.store');

        Route::get('/pickup-points/{pickupPoint}/edit', [PickupPointManagementController::class, 'edit'])
            ->name('admin.pickup-points.edit');

        Route::put('/pickup-points/{pickupPoint}', [PickupPointManagementController::class, 'update'])
            ->name('admin.pickup-points.update');

        Route::delete('/pickup-points/{pickupPoint}', [PickupPointManagementController::class, 'destroy'])
            ->name('admin.pickup-points.destroy');

        Route::post('/pickup-points/{pickupPointId}/restore', [PickupPointManagementController::class, 'restore'])
            ->name('admin.pickup-points.restore');

        Route::delete('/pickup-points/{pickupPointId}/force-delete', [PickupPointManagementController::class, 'forceDelete'])
            ->name('admin.pickup-points.forceDelete');

        Route::get('/announcements', [AnnouncementManagementController::class, 'index'])
            ->name('admin.announcements.index');

        Route::post('/announcements', [AnnouncementManagementController::class, 'store'])
            ->name('admin.announcements.store');

        Route::get('/announcements/{announcement}/edit', [AnnouncementManagementController::class, 'edit'])
            ->name('admin.announcements.edit');

        Route::put('/announcements/{announcement}', [AnnouncementManagementController::class, 'update'])
            ->name('admin.announcements.update');

        Route::delete('/announcements/{announcement}', [AnnouncementManagementController::class, 'destroy'])
            ->name('admin.announcements.destroy');

        Route::post('/announcements/{announcementId}/restore', [AnnouncementManagementController::class, 'restore'])
            ->name('admin.announcements.restore');

        Route::delete('/announcements/{announcementId}/force-delete', [AnnouncementManagementController::class, 'forceDelete'])
            ->name('admin.announcements.forceDelete');

        Route::get('/audit-logs', [AuditLogController::class, 'index'])
            ->name('admin.audit-logs.index');

        Route::get('/audit-logs/print', [AuditLogController::class, 'print'])
            ->name('admin.audit-logs.print');

        Route::get('/analytics', [AdminAnalyticsController::class, 'index'])
            ->name('admin.analytics.index');

        Route::get('/analytics/print', [AdminAnalyticsController::class, 'print'])
            ->name('admin.analytics.print');

        Route::get('/overspeed', [AdminOverspeedController::class, 'index'])
            ->name('admin.overspeed.index');

        Route::put('/overspeed/speed-limit', [AdminOverspeedController::class, 'updateSpeedLimit'])
            ->name('admin.overspeed.speed-limit.update');

        Route::get('/live-monitoring', [AdminLiveMonitoringController::class, 'index'])
            ->name('admin.live-monitoring.index');

        Route::get('/student-feedback', [StudentFeedbackManagementController::class, 'index'])
            ->name('admin.feedback.index');

        Route::put('/student-feedback/{id}/status', [StudentFeedbackManagementController::class, 'updateStatus'])
            ->name('admin.feedback.updateStatus');

        Route::delete('/student-feedback/{id}', [StudentFeedbackManagementController::class, 'destroy'])
            ->name('admin.feedback.delete');

        Route::post('/student-feedback/{id}/restore', [StudentFeedbackManagementController::class, 'restore'])
            ->name('admin.feedback.restore');

        Route::delete('/student-feedback/{id}/force-delete', [StudentFeedbackManagementController::class, 'forceDelete'])
            ->name('admin.feedback.forceDelete');

        Route::get('/trip-history', [AdminTripHistoryController::class, 'index'])
            ->name('admin.trip-history.index');

        Route::get('/trip-history/print', [AdminTripHistoryController::class, 'print'])
            ->name('admin.trip-history.print');

        Route::get('/trip-history/daily/{date}', [AdminTripHistoryController::class, 'daily'])
            ->where('date', '\\d{4}-\\d{2}-\\d{2}')
            ->name('admin.trip-history.daily');

        Route::get('/trip-history/{id}', [AdminTripHistoryController::class, 'show'])
            ->name('admin.trip-history.show');
                
    });

    Route::middleware(['role:student'])->group(function () {
        Route::get('/student/dashboard', [StudentDashboardController::class, 'index'])
            ->name('student.dashboard');

        Route::get('/student/registration/edit', [StudentRegistrationController::class, 'edit'])
            ->name('student.registration.edit');

        Route::put('/student/registration/update', [StudentRegistrationController::class, 'update'])
            ->name('student.registration.update');

        Route::post('/student/waiting-states', [StudentWaitingStateController::class, 'store'])
            ->name('student.waiting-states.store');

        Route::post('/student/waiting-states/clear', [StudentWaitingStateController::class, 'clear'])
            ->name('student.waiting-states.clear');

        Route::get('/student/waiting-states/status', [StudentDashboardController::class, 'waitingStateStatus'])
            ->name('student.waiting-states.status');

        Route::get('/student/waiting-states/{studentWaitingState}/messages', [WaitingStateMessageController::class, 'index'])
            ->name('student.waiting-states.messages.index');
        Route::post('/student/waiting-states/{studentWaitingState}/messages', [WaitingStateMessageController::class, 'store'])
            ->middleware('throttle:waiting-state-messages')
            ->name('student.waiting-states.messages.store');

        Route::get('/student/qr', [StudentQrController::class, 'index'])
            ->name('student.qr.index');

        Route::post('/student/qr/refresh', [StudentQrController::class, 'refresh'])
            ->name('student.qr.refresh');

        Route::post('/student/qr/reusable', [StudentQrController::class, 'generateReusable'])
            ->name('student.qr.reusable.generate');

        Route::post('/student/qr/reusable/replace', [StudentQrController::class, 'replaceReusable'])
            ->name('student.qr.reusable.replace');

        Route::get('/student/feedback', [StudentFeedbackController::class, 'show'])
            ->name('student.feedback.index');

        Route::post('/student/feedback', [StudentFeedbackController::class, 'store'])
            ->name('student.feedback.store');

        Route::post('/student/feedback/{feedback}/dismiss', [StudentDashboardController::class, 'dismissFeedback'])
            ->name('student.feedback.dismiss');
    });

    Route::middleware(['role:parent'])->group(function () {
        Route::get('/parent/dashboard', [ParentDashboardController::class, 'index'])
            ->name('parent.dashboard');

        Route::get('/parent/waiting-state/status', [ParentDashboardController::class, 'waitingStateStatus'])
            ->name('parent.waiting-state.status');

        Route::get('/parent/registration/edit', [ParentRegistrationController::class, 'edit'])
            ->name('parent.registration.edit');

        Route::put('/parent/registration/update', [ParentRegistrationController::class, 'update'])
            ->name('parent.registration.update');
    });

    Route::middleware(['role:driver'])->group(function () {
        Route::get('/driver/dashboard', [DriverDashboardController::class, 'index'])
            ->name('driver.dashboard');

        Route::post('/driver/waiting-states/{studentWaitingState}/respond', [DriverWaitingStateController::class, 'respond'])
            ->name('driver.waiting-states.respond');

        Route::post('/driver/waiting-states/{studentWaitingState}/done', [DriverWaitingStateController::class, 'markDone'])
            ->name('driver.waiting-states.done');

        Route::get('/driver/waiting-states/{studentWaitingState}/messages', [WaitingStateMessageController::class, 'index'])
            ->name('driver.waiting-states.messages.index');
        Route::post('/driver/waiting-states/{studentWaitingState}/messages', [WaitingStateMessageController::class, 'store'])
            ->middleware('throttle:waiting-state-messages')
            ->name('driver.waiting-states.messages.store');

        Route::post('/driver/boarding-logs/preview', [DriverBoardingController::class, 'preview'])
            ->name('driver.boarding.preview');

        Route::post('/driver/boarding-logs', [DriverBoardingController::class, 'store'])
            ->name('driver.boarding.store');

        Route::get('/driver/boarding-history', [DriverBoardingHistoryController::class, 'index'])
            ->name('driver.boarding-history.index');

        Route::post('/driver/qr-validation/preview', [DriverQrValidationController::class, 'preview'])
            ->name('driver.qr.validate.preview');

        Route::post('/driver/qr-validation', [DriverQrValidationController::class, 'store'])
            ->name('driver.qr.validate.store');

        Route::post('/driver/trips/start', [DriverTripController::class, 'start'])
            ->name('driver.trips.start');

        Route::post('/driver/trips/depart-for-barangay-route', [DriverTripController::class, 'departForBarangayRoute'])
            ->name('driver.trips.depart-for-barangay-route');

        Route::post('/driver/trips/depart-for-school', [DriverTripController::class, 'departForSchool'])
            ->name('driver.trips.depart-for-school');

        Route::post('/driver/trips/end', [DriverTripController::class, 'end'])
            ->name('driver.trips.end');

        Route::post('/driver/location/update', [DriverLocationController::class, 'update'])
            ->name('driver.location.update');

        Route::get('/driver/pickup-point-summaries', [DriverDashboardController::class, 'pickupPointSummaries'])
            ->name('driver.pickup-point-summaries');

        Route::get('/driver/waiting-state-snapshot', [DriverDashboardController::class, 'waitingStateSnapshot'])
           ->name('driver.waiting-state-snapshot');
    });

    Route::get('/general/dashboard', [DashboardController::class, 'generalDashboard'])
         ->name('general.dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])
         ->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])
         ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');
    Route::post('/firebase/custom-token', [FirebaseTokenController::class, 'issue'])
        ->name('firebase.custom-token');

    Route::post('/fcm/token', [FcmTokenController::class, 'store'])
        ->name('fcm.token.store');

    Route::delete('/fcm/token', [FcmTokenController::class, 'destroy'])
        ->name('fcm.token.destroy');
});

require __DIR__.'/auth.php';
