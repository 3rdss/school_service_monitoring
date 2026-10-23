<?php

use App\Models\Barangay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Mail::fake();
});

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

    $this->actingAs($owner)->get(route('superadmin.management.admins.create'))->assertOk()
        ->assertSee('Personal Information')
        ->assertSee('Contact and Company Assignment')
        ->assertSee('Account and Security')
        ->assertDontSee('List of Company Admins')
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

it('shows Company Administrators newest first with their formal names and legacy fallback', function () {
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
        // Panel feedback: the most recently created Company Admin is listed first.
        ->assertSeeInOrder([
            'Legacy Unparsed Administrator',
            'McDonald-Santos, Ana María Jr.',
            'Alpha, Zelda',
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

    // List pages show only records plus a link to their dedicated create page.
    $this->actingAs($owner)->get(route('superadmin.management.companies'))
        ->assertOk()
        ->assertSee('Focused Company')
        ->assertSee('Register New Company')
        ->assertSee('href="'.route('superadmin.management.companies.create').'"', false)
        ->assertDontSee('id="companyCreateForm"', false)
        ->assertDontSee('id="companyAdminCreateForm"', false)
        ->assertDontSee('FCM Token Maintenance');

    $this->actingAs($owner)->get(route('superadmin.management.companies.create'))
        ->assertOk()
        ->assertSee('id="companyCreateForm"', false)
        ->assertSee('Back to Companies')
        ->assertDontSee('id="companyAdminCreateForm"', false)
        ->assertDontSee('Focused Company');

    $this->actingAs($owner)->get(route('superadmin.management.admins'))
        ->assertOk()
        ->assertSee('Focused Administrator')
        ->assertSee('href="'.route('superadmin.management.admins.create').'"', false)
        ->assertDontSee('id="companyAdminCreateForm"', false)
        ->assertDontSee('Archived Companies')
        ->assertDontSee('Route Path Maintenance');

    $this->actingAs($owner)->get(route('superadmin.management.admins.create'))
        ->assertOk()
        ->assertSee('id="companyAdminCreateForm"', false)
        ->assertSee('Back to Company Admins')
        ->assertDontSee('id="companyCreateForm"', false)
        ->assertDontSee('Focused Administrator');

    $company->delete();
    $admin->delete();

    $this->actingAs($owner)->get(route('superadmin.management.archives'))
        ->assertOk()
        ->assertSee('Archived Companies')
        ->assertSee('Archived Company Admins')
        ->assertSee('owner-empty-state', false)
        ->assertSee('Permanently Delete')
        ->assertDontSee('id="companyAdminCreateForm"', false);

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
    $this->actingAs($regularAdmin)->get(route('superadmin.management.companies.create'))->assertForbidden();
    $this->actingAs($regularAdmin)->get(route('superadmin.management.admins.create'))->assertForbidden();
});

it('renders a progressive Company Admin final-review modal without exposing password values', function () {
    $company = Barangay::create(['name' => 'Review Modal Company', 'is_active' => true]);
    $owner = companyAdminOwner();

    $response = $this->actingAs($owner)
        ->get(route('superadmin.management.admins.create'))
        ->assertOk()
        ->assertSee('id="companyAdminCreateForm"', false)
        ->assertSee('action="'.route('superadmin.admins.store').'"', false)
        ->assertSee('id="companyAdminCreateReviewModal"', false)
        ->assertSee('Final review')
        ->assertSee('Full Name')
        ->assertSee('Email')
        ->assertSee('Assigned Company')
        ->assertSee('Contact Number')
        ->assertSee('Back to Edit')
        ->assertSee('Confirm &amp; Create', false)
        ->assertSee('data-bs-dismiss="modal"', false)
        ->assertSee('form.checkValidity()', false)
        ->assertSee("var passwordPolicyMessage = 'Use 12 or more characters with uppercase, lowercase, a number, and a symbol.'", false)
        ->assertSee("var passwordMatchMessage = 'Passwords do not match.'", false)
        ->assertSee('validatePasswords(true)', false)
        ->assertSee('input.password-validation-control.is-invalid', false)
        ->assertSee("passwordHelp?.classList.toggle('d-none', passwordIsTooWeak)", false)
        ->assertSee("form.addEventListener('submit', function (event)", false)
        ->assertSee('event.defaultPrevented', false)
        ->assertSee('form.requestSubmit(createButton || undefined)', false)
        ->assertSee("form.dataset.reviewConfirmed = 'true'", false)
        ->assertSee('confirmationInProgress', false)
        ->assertSee('data-create-review-close', false)
        ->assertSee("modalElement.addEventListener('hide.bs.modal'", false)
        ->assertSee("closeButton?.setAttribute('disabled', 'disabled')", false);

    $html = $response->getContent();
    $modalStart = strpos($html, '<!-- company-admin-review:start -->');
    $modalEnd = strpos($html, '<!-- company-admin-review:end -->', $modalStart);
    $modalHtml = substr($html, $modalStart, $modalEnd - $modalStart);
    $scriptStart = strpos($html, 'function registerCreateReview');
    $scriptHtml = substr($html, $scriptStart);

    expect($modalStart)->not->toBeFalse()
        ->and($modalEnd)->not->toBeFalse()
        ->and($modalHtml)->not->toContain('password')
        ->and($modalHtml)->not->toContain('password_confirmation')
        ->and($scriptHtml)->not->toContain("normalizedValue('password')")
        ->and($scriptHtml)->not->toContain("normalizedValue('password_confirmation')")
        ->and($scriptHtml)->toContain("normalizedValue('first_name')")
        ->and($scriptHtml)->toContain("normalizedValue('email')")
        ->and($scriptHtml)->toContain("normalizedValue('contact_number')")
        ->and($scriptHtml)->toContain("elements.namedItem('barangay_id')");
});

it('keeps server validation and authorization authoritative for Company Admin creation', function () {
    $company = Barangay::create(['name' => 'Authoritative Validation Company', 'is_active' => true]);
    $owner = companyAdminOwner();
    User::factory()->create(['email' => 'already-used@example.test']);

    $this->actingAs($owner)
        ->post(route('superadmin.admins.store'), companyAdminPayload($company, [
            'email' => 'not-an-email',
        ]))
        ->assertSessionHasErrors(['email']);

    $this->actingAs($owner)
        ->post(route('superadmin.admins.store'), companyAdminPayload($company, [
            'email' => 'already-used@example.test',
        ]))
        ->assertSessionHasErrors(['email']);

    $regularAdmin = User::factory()->create([
        'role' => 'admin',
        'barangay_id' => $company->id,
        'is_active' => true,
        'is_approved' => true,
        'approval_status' => 'approved',
    ]);

    $this->actingAs($regularAdmin)
        ->post(route('superadmin.admins.store'), companyAdminPayload($company))
        ->assertForbidden();
});

it('renders shared confirmations for Company Admin archive and permanent deletion', function () {
    $company = Barangay::create(['name' => 'Admin Confirmation Company', 'is_active' => true]);
    $owner = companyAdminOwner();
    $activeAdmin = User::factory()->create([
        'role' => 'admin',
        'barangay_id' => $company->id,
        'name' => '<img src=x onerror=alert(1)>',
        'first_name' => '<img src=x onerror=alert(1)>',
        'last_name' => 'Administrator',
    ]);
    $archivedAdmin = User::factory()->create([
        'role' => 'admin',
        'barangay_id' => $company->id,
        'name' => 'Archived Administrator',
        'first_name' => 'Archived',
        'last_name' => 'Administrator',
    ]);
    $archivedAdmin->delete();

    $activeResponse = $this->actingAs($owner)->get(route('superadmin.management.admins'));
    $activeResponse
        ->assertOk()
        ->assertSee('action="'.route('superadmin.admins.destroy', $activeAdmin).'"', false)
        ->assertSee('name="_method" value="DELETE"', false)
        ->assertSee('Archive Company Admin?')
        ->assertSee('Existing access tokens are revoked after a successful archive.')
        ->assertSee('data-confirm-label="Archive Company Admin"', false)
        ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
        ->assertDontSee('onclick="return confirm(', false)
        ->assertDontSee('onsubmit="return confirm(', false);

    $archivedResponse = $this->actingAs($owner)->get(route('superadmin.management.archives'));
    $archivedResponse
        ->assertOk()
        ->assertSee('action="'.route('superadmin.admins.forceDelete', $archivedAdmin->id).'"', false)
        ->assertSee('Permanently delete Company Admin?')
        ->assertSee('This action cannot be undone.')
        ->assertSee('data-confirm-label="Delete Permanently"', false)
        ->assertSee('activeForm.requestSubmit(originalSubmit || undefined)', false)
        ->assertSee('confirmationInProgress', false)
        ->assertSee('record.textContent = recordName', false)
        ->assertDontSee('record.innerHTML', false)
        ->assertDontSee('onclick="return confirm(', false);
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
