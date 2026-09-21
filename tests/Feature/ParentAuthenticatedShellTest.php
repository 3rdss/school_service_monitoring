<?php

use App\Models\Barangay;
use App\Models\ParentModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('keeps readable parent navigation on dashboard and shared authenticated pages', function () {
    $company = Barangay::create([
        'name' => 'Parent Shell Company',
        'code' => 'PSC-'.fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);
    $user = User::factory()->create([
        'name' => 'Parent Shell User',
        'role' => 'parent',
        'barangay_id' => $company->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
        'privacy_terms_accepted_at' => now(),
        'privacy_terms_version' => config('privacy.terms_version'),
    ]);
    ParentModel::create([
        'user_id' => $user->id,
        'barangay_id' => $company->id,
        'full_name' => 'Parent Shell User',
        'email' => $user->email,
        'contact_number' => '09170000001',
        'student_id_number' => '2099999999',
        'relationship' => 'Guardian',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $this->actingAs($user)
        ->get(route('parent.dashboard'))
        ->assertOk()
        ->assertSee('School Service Monitoring')
        ->assertSee('aria-label="Open parent menu"', false)
        ->assertSee('aria-label="Open notifications"', false)
        ->assertSee('aria-label="Open profile"', false);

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
            ->assertSee('aria-label="Open parent menu"', false)
            ->assertSee('aria-label="Open notifications"', false)
            ->assertSee('aria-label="Open profile"', false)
            ->assertSee('data-submit-guard="true"', false);
    }
});
