<?php

test('person-name Blade consumers preserve submitted capitalization and use User display fallback', function () {
    $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));
    $studentDashboard = file_get_contents(resource_path('views/student/dashboard.blade.php'));
    $parentDashboard = file_get_contents(resource_path('views/parent/dashboard.blade.php'));
    $studentManagement = file_get_contents(resource_path('views/admin/students/index.blade.php'));
    $parentManagement = file_get_contents(resource_path('views/admin/parents/index.blade.php'));

    expect($layout)->toContain("auth()->user()->display_name")
        ->not->toContain("ucwords(strtolower(auth()->user()->name))")
        ->and($studentDashboard)->not->toContain('Str::title($student->full_name)')
        ->and($parentDashboard)->not->toContain('ucwords(strtolower($cleanName))')
        ->and($studentManagement)->not->toContain('Str::title($student->full_name)')
        ->and($parentManagement)->not->toContain('Str::title($parent->full_name)');
});

test('emails QR boarding and reports retain compatibility full names without changing historical storage', function () {
    $studentEmail = file_get_contents(resource_path('views/emails/student-status.blade.php'));
    $parentEmail = file_get_contents(resource_path('views/emails/parent-status.blade.php'));
    $auditReport = file_get_contents(resource_path('views/admin/audit-logs/print.blade.php'));
    $analyticsReport = file_get_contents(resource_path('views/admin/analytics/print.blade.php'));
    $boardingController = file_get_contents(app_path('Http/Controllers/Driver/DriverBoardingController.php'));
    $qrController = file_get_contents(app_path('Http/Controllers/Driver/DriverQrValidationController.php'));

    expect($studentEmail)->toContain('$student->full_name')
        ->and($parentEmail)->toContain('$parent->full_name')
        ->and($auditReport)->toContain('$admin->display_name')
        ->and($analyticsReport)->toContain('$admin->display_name')
        ->and($boardingController)->toContain("'student_name' => \$student->full_name")
        ->and($qrController)->toContain("'student_name' => \$student->full_name");
});
