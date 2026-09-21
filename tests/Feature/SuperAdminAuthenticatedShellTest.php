<?php

use App\Models\Barangay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('uses the authorized Super Admin shell on shared authenticated pages', function () {
    $user = User::factory()->create([
        'role' => 'super_admin',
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
            ->assertSee('aria-label="Open super admin menu"', false)
            ->assertSee('aria-label="Open notifications"', false)
            ->assertSee('href="'.route('superadmin.management.companies').'"', false)
            ->assertSee('href="'.route('superadmin.management.admins').'"', false)
            ->assertSee('href="'.route('superadmin.management.archives').'"', false)
            ->assertSee('href="'.route('superadmin.management.maintenance').'"', false)
            ->assertSee('data-submit-guard="true"', false);
    }
});

it('uses the shared shell with correct active destinations on focused Super Admin pages', function () {
    $user = User::factory()->create([
        'role' => 'super_admin',
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
        'privacy_terms_accepted_at' => now(),
        'privacy_terms_version' => config('privacy.terms_version'),
    ]);
    $company = Barangay::create([
        'name' => 'Shared Shell Company',
        'code' => 'SSC-'.fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);

    foreach ([
        route('superadmin.barangays.summary', $company) => [route('superadmin.management.companies'), 'Company Summary'],
        route('superadmin.contact-requests.index') => [route('superadmin.contact-requests.index'), 'Contact Requests'],
        route('superadmin.contact-requests.archived') => [route('superadmin.contact-requests.archived'), 'Archived Contact Requests'],
    ] as $url => [$activeUrl, $pageLabel]) {
        $response = $this->actingAs($user)->get($url)->assertOk();
        $html = $response->getContent();

        $response
            ->assertSee($pageLabel)
            ->assertSee('aria-label="Open super admin menu"', false)
            ->assertSee('href="'.route('notifications.index').'"', false)
            ->assertSee('href="'.route('profile.edit').'"', false)
            ->assertSee('href="'.route('superadmin.contact-requests.archived').'"', false)
            ->assertSee('href="'.$activeUrl.'" class="owner-menu-link active"', false)
            ->assertSee('method="POST" action="'.route('logout').'"', false);

        expect(substr_count($html, '<template id="toast-template">'))->toBe(1)
            ->and(substr_count($html, 'const app = initializeApp(firebaseConfig);'))->toBe(1)
            ->and(substr_count($html, 'onMessage(messaging, function (payload)'))->toBe(1);
    }
});
