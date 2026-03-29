<?php

use App\Http\Controllers\Admin\ParentManagementController;
use App\Http\Controllers\Admin\StudentManagementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ParentDashboardController;
use App\Http\Controllers\ParentRegistrationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StudentDashboardController;
use App\Http\Controllers\StudentRegistrationController;
use App\Http\Controllers\SuperAdmin\BarangayAdminManagementController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FileAccessController;
use App\Http\Controllers\Admin\DriverManagementController;
use App\Http\Controllers\DriverDashboardController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/student/register', [StudentRegistrationController::class, 'create'])
    ->name('student.register.create');

Route::post('/student/register', [StudentRegistrationController::class, 'store'])
    ->name('student.register.store');

Route::get('/parent/register', [ParentRegistrationController::class, 'create'])
    ->name('parent.register.create');

Route::post('/parent/register', [ParentRegistrationController::class, 'store'])
    ->name('parent.register.store');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'redirect'])->name('dashboard');

    Route::get('/files/student-id/{student}', [FileAccessController::class, 'studentId'])
        ->name('files.student-id');

    Route::get('/files/parent-proof/{parent}', [FileAccessController::class, 'parentProof'])
        ->name('files.parent-proof');

    Route::middleware(['role:super_admin'])->prefix('superadmin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'superAdminDashboard'])
            ->name('superadmin.dashboard');

        Route::get('/management', [BarangayAdminManagementController::class, 'index'])
            ->name('superadmin.management');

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

        Route::post('/students/{student}/approve', [StudentManagementController::class, 'approve'])
            ->name('admin.students.approve');

        Route::post('/students/{student}/reject', [StudentManagementController::class, 'reject'])
            ->name('admin.students.reject');

        Route::get('/parents', [ParentManagementController::class, 'index'])
            ->name('admin.parents.index');

        Route::post('/parents/{parent}/approve', [ParentManagementController::class, 'approve'])
            ->name('admin.parents.approve');

        Route::post('/parents/{parent}/reject', [ParentManagementController::class, 'reject'])
            ->name('admin.parents.reject');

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

        Route::delete('/drivers/{driver}', [DriverManagementController::class, 'destroy'])
            ->name('admin.drivers.destroy');

        Route::post('/drivers/{driverId}/restore', [DriverManagementController::class, 'restore'])
            ->name('admin.drivers.restore');

        Route::delete('/drivers/{driverId}/force-delete', [DriverManagementController::class, 'forceDelete'])
           ->name('admin.drivers.forceDelete');
    });

    Route::middleware(['role:student'])->group(function () {
        Route::get('/student/dashboard', [StudentDashboardController::class, 'index'])
            ->name('student.dashboard');

        Route::get('/student/registration/edit', [StudentRegistrationController::class, 'edit'])
            ->name('student.registration.edit');

        Route::put('/student/registration/update', [StudentRegistrationController::class, 'update'])
            ->name('student.registration.update');
    });

    Route::middleware(['role:parent'])->group(function () {
        Route::get('/parent/dashboard', [ParentDashboardController::class, 'index'])
            ->name('parent.dashboard');

        Route::get('/parent/registration/edit', [ParentRegistrationController::class, 'edit'])
            ->name('parent.registration.edit');

        Route::put('/parent/registration/update', [ParentRegistrationController::class, 'update'])
            ->name('parent.registration.update');
    });

    Route::middleware(['role:driver'])->group(function () {
    Route::get('/driver/dashboard', [DriverDashboardController::class, 'index'])
        ->name('driver.dashboard');
    });

    Route::get('/general/dashboard', [DashboardController::class, 'generalDashboard'])
        ->name('general.dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';