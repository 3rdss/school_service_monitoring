<?php

use App\Models\AuditLog;
use App\Models\Barangay;
use App\Models\PsgcDatasetVersion;
use App\Models\PsgcPlace;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('shows only active official barangays on public registration pages', function () {
    $official = testTenantBarangay('Official Barangay');
    $test = testTenantBarangay('Google Review Barangay', true, true);
    $inactive = testTenantBarangay('Inactive Barangay', false);

    $this->get(route('student.register.create'))
        ->assertOk()
        ->assertSee($official->name)
        ->assertDontSee($test->name)
        ->assertDontSee($inactive->name);

    $this->get(route('parent.register.create'))
        ->assertOk()
        ->assertSee($official->name)
        ->assertDontSee($test->name)
        ->assertDontSee($inactive->name);
});

it('rejects a forged public student registration for a test barangay', function () {
    Storage::fake('local');
    $test = testTenantBarangay('Google Review Barangay', true, true);

    $this->post(route('student.register.store'), [
        'barangay_id' => $test->id,
        'full_name' => 'Public Test Student',
        'email' => 'public-test-student@example.test',
        'password' => 'ValidPassword123!',
        'password_confirmation' => 'ValidPassword123!',
        'contact_number' => '09170000000',
        'student_id_number' => '202600001',
        'course' => 'Test Course',
        'year_level' => '1',
        'student_id_photo' => UploadedFile::fake()->create('student-id.jpg', 100, 'image/jpeg'),
        'privacy_terms_agreed' => '1',
    ])->assertSessionHasErrors('barangay_id');

    $this->assertDatabaseMissing('users', ['email' => 'public-test-student@example.test']);
});

it('rejects a forged public parent registration for a test barangay', function () {
    Storage::fake('local');
    $test = testTenantBarangay('Google Review Barangay', true, true);

    $this->post(route('parent.register.store'), [
        'barangay_id' => $test->id,
        'first_name' => 'Public',
        'middle_name' => 'Test',
        'last_name' => 'Parent',
        'suffix' => null,
        'email' => 'public-test-parent@example.test',
        'password' => 'ValidPassword123!',
        'password_confirmation' => 'ValidPassword123!',
        'contact_number' => '09170000001',
        'student_id_number' => '202600001',
        'relationship' => 'Guardian',
        'proof_document' => UploadedFile::fake()->create('proof.jpg', 100, 'image/jpeg'),
        'privacy_terms_agreed' => '1',
    ])->assertSessionHasErrors('barangay_id');

    $this->assertDatabaseMissing('users', ['email' => 'public-test-parent@example.test']);
});

