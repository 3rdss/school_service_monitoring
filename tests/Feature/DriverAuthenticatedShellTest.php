<?php

use App\Models\Barangay;
use App\Models\Driver;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('uses the driver role shell on dashboard profile notifications and authenticated privacy', function () {
    $company = Barangay::create([
        'name' => 'Driver Shell Company',
        'code' => 'DSC-'.fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);
    $user = User::factory()->create([
        'name' => 'Driver Shell User',
        'role' => 'driver',
        'barangay_id' => $company->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
        'privacy_terms_accepted_at' => now(),
        'privacy_terms_version' => config('privacy.terms_version'),
    ]);
    Driver::create([
        'user_id' => $user->id,
        'barangay_id' => $company->id,
        'full_name' => 'Driver Shell User',
        'email' => $user->email,
        'contact_number' => '09170000000',
        'license_number' => 'DSL-'.fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);

    foreach ([
        route('driver.dashboard') => 'Driver Dashboard',
        route('driver.boarding-history.index') => 'Boarding History',
        route('profile.edit') => 'Profile',
        route('notifications.index') => 'Notifications',
        route('privacy.agreement') => 'Privacy',
    ] as $url => $pageLabel) {
        $this->actingAs($user)
            ->get($url)
            ->assertOk()
            ->assertSee('School Service Monitoring')
            ->assertSee($pageLabel)
            ->assertSee('aria-label="Open driver menu"', false)
            ->assertSee('aria-label="Open notifications"', false)
            ->assertSee('aria-label="Open profile"', false)
            ->assertSee('Schedules &amp; Announcements', false)
            ->assertSee('href="'.route('privacy.agreement').'"', false)
            ->assertSee('data-submit-guard="true"', false);
    }
});
