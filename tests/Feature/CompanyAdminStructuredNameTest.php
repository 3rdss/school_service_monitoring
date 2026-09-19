<?php

use App\Models\Barangay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('creates a Company Admin with normalized structured and compatibility names', function () {
    $company = Barangay::create(['name' => 'Structured Admin Company', 'is_active' => true]);
    $owner = companyAdminOwner();

    $this->actingAs($owner)->post(route('superadmin.admins.store'), companyAdminPayload($company, [
        'first_name' => '  Ana-María ', 'middle_name' => ' C. ', 'last_name' => ' De la Cruz ', 'suffix' => ' Jr. ',
        'email' => ' ADMIN@EXAMPLE.TEST ', 'contact_number' => '0917 123 4567',
    ]))->assertRedirect(route('superadmin.management.admins'))->assertSessionHasNoErrors();

    $admin = User::where('email', 'admin@example.test')->firstOrFail();
    expect($admin->first_name)->toBe('Ana-María')->and($admin->middle_name)->toBe('C.')
        ->and($admin->last_name)->toBe('De la Cruz')->and($admin->suffix)->toBe('Jr.')
        ->and($admin->name)->toBe('Ana-María C. De la Cruz Jr.')
        ->and($admin->contact_number)->toBe('09171234567');
});

it('updates a legacy Company Admin only from entered structured fields', function () {
    $company = Barangay::create(['name' => 'Legacy Admin Company', 'is_active' => true]);
    $owner = companyAdminOwner();
    $admin = User::factory()->create(['role' => 'admin', 'barangay_id' => $company->id, 'name' => 'Legacy Unparsed Admin']);

    $this->actingAs($owner)->get(route('superadmin.admins.edit', $admin))
        ->assertOk()->assertSee('Current legacy name:')->assertSee('Legacy Unparsed Admin');

    $this->actingAs($owner)->put(route('superadmin.admins.update', $admin), companyAdminPayload($company, [
        'password' => null, 'password_confirmation' => null, 'is_active' => true,
    ]))->assertRedirect(route('superadmin.management.admins'))->assertSessionHasNoErrors();

    $admin = $admin->fresh();
    expect($admin->name)->toBe('Juan Santos Dela Cruz Jr.')
        ->and($admin->first_name)->toBe('Juan')->and($admin->last_name)->toBe('Dela Cruz');
});

it('shows responsive name fields and explicit duplicate email validation', function () {
    $company = Barangay::create(['name' => 'Admin Validation Company', 'is_active' => true]);
    $owner = companyAdminOwner();
    $existing = User::factory()->create([
        'email' => 'duplicate@example.test',
        'role' => 'admin',
        'barangay_id' => $company->id,
    ]);

    $this->actingAs($owner)->get(route('superadmin.management.admins'))->assertOk()
        ->assertSee('Personal Information')
        ->assertSee('Contact and Company Assignment')
        ->assertSee('Account and Security')
        ->assertSee('owner-table', false)
        ->assertSee(route('superadmin.management.companies'), false)
        ->assertSee(route('superadmin.management.archives'), false)
        ->assertSee('class="col-12" id="ownerBarangayAdminManagement"', false)
        ->assertSee('col-12 col-md-6 col-xl-4', false)
        ->assertSee('autocomplete="honorific-suffix"', false)
        ->assertSee('aria-label="Open super admin menu"', false)
        ->assertSee('aria-label="Super admin navigation"', false)
        ->assertDontSee('owner-desktop-sidebar-column', false)
        ->assertSee('aria-label="Open profile settings"', false)
        ->assertSee('href="'.route('profile.edit').'"', false)
        ->assertDontSee('id="ownerBarangayManagement"', false)
        ->assertDontSee('Archived Companies');

    $this->actingAs($owner)->get(route('superadmin.admins.edit', $existing))->assertOk()
        ->assertSee('Edit Company Admin')
        ->assertSee('Personal Information')
        ->assertSee('Contact and Company Assignment')
        ->assertSee('Account Status');

    $this->actingAs($owner)->post(route('superadmin.admins.store'), companyAdminPayload($company, [
        'email' => $existing->email,
    ]))->assertSessionHasErrors(['email']);
});