it('lets an authorized super admin classify and see a test barangay', function () {
    Storage::fake('local');
    $superAdmin = User::factory()->create([
        'role' => 'super_admin',
        'barangay_id' => null,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);
    $geography = testTenantGeographyPayload();

    $this->actingAs($superAdmin)
        ->post(route('superadmin.barangays.store'), array_merge($geography, testTenantPermitPayload(), [
            'name' => 'Google Play Review',
            ...testTenantCompanyDetails(),
            'is_test' => '1',
        ]))
        ->assertRedirect(route('superadmin.management.companies'));

    $barangay = Barangay::where('name', 'Google Play Review')->firstOrFail();
    expect($barangay->is_test)->toBeTrue();
    $this->assertDatabaseHas('audit_logs', [
        'barangay_id' => $barangay->id,
        'action_type' => 'reviewer_test_barangay_created',
    ]);

    $this->actingAs($superAdmin)
        ->get(route('superadmin.management.companies'))
        ->assertOk()
        ->assertDontSee('Reviewer Test Barangay')
        ->assertSee('Google Play Review')
        ->assertSee('TEST');

    // Register Company no longer offers the Reviewer Test checkbox; Edit Company still does.
    $this->actingAs($superAdmin)
        ->get(route('superadmin.management.companies.create'))
        ->assertOk()
        ->assertDontSee('name="is_test"', false)
        ->assertDontSee('Reviewer Test Barangay');

    $this->actingAs($superAdmin)
        ->get(route('superadmin.barangays.edit', $barangay))
        ->assertOk()
        ->assertSee('Reviewer Test Company')
        ->assertSee('Update Company')
        ->assertDontSee('Reviewer Test Barangay')
        ->assertDontSee('Update Barangay');
});

it('allows only one active reviewer test barangay through super admin management', function () {
    Storage::fake('local');
    $existing = testTenantBarangay('Existing Reviewer Tenant', true, true);
    $superAdmin = testTenantAdmin(null, 'single-reviewer-owner@example.test', 'super_admin');
    $geography = testTenantGeographyPayload();

    $this->actingAs($superAdmin)
        ->from(route('superadmin.management.companies'))
        ->post(route('superadmin.barangays.store'), array_merge($geography, testTenantPermitPayload(), [
            'name' => 'Duplicate Reviewer Tenant',
            ...testTenantCompanyDetails(),
            'is_test' => '1',
        ]))
        ->assertRedirect(route('superadmin.management.companies'))
        ->assertSessionHasErrors('is_test');

    expect(Barangay::where('is_test', true)->where('is_active', true)->count())->toBe(1)
        ->and(Barangay::whereKey($existing->id)->exists())->toBeTrue();
    $this->assertDatabaseMissing('barangays', ['name' => 'Duplicate Reviewer Tenant']);
});

it('blocks classifying another active barangay as reviewer test and allows editing the current one', function () {
    $existing = testTenantBarangay('Existing Reviewer Tenant', true, true);
    $official = testTenantBarangay('Official Candidate');
    $superAdmin = testTenantAdmin(null, 'classification-owner@example.test', 'super_admin');

    $this->actingAs($superAdmin)
        ->from(route('superadmin.barangays.edit', $official))
        ->put(route('superadmin.barangays.update', $official), [
            'name' => $official->name,
            ...testTenantCompanyDetails(),
            'is_active' => '1',
            'is_test' => '1',
        ])
        ->assertSessionHasErrors('is_test');

    expect($official->fresh()->is_test)->toBeFalse();

    $this->actingAs($superAdmin)
        ->put(route('superadmin.barangays.update', $existing), [
            'name' => $existing->name,
            ...testTenantCompanyDetails(),
            'is_active' => '1',
            'is_test' => '1',
        ])
        ->assertRedirect(route('superadmin.management.companies'))
        ->assertSessionHasNoErrors();
});

it('audits reviewer test classification changes', function () {
    $barangay = testTenantBarangay('Classification Candidate');
    $superAdmin = testTenantAdmin(null, 'audit-owner@example.test', 'super_admin');

    $this->actingAs($superAdmin)
        ->put(route('superadmin.barangays.update', $barangay), [
            'name' => $barangay->name,
            ...testTenantCompanyDetails(),
            'is_active' => '1',
            'is_test' => '1',
        ])
        ->assertRedirect(route('superadmin.management.companies'));

    $this->assertDatabaseHas('audit_logs', [
        'barangay_id' => $barangay->id,
        'action_type' => 'reviewer_test_barangay_enabled',
    ]);

    $this->actingAs($superAdmin)
        ->put(route('superadmin.barangays.update', $barangay), [
            'name' => $barangay->name,
            ...testTenantCompanyDetails(),
            'is_active' => '1',
            'is_test' => '0',
        ])
        ->assertRedirect(route('superadmin.management.companies'));

    $this->assertDatabaseHas('audit_logs', [
        'barangay_id' => $barangay->id,
        'action_type' => 'reviewer_test_barangay_disabled',
    ]);
    expect(AuditLog::where('barangay_id', $barangay->id)->count())->toBe(2);
});

it('excludes test tenants from desktop official global totals while keeping their labeled row', function () {
    $official = testTenantBarangay('Official Barangay');
    $test = testTenantBarangay('Google Review Barangay', true, true);
    testTenantAdmin($official->id, 'official-admin@example.test');
    testTenantAdmin($test->id, 'review-admin@example.test');
    $superAdmin = testTenantAdmin(null, 'owner@example.test', 'super_admin');

    $this->actingAs($superAdmin)
        ->get(route('superadmin.dashboard'))
        ->assertOk()
        ->assertViewHas('totalBarangays', 1)
        ->assertViewHas('totalBarangayAdmins', 1)
        ->assertSee('class="owner-header-inner"', false)
        ->assertSee('class="col-12"', false)
        ->assertDontSee('col-xl-9 col-lg-10', false)
        ->assertSee('data-bs-target="#ownerMobileMenu"', false)
        ->assertSee('aria-label="Super admin navigation"', false)
        ->assertSee('aria-label="Open profile settings"', false)
        ->assertDontSee('navbar navbar-expand-lg navbar-dark owner-nav', false)
        ->assertSee('Company Operations Overview')
        ->assertSee('Buses')
        ->assertDontSee('Company Bus Overview')
        ->assertSee($test->name)
        ->assertSee('TEST');
});

function testTenantBarangay(string $name, bool $isActive = true, bool $isTest = false): Barangay
{
    return Barangay::create([
        'name' => $name . ' ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'TT' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => $isActive,
        'is_test' => $isTest,
    ]);
}

function testTenantAdmin(?int $barangayId, string $email, string $role = 'admin'): User
{
    return User::factory()->create([
        'email' => $email,
        'role' => $role,
        'barangay_id' => $barangayId,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);
}

function testTenantGeographyPayload(): array
{
    $version = PsgcDatasetVersion::firstOrCreate(['version' => 'tenant-test'], [
        'as_of_date' => '2026-06-30', 'source_url' => 'https://psa.gov.ph/',
        'source_sha256' => str_repeat('b', 64), 'record_count' => 4, 'imported_at' => now(),
    ]);
    $records = [
        ['code' => '0100000000', 'name' => 'Region One', 'geographic_level' => 'region', 'parent_code' => null],
        ['code' => '0102800000', 'name' => 'Test Province', 'geographic_level' => 'province', 'parent_code' => '0100000000'],
        ['code' => '0102805000', 'name' => 'Test Municipality', 'geographic_level' => 'municipality', 'parent_code' => '0102800000'],
        ['code' => '0102805001', 'name' => 'Test Barangay', 'geographic_level' => 'barangay', 'parent_code' => '0102805000'],
    ];
    foreach ($records as $record) {
        PsgcPlace::firstOrCreate(['code' => $record['code']], $record + [
            'dataset_version_id' => $version->id, 'is_active' => true,
        ]);
    }
    return [
        'psgc_region_code' => '0100000000', 'psgc_province_code' => '0102800000',
        'psgc_city_municipality_code' => '0102805000', 'psgc_barangay_code' => '0102805001',
    ];
}

function testTenantPermitPayload(): array
{
    return [
        'business_permit_number' => 'TEST-BP-2026',
        'business_permit_issuing_lgu' => 'Test Municipality',
        'business_permit_expiry_date' => now()->addYear()->toDateString(),
        'business_permit_document' => UploadedFile::fake()->create('business-permit.pdf', 100, 'application/pdf'),
    ];
}

function testTenantCompanyDetails(): array
{
    return [
        'owner_first_name' => 'Rosa',
        'owner_last_name' => 'Dela Cruz',
        'contact_number' => '09171234567',
    ];
}
