<?php

use App\Models\Barangay;
use App\Models\Driver;
use App\Models\ParentModel;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('mirrors every Super Admin drawer in one icon rail', function () {
    $user = navigationRailUser('super_admin');

    foreach ([
        route('superadmin.dashboard') => '#ownerMobileMenu',
        route('superadmin.management.companies') => '#ownerManagementMobileMenu',
        route('superadmin.contact-requests.index') => '#ownerEditMenu',
        route('profile.edit') => '#ownerEditMenu',
    ] as $url => $menu) {
        assertNavigationRailMirrorsMenu($this->actingAs($user)->get($url)->assertOk()->getContent(), $menu, 'Super Admin quick navigation');
    }
});

it('mirrors every Company Admin drawer in one icon rail', function () {
    $user = navigationRailUser('admin', navigationRailCompany());

    foreach ([
        route('admin.dashboard') => '#adminMobileMenu',
        route('admin.students.index') => '#adminMobileMenu',
        route('notifications.index') => '#companyAdminRoleMenu',
    ] as $url => $menu) {
        assertNavigationRailMirrorsMenu($this->actingAs($user)->get($url)->assertOk()->getContent(), $menu, 'Company Admin quick navigation');
    }
});

it('mirrors the Student drawer in one icon rail', function () {
    $company = navigationRailCompany();
    $user = navigationRailUser('student', $company);
    Student::create([
        'user_id' => $user->id,
        'barangay_id' => $company->id,
        'student_id_number' => 'NR-'.fake()->unique()->numberBetween(10000, 99999),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Navigation Rail Student',
        'email' => $user->email,
        'contact_number' => '09171111112',
        'student_id_photo' => 'private/student-id.jpg',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    foreach ([route('student.dashboard'), route('student.feedback.index'), route('student.qr.index')] as $url) {
        assertNavigationRailMirrorsMenu($this->actingAs($user)->get($url)->assertOk()->getContent(), '#studentDashboardMobileMenu', 'Student quick navigation');
    }
});

it('mirrors every Parent drawer in one icon rail', function () {
    $company = navigationRailCompany();
    $user = navigationRailUser('parent', $company);
    ParentModel::create([
        'user_id' => $user->id,
        'barangay_id' => $company->id,
        'full_name' => 'Navigation Rail Parent',
        'email' => $user->email,
        'contact_number' => '09170000002',
        'student_id_number' => '2099999998',
        'relationship' => 'Guardian',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    foreach ([
        route('parent.dashboard') => '#parentDashboardMobileMenu',
        route('profile.edit') => '#parentRoleMenu',
    ] as $url => $menu) {
        assertNavigationRailMirrorsMenu($this->actingAs($user)->get($url)->assertOk()->getContent(), $menu, 'Parent quick navigation');
    }
});

it('mirrors every Driver drawer in one icon rail', function () {
    $company = navigationRailCompany();
    $user = navigationRailUser('driver', $company);
    Driver::create([
        'user_id' => $user->id,
        'barangay_id' => $company->id,
        'full_name' => 'Navigation Rail Driver',
        'email' => $user->email,
        'contact_number' => '09170000003',
        'license_number' => 'NRL-'.fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);

    foreach ([
        route('driver.dashboard') => '#driverMobileSidebar',
        route('driver.boarding-history.index') => '#driverRoleMenu',
    ] as $url => $menu) {
        assertNavigationRailMirrorsMenu($this->actingAs($user)->get($url)->assertOk()->getContent(), $menu, 'Driver quick navigation');
    }
});

it('keeps the Driver QR Scanner and Non-QR Fallback items on pages outside the dashboard', function () {
    $company = navigationRailCompany();
    $user = navigationRailUser('driver', $company);
    Driver::create([
        'user_id' => $user->id,
        'barangay_id' => $company->id,
        'full_name' => 'Navigation Rail Driver',
        'email' => $user->email,
        'contact_number' => '09170000004',
        'license_number' => 'NRL-'.fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);
    $dashboardUrl = route('driver.dashboard');

    foreach ([route('driver.boarding-history.index'), route('notifications.index'), route('profile.edit'), route('privacy.agreement')] as $url) {
        $this->actingAs($user)->get($url)->assertOk()->assertSeeInOrder([
            'id="driverRoleMenu"',
            '>Waiting Requests</a>',
            'href="'.$dashboardUrl.'#driverQrPanel" class="driver-role-link">QR Scanner</a>',
            'href="'.$dashboardUrl.'#driverNonQrBoardingPanel" class="driver-role-link">Non-QR Fallback</a>',
            '>Boarding History</a>',
        ], false);
    }

    $this->actingAs($user)->get($dashboardUrl)->assertOk()
        ->assertSee('id="driverQrPanel"', false)
        ->assertSee('id="driverNonQrBoardingPanel"', false);
});

it('does not add the icon rail to guest pages', function () {
    $this->get(route('login'))->assertOk()->assertDontSee('data-role-nav-rail', false);
});

function navigationRailCompany(): Barangay
{
    return Barangay::create([
        'name' => 'Navigation Rail Company '.fake()->unique()->numberBetween(1000, 9999),
        'code' => 'NRC-'.fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);
}

function navigationRailUser(string $role, ?Barangay $company = null): User
{
    return User::factory()->create([
        'role' => $role,
        'barangay_id' => $company?->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
        'privacy_terms_accepted_at' => now(),
        'privacy_terms_version' => config('privacy.terms_version'),
    ]);
}

function assertNavigationRailMirrorsMenu(string $html, string $menu, string $label): void
{
    // The rail ships hidden and is filled in the browser, so phones and no-JS keep the drawer only.
    expect(substr_count($html, 'data-role-nav-rail '))->toBe(1)
        ->and($html)->toContain('data-role-nav-rail data-menu="'.$menu.'" aria-label="'.$label.'" hidden>')
        ->and(substr_count($html, 'window.buildRoleNavigationRail = function'))->toBe(1);

    $partial = file_get_contents(resource_path('views/partials/navigation-rail.blade.php'));
    preg_match_all("/^\s*'([a-z0-9-]+)':'</m", $partial, $iconNames);
    preg_match('/const labelIcons = \{(.*?)\};/s', $partial, $labelIconBlock);
    preg_match_all("/'([^']+)': '([a-z0-9-]+)'/", $labelIconBlock[1], $labelIconPairs, PREG_SET_ORDER);
    $labelIcons = collect($labelIconPairs)->mapWithKeys(fn (array $pair) => [$pair[1] => $pair[2]]);

    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
    libxml_clear_errors();
    $xpath = new DOMXPath($dom);
    $menuId = ltrim($menu, '#');
    $items = $xpath->query('//*[@id="'.$menuId.'"]//nav/a | //*[@id="'.$menuId.'"]//form[contains(@action, "logout")]//button[@type="submit"]');

    expect($items->length)->toBeGreaterThan(3);

    foreach ($items as $item) {
        foreach (iterator_to_array($xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " badge ")]', $item)) as $badge) {
            $badge->parentNode->removeChild($badge);
        }

        $itemLabel = mb_strtolower(trim(preg_replace('/\s+/', ' ', $item->textContent)));

        expect($labelIcons->has($itemLabel))->toBeTrue("No rail icon is mapped for \"{$itemLabel}\" in {$menu}.")
            ->and(in_array($labelIcons->get($itemLabel), $iconNames[1], true))->toBeTrue("Missing icon markup for \"{$itemLabel}\".");
    }
}