it('shows Company Administrators in formal surname order with legacy fallback', function () {
    $company = Barangay::create(['name' => 'Formal Name Company', 'is_active' => true]);
    $owner = companyAdminOwner();

    User::factory()->create([
        'role' => 'admin',
        'barangay_id' => $company->id,
        'name' => 'Zelda Alpha',
        'first_name' => 'Zelda',
        'middle_name' => null,
        'last_name' => 'Alpha',
        'suffix' => null,
    ]);
    User::factory()->create([
        'role' => 'admin',
        'barangay_id' => $company->id,
        'name' => 'Ana María McDonald-Santos Jr.',
        'first_name' => 'Ana María',
        'middle_name' => null,
        'last_name' => 'McDonald-Santos',
        'suffix' => 'Jr.',
    ]);
    User::factory()->create([
        'role' => 'admin',
        'barangay_id' => $company->id,
        'name' => 'Legacy Unparsed Administrator',
        'first_name' => null,
        'last_name' => null,
    ]);

    $this->actingAs($owner)
        ->get(route('superadmin.management.admins'))
        ->assertOk()
        ->assertSeeInOrder([
            'Alpha, Zelda',
            'McDonald-Santos, Ana María Jr.',
            'Legacy Unparsed Administrator',
        ]);
});

it('separates Super Admin management into focused authorized destinations', function () {
    $company = Barangay::create(['name' => 'Focused Company', 'is_active' => true]);
    $owner = companyAdminOwner();
    $admin = User::factory()->create([
        'role' => 'admin',
        'barangay_id' => $company->id,
        'name' => 'Focused Administrator',
    ]);

    $this->actingAs($owner)->get(route('superadmin.management'))
        ->assertRedirect(route('superadmin.management.companies'));

    $this->actingAs($owner)->get(route('superadmin.management.companies'))
        ->assertOk()
        ->assertSee('Create Company')
        ->assertSee('Focused Company')
        ->assertDontSee('Create Company Admin')
        ->assertDontSee('FCM Token Maintenance');

    $this->actingAs($owner)->get(route('superadmin.management.admins'))
        ->assertOk()
        ->assertSee('Create Company Admin')
        ->assertSee('Focused Administrator')
        ->assertDontSee('Archived Companies')
        ->assertDontSee('Route Path Maintenance');

    $company->delete();
    $admin->delete();

    $this->actingAs($owner)->get(route('superadmin.management.archives'))
        ->assertOk()
        ->assertSee('Archived Companies')
        ->assertSee('Archived Company Admins')
        ->assertSee('owner-empty-state', false)
        ->assertSee('Permanently Delete')
        ->assertDontSee('Create Company Admin');

    $this->actingAs($owner)->get(route('superadmin.management.maintenance'))
        ->assertOk()
        ->assertSee('FCM Token Maintenance')
        ->assertSee('Route Path Maintenance')
        ->assertDontSee('Archived Companies');

    $regularAdmin = User::factory()->create([
        'role' => 'admin',
        'barangay_id' => null,
        'is_active' => true,
        'is_approved' => true,
        'approval_status' => 'approved',
    ]);

    $this->actingAs($regularAdmin)->get(route('superadmin.management.companies'))->assertForbidden();
});

function companyAdminPayload(Barangay $company, array $overrides = []): array
{
    return array_merge([
        'first_name' => 'Juan', 'middle_name' => 'Santos', 'last_name' => 'Dela Cruz', 'suffix' => 'Jr.',
        'email' => 'company-admin@example.test', 'password' => 'StrongPass!234',
        'password_confirmation' => 'StrongPass!234', 'barangay_id' => $company->id,
        'contact_number' => '09171234567', 'is_active' => true,
    ], $overrides);
}

function companyAdminOwner(): User
{
    return User::factory()->create([
        'role' => 'super_admin', 'is_active' => true, 'is_approved' => true, 'approval_status' => 'approved',
    ]);
}
