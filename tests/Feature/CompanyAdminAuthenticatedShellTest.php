<?php

use App\Models\Barangay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('uses Company Admin navigation on shared authenticated pages', function () {
    $company = Barangay::create([
        'name' => 'Company Admin Shell Company',
        'code' => 'CAS-'.fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);
    $user = User::factory()->create([
        'name' => 'Company Admin Shell User',
        'role' => 'admin',
        'barangay_id' => $company->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
        'privacy_terms_accepted_at' => now(),
        'privacy_terms_version' => config('privacy.terms_version'),
    ]);

    foreach ([
        route('notifications.index') => 'Notifications',
        route('profile.edit') => 'Profile',
        route('privacy.agreement') => 'Privacy',
    ] as $url => $label) {
        $this->actingAs($user)
            ->get($url)
            ->assertOk()
            ->assertSee('School Service Monitoring')
            ->assertSee($label)
            ->assertSee('aria-label="Open Company Admin menu"', false)
            ->assertSee('aria-label="Open notifications"', false)
            ->assertSee('aria-label="Open profile"', false)
            ->assertSee('href="'.route('admin.live-monitoring.index').'"', false)
            ->assertSee('href="'.route('admin.audit-logs.index').'"', false)
            ->assertSee('data-submit-guard="true"', false);
    }
});
