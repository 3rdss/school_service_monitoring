<?php

use App\Mail\CompanyAdminCreatedMail;
use App\Mail\ParentStatusMail;
use App\Mail\StudentStatusMail;
use App\Models\ParentModel;
use App\Models\Student;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

beforeEach(function (): void {
    Mail::fake();
    config()->set('app.url', 'https://test-environment.example');
    config()->set('mail.logo_url', null);
    URL::forceRootUrl('https://test-environment.example');
    URL::forceScheme('https');
});

it('renders Company Admin Student and Parent messages through the shared email presentation', function () {
    $student = new Student(['full_name' => 'Student Recipient']);
    $parent = new ParentModel(['full_name' => 'Parent Recipient']);
    $signInUrl = route('login');

    $messages = [
        (new CompanyAdminCreatedMail('Company Administrator', 'Example Company', $signInUrl))->render(),
        (new StudentStatusMail($student, 'approved'))->render(),
        (new ParentStatusMail($parent, 'reactivated'))->render(),
    ];

    foreach ($messages as $index => $html) {
        expect($html)
            ->toContain('class="email-card"')
            ->toContain('class="email-header"')
            ->toContain('class="email-btn"')
            ->toContain($index === 0 ? '>Log In</a>' : '>Log In to Your Account</a>')
            ->toContain('If the Log In button does not open, copy and paste this address into your browser')
            ->toContain($signInUrl)
            ->toContain('src="https://test-environment.example/images/school-service-monitoring-logo-web.png"')
            ->toContain('alt="School Service Monitoring Logo"')
            ->toContain('class="email-header-title">School Service Monitoring</p>')
            ->toContain('max-width:580px')
            ->toContain('@media only screen and (max-width: 600px)');
    }
});

it('allows one public HTTPS email logo override without changing environment-specific action URLs', function () {
    config()->set('mail.logo_url', 'https://static-assets.example/current-school-service-logo.png');

    $html = (new CompanyAdminCreatedMail(
        recipientName: 'Company Administrator',
        companyName: 'Example Company',
        signInUrl: route('login'),
    ))->render();

    expect($html)
        ->toContain('src="https://static-assets.example/current-school-service-logo.png"')
        ->toContain('href="https://test-environment.example/login"')
        ->not->toContain('href="https://schoolservicemonitoring.site/login"');
});

it('keeps every audited email template on the shared email layout', function () {
    foreach ([
        resource_path('views/emails/company-admin-created.blade.php'),
        resource_path('views/emails/student-status.blade.php'),
        resource_path('views/emails/parent-status.blade.php'),
    ] as $template) {
        expect(file_get_contents($template))->toContain("@extends('layouts.email')");
    }
});
