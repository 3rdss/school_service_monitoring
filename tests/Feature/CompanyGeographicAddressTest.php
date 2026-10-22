<?php

use App\Models\Barangay;
use App\Models\PsgcDatasetVersion;
use App\Models\PsgcPlace;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    $version = PsgcDatasetVersion::create([
        'version' => 'test', 'as_of_date' => '2026-06-30', 'source_url' => 'https://psa.gov.ph/',
        'source_sha256' => str_repeat('a', 64), 'record_count' => 9, 'imported_at' => now(),
    ]);
    $place = fn ($code, $name, $level, $parent = null, $class = null) => PsgcPlace::create([
        'code' => $code, 'name' => $name, 'geographic_level' => $level, 'parent_code' => $parent,
        'city_class' => $class, 'is_active' => true, 'dataset_version_id' => $version->id,
    ]);
    $place('0100000000', 'Region One', 'region');
    $place('0102800000', 'Sample Province', 'province', '0100000000');
    $place('0102805000', 'Sample Municipality', 'municipality', '0102800000');
    $place('0102805001', 'Sample Barangay', 'barangay', '0102805000');
    $place('1300000000', 'National Capital Region (NCR)', 'region');
    $place('1380600000', 'City of Manila', 'city', '1300000000', 'HUC');
    $place('1380601000', 'Tondo I/II', 'submunicipality', '1380600000');
    $place('1380601001', 'Barangay 1', 'barangay', '1380601000');
    $place('1380100000', 'City of Caloocan', 'city', '1300000000', 'HUC');
});

it('shows protected cascading Company address controls and filtered endpoints', function () {
    $owner = geoOwner();
    $this->actingAs($owner)->get(route('superadmin.management.companies.create'))->assertOk()
        ->assertSee('Basic Company Information')->assertSee('company-form-shell', false)
        ->assertSee('psgc_region_code')->assertSee('Official Company Address')
        ->assertSee('City / Municipality')->assertSee('Company Location')
        ->assertSee('Choose each location in order.')
        ->assertSee('Address will be formatted automatically from your selected location.')
        ->assertSee('Province is skipped automatically where it does not apply.')
        ->assertDontSee('official PSA PSGC records')
        ->assertSee('records.length === 0', false)
        ->assertSee('This Region has no Province step.', false);
    $this->actingAs($owner)->get(route('superadmin.management.companies.create'))
        ->assertSee('syncPermitIssuer', false)
        ->assertSee("permitIssuer.dataset.autoFilled = 'true'", false);
    $this->actingAs($owner)->getJson(route('superadmin.geography.provinces', ['region_code' => '0100000000']))
        ->assertOk()->assertJson([['code' => '0102800000', 'name' => 'Sample Province']]);
    $this->actingAs($owner)->getJson(route('superadmin.geography.localities', ['region_code' => '1300000000']))
        ->assertOk()->assertJsonCount(2);
    $this->actingAs($owner)->getJson(route('superadmin.geography.localities', [
        'region_code' => '1300000000', 'province_code' => '0102800000',
    ]))->assertUnprocessable()->assertJsonValidationErrors('province_code');
    $this->actingAs($owner)->getJson(route('superadmin.geography.barangays', ['locality_code' => '1380600000']))
        ->assertOk()->assertJson([['code' => '1380601001', 'name' => 'Barangay 1']]);
});

it('creates a Company from a valid official hierarchy and derives its address', function () {
    $this->actingAs(geoOwner())->post(route('superadmin.barangays.store'), geoPayload())
        ->assertRedirect(route('superadmin.management.companies'))->assertSessionHasNoErrors();
    $this->assertDatabaseHas('barangays', [
        'name' => 'Geographic Company', 'address' => 'Sample Barangay, Sample Municipality, Sample Province, Region One',
        'psgc_region_code' => '0100000000', 'psgc_province_code' => '0102800000',
        'psgc_city_municipality_code' => '0102805000', 'psgc_barangay_code' => '0102805001',
    ]);
});

it('accepts official province-independent and Manila sub-municipality paths', function () {
    $payload = geoPayload([
        'name' => 'Manila Company', 'psgc_region_code' => '1300000000', 'psgc_province_code' => null,
        'psgc_city_municipality_code' => '1380600000', 'psgc_barangay_code' => '1380601001',
    ]);
    $this->actingAs(geoOwner())->post(route('superadmin.barangays.store'), $payload)->assertSessionHasNoErrors();
    $this->assertDatabaseHas('barangays', ['name' => 'Manila Company', 'address' => 'Barangay 1, City of Manila, National Capital Region (NCR)']);
});

