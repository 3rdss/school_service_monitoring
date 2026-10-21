<?php

it('renders the public Welcome page with current user-facing routes and terminology', function () {
    $response = $this->get('/');

    $response
        ->assertStatus(200)
        ->assertSee('School Transport Service')
        ->assertSee('Company operations')
        ->assertSee('Company-managed routes')
        ->assertDontSee('Barangay School Transport Service')
        ->assertDontSee('barangay oversight')
        ->assertDontSee('Barangay-managed routes')
        ->assertSee('href="'.route('student.register.create').'"', false)
        ->assertSee('href="'.route('parent.register.create').'"', false)
        ->assertSee('href="'.route('login').'"', false)
        ->assertSee('href="'.route('privacy.agreement').'"', false)
        ->assertSee('Log In')
        ->assertDontSee('Sign In')
        ->assertSee('Get the Android App')
        ->assertSee('Download Android App')
        ->assertSee('/downloads/school-service-monitoring-v1.0.7.apk', false)
        ->assertDontSee('/downloads/school-service-monitoring-v1.0.6.apk', false)
        ->assertDontSee('/downloads/school-service-monitoring-v1.0.5.apk', false)
        ->assertDontSee('/downloads/school-service-monitoring-v1.0.4.apk', false)
        ->assertDontSee('/downloads/school-service-monitoring-1.0.3-build5.apk', false)
        ->assertSee('download the app only from this official website')
        ->assertDontSee('Pilot')
        ->assertDontSee('authorized mobile testing')
        ->assertSee('href="#android-app"', false)
        ->assertSee('images/android-app-download-v1.0.7-qr.svg', false)
        ->assertDontSee('images/android-app-download-v1.0.6-qr.svg', false)
        ->assertDontSee('images/android-pilot-download-qr.svg', false);
});

it('renders the Log In page with user-focused copy and established controls', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Secure Log In')
        ->assertSee('Log in to access your assigned dashboard')
        ->assertSee('Use your approved account to access the dashboard and transport tools assigned to your role.')
        ->assertDontSee('Sign in')
        ->assertDontSee('MySQL records stay as the official source of truth')
        ->assertSee('name="remember"', false)
        ->assertSee('data-password-toggle="password"', false)
        ->assertSee('href="'.route('password.request').'"', false)
        ->assertSee('href="'.url('/').'"', false)
        ->assertSee('href="'.route('privacy.agreement').'"', false)
        ->assertSee('data-submit-guard="true"', false)
        ->assertSee('data-submitting-text="Logging in..."', false);
});
