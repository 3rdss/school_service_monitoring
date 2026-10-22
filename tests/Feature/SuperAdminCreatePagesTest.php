<?php

use App\Models\Barangay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('links the dedicated create pages from every Super Admin menu and marks the active one', function () {
    $owner = createPagesOwner();
    $company = Barangay::create(['name' => 'Menu Company', 'is_active' => true]);
    $admin = User::factory()->create(['role' => 'admin', 'barangay_id' => $company->id]);
    $companyCreate = 'href="' . route('superadmin.management.companies.create') . '" class="owner-menu-link owner-menu-sublink';
    $adminCreate = 'href="' . route('superadmin.management.admins.create') . '" class="owner-menu-link owner-menu-sublink';

    foreach ([
        route('superadmin.dashboard'),
        route('superadmin.management.companies'),
        route('superadmin.management.archives'),
        route('superadmin.barangays.edit', $company),
        route('superadmin.admins.edit', $admin),
        route('profile.edit'),
    ] as $page) {
        $this->actingAs($owner)->get($page)
            ->assertOk()
            ->assertSee($companyCreate, false)
            ->assertSee($adminCreate, false)
            ->assertSee('Register Company')
            ->assertSee('Create Company Admin');
    }

    $this->actingAs($owner)->get(route('superadmin.management.companies.create'))
        ->assertOk()
        ->assertSee($companyCreate . ' section-active', false)
        ->assertSee('<h1 class="display-6 fw-bold mb-3">Register Company</h1>', false);

    $this->actingAs($owner)->get(route('superadmin.management.admins.create'))
        ->assertOk()
        ->assertSee($adminCreate . ' section-active', false)
        ->assertSee('<h1 class="display-6 fw-bold mb-3">Create Company Admin</h1>', false);
});

it('returns a failed Company create to its own page without leaking the contact error into the admin form', function () {
    $owner = createPagesOwner();

    $this->actingAs($owner)
        ->from(route('superadmin.management.companies.create'))
        ->post(route('superadmin.barangays.store'), ['name' => 'Incomplete Company', 'contact_number' => ''])
        ->assertRedirect(route('superadmin.management.companies.create'))
        ->assertSessionHasErrors(['contact_number' => 'Enter the Company contact number.']);

    $this->actingAs($owner)
        ->get(route('superadmin.management.companies.create'))
        ->assertSee('Enter the Company contact number.')
        ->assertSee('value="Incomplete Company"', false);

    // The Company Admin form now lives on another page, so the shared field name can no longer collide.
    $this->actingAs($owner)
        ->get(route('superadmin.management.admins.create'))
        ->assertOk()
        ->assertDontSee('Enter the Company contact number.')
        ->assertDontSee('id="companyCreateForm"', false);
});

it('loads only the data each management page needs', function () {
    $owner = createPagesOwner();
    Barangay::create(['name' => 'Active Choice Company', 'is_active' => true]);
    Barangay::create(['name' => 'Inactive Choice Company', 'is_active' => false]);

    $this->actingAs($owner)->get(route('superadmin.management.admins.create'))
        ->assertOk()
        ->assertSee('Active Choice Company')
        ->assertDontSee('Inactive Choice Company');

    $this->actingAs($owner)->get(route('superadmin.management.companies'))
        ->assertOk()
        ->assertSee('Active Choice Company')
        ->assertSee('Inactive Choice Company')
        ->assertDontSee('name="psgc_region_code"', false);
});

function createPagesOwner(): User
{
    return User::factory()->create([
        'role' => 'super_admin',
        'is_active' => true,
        'is_approved' => true,
        'approval_status' => 'approved',
        'privacy_terms_accepted_at' => now(),
        'privacy_terms_version' => config('privacy.terms_version'),
    ]);
}
