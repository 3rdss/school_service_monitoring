<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('initializes the existing notification capability exactly once on authenticated role Privacy pages', function (string $role, string $menuLabel) {
    $user = User::factory()->create([
        'role' => $role,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
        'privacy_terms_accepted_at' => now(),
        'privacy_terms_version' => config('privacy.terms_version'),
    ]);

    $response = $this->actingAs($user)
        ->get(route('privacy.agreement'))
        ->assertOk()
        ->assertSee($menuLabel, false)
        ->assertSee('href="'.route('notifications.index').'"', false)
        ->assertSee('href="'.route('profile.edit').'"', false)
        ->assertSee('method="POST" action="'.route('logout').'"', false);

    $html = $response->getContent();

    expect(substr_count($html, '<template id="toast-template">'))->toBe(1)
        ->and(substr_count($html, 'const app = initializeApp(firebaseConfig);'))->toBe(1)
        ->and(substr_count($html, 'onMessage(messaging, function (payload)'))->toBe(1)
        ->and(substr_count($html, '/firebase-messaging-sw.js'))->toBe(1);
})->with([
    ['student', 'aria-label="Open student menu"'],
    ['parent', 'aria-label="Open parent menu"'],
    ['driver', 'aria-label="Open driver menu"'],
    ['admin', 'aria-label="Open Company Admin menu"'],
    ['super_admin', 'aria-label="Open super admin menu"'],
]);

it('keeps guest and mobile-source Privacy outside the authenticated role shell and notification initializer', function () {
    $this->get(route('privacy.agreement'))
        ->assertOk()
        ->assertDontSee('aria-label="Open notifications"', false)
        ->assertDontSee('<template id="toast-template">', false)
        ->assertDontSee('const app = initializeApp(firebaseConfig);', false);

    $user = User::factory()->create([
        'role' => 'student',
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->get(route('privacy.agreement', ['source' => 'mobile']))
        ->assertOk()
        ->assertDontSee('aria-label="Open student menu"', false)
        ->assertDontSee('aria-label="Open notifications"', false)
        ->assertDontSee('<template id="toast-template">', false)
        ->assertDontSee('const app = initializeApp(firebaseConfig);', false);
});

it('keeps notification initialization out of role navigation partials and exactly once in each page owner', function () {
    foreach ([
        'student/partials/navigation.blade.php',
        'parent/partials/navigation.blade.php',
        'driver/partials/navigation.blade.php',
        'admin/partials/navigation.blade.php',
        'superadmin/partials/navigation.blade.php',
    ] as $relativePath) {
        $navigation = file_get_contents(resource_path('views/'.$relativePath));

        expect($navigation)
            ->not->toContain("partials.toast-notifications")
            ->not->toContain("partials.fcm-init")
            ->not->toContain('initializeApp(firebaseConfig)')
            ->not->toContain('onMessage(messaging');
    }

    $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));
    expect(substr_count($layout, "@include('partials.toast-notifications')"))->toBe(1)
        ->and(substr_count($layout, "@include('partials.fcm-init')"))->toBe(1);

    foreach ([
        'student/dashboard.blade.php',
        'student/qr/index.blade.php',
        'student/feedback/index.blade.php',
        'notifications/index.blade.php',
        'profile/edit.blade.php',
        'superadmin/barangay-summary.blade.php',
        'superadmin/contact-requests/index.blade.php',
        'superadmin/contact-requests/archived.blade.php',
        'superadmin/edit-barangay.blade.php',
        'superadmin/edit-admin.blade.php',
    ] as $relativePath) {
        $view = file_get_contents(resource_path('views/'.$relativePath));

        expect(substr_count($view, "@include('partials.toast-notifications')"))->toBe(1)
            ->and(substr_count($view, "@include('partials.fcm-init')"))->toBe(1);
    }
});