it('rejects missing and forged mismatched geographic selections with old input', function () {
    $owner = geoOwner();
    $this->actingAs($owner)->from(route('superadmin.management.companies'))
        ->post(route('superadmin.barangays.store'), geoPayload(['psgc_barangay_code' => null]))
        ->assertSessionHasErrors('psgc_barangay_code')->assertSessionHasInput('psgc_region_code', '0100000000');
    $this->actingAs($owner)->post(route('superadmin.barangays.store'), geoPayload([
        'psgc_region_code' => '1300000000', 'psgc_province_code' => null,
    ]))->assertSessionHasErrors('psgc_city_municipality_code')
        ->assertSessionHasInput('psgc_barangay_code', '0102805001');
    $this->assertDatabaseMissing('barangays', ['name' => 'Geographic Company']);
});

it('preserves a historical legacy address until a valid hierarchy is explicitly submitted', function () {
    $company = Barangay::create(['name' => 'Legacy Company', 'address' => 'Old free-text address', 'is_active' => true]);
    $owner = geoOwner();
    $this->actingAs($owner)->get(route('superadmin.barangays.edit', $company))->assertOk()
        ->assertSee('Edit Company')->assertSee('Basic Company Information')
        ->assertSee('Classification and status')->assertSee('Current legacy address:')
        ->assertSee('Old free-text address')->assertDontSee('name="address"', false);
    $this->actingAs($owner)->put(route('superadmin.barangays.update', $company), [
        'name' => 'Legacy Company Updated', 'owner_first_name' => 'Ana', 'owner_last_name' => 'Reyes',
        'contact_number' => '09171234567', 'is_active' => 1, 'is_test' => 0,
    ])->assertSessionHasNoErrors();
    expect($company->fresh()->address)->toBe('Old free-text address')->and($company->fresh()->psgc_barangay_code)->toBeNull();

    $this->actingAs($owner)->put(route('superadmin.barangays.update', $company), [
        'name' => 'Legacy Company Updated', 'owner_first_name' => 'Ana', 'owner_last_name' => 'Reyes',
        'contact_number' => '09171234567', 'is_active' => 1, 'is_test' => 0,
        'psgc_region_code' => '0100000000',
    ])->assertSessionHasErrors(['psgc_city_municipality_code', 'psgc_barangay_code']);
    expect($company->fresh()->address)->toBe('Old free-text address')->and($company->fresh()->psgc_barangay_code)->toBeNull();

    $this->actingAs($owner)->put(route('superadmin.barangays.update', $company), geoPayload([
        'name' => 'Legacy Company Updated', 'is_active' => 1,
    ]))->assertSessionHasNoErrors();
    expect($company->fresh()->address)->toBe('Sample Barangay, Sample Municipality, Sample Province, Region One');
});

it('keeps geography routes and Company writes forbidden to non Super Admin users', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'is_approved' => true, 'approval_status' => 'approved']);
    $this->actingAs($admin)->get(route('superadmin.geography.provinces', ['region_code' => '0100000000']))->assertForbidden();
    $this->actingAs($admin)->post(route('superadmin.barangays.store'), geoPayload())->assertForbidden();
});

function geoPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Geographic Company', 'owner_first_name' => 'Rosa', 'owner_last_name' => 'Dela Cruz',
        'contact_number' => '09171234567', 'is_test' => 0,
        'psgc_region_code' => '0100000000', 'psgc_province_code' => '0102800000',
        'psgc_city_municipality_code' => '0102805000', 'psgc_barangay_code' => '0102805001',
        'business_permit_number' => 'GEO-BP-2026',
        'business_permit_issuing_lgu' => 'Sample Municipality',
        'business_permit_expiry_date' => now()->addYear()->toDateString(),
        'business_permit_document' => UploadedFile::fake()->create('business-permit.pdf', 100, 'application/pdf'),
    ], $overrides);
}

function geoOwner(): User
{
    return User::factory()->create(['role' => 'super_admin', 'is_active' => true, 'is_approved' => true, 'approval_status' => 'approved']);
}
