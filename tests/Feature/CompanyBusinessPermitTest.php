<?php

use App\Models\AuditLog;
use App\Models\Barangay;
use App\Models\PsgcDatasetVersion;
use App\Models\PsgcPlace;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');

    $version = PsgcDatasetVersion::create([
        'version' => 'permit-test',
        'as_of_date' => '2026-06-30',
        'source_url' => 'https://psa.gov.ph/',
        'source_sha256' => str_repeat('b', 64),
        'record_count' => 3,
        'imported_at' => now(),
    ]);
    PsgcPlace::create(['code' => '1300000000', 'name' => 'National Capital Region (NCR)', 'geographic_level' => 'region', 'is_active' => true, 'dataset_version_id' => $version->id]);
    PsgcPlace::create(['code' => '1380100000', 'name' => 'City of Caloocan', 'geographic_level' => 'city', 'parent_code' => '1300000000', 'city_class' => 'HUC', 'is_active' => true, 'dataset_version_id' => $version->id]);
    PsgcPlace::create(['code' => '1380100001', 'name' => 'Barangay 1', 'geographic_level' => 'barangay', 'parent_code' => '1380100000', 'is_active' => true, 'dataset_version_id' => $version->id]);
});

it('marks core Business Permit fields as required on Company creation', function () {
    $this->actingAs(permitUser('super_admin'))
        ->get(route('superadmin.management.companies'))
        ->assertOk()
        ->assertSee('data-registration-form', false)
        ->assertSee('id="business_permit_number"', false)
        ->assertSee('id="business_permit_expiry_date"', false)
        ->assertSee('id="business_permit_document"', false)
        ->assertSee('data-private-file-preview', false)
        ->assertSee('data-private-file-label="Business Permit document"', false)
        ->assertSee('data-business-permit-section', false)
        ->assertSee('data-business-permit-ocr', false)
        ->assertSee('data-permit-ocr-status', false)
        ->assertSee('data-use-detected-permit-number', false)
        ->assertSee('You remain responsible for verifying this number before saving.')
        ->assertSee('Reading happens in this browser.')
        ->assertSee('syncRequiredFields', false)
        ->assertSee('validatePermitNumber', false)
        ->assertSee("number.setCustomValidity('Enter a valid Permit Number", false)
        ->assertSee("file.size > 10 * 1024 * 1024", false)
        ->assertSee('The Business Permit must not exceed 10MB.')
        ->assertSee('documentInput.required = required && !hasStoredDocument', false)
        ->assertSee('Core permit details and the private document are required');

    $this->actingAs(permitUser('super_admin'))
        ->from(route('superadmin.management.companies'))
        ->post(route('superadmin.barangays.store'), companyPayload([
            'business_permit_number' => null,
            'business_permit_issuing_lgu' => null,
            'business_permit_expiry_date' => null,
            'business_permit_document' => null,
        ]))
        ->assertRedirect(route('superadmin.management.companies'))
        ->assertSessionHasErrors([
            'business_permit_number',
            'business_permit_issuing_lgu',
            'business_permit_expiry_date',
            'business_permit_document',
        ]);
});

it('renders a progressive Company final-review modal with filename-only permit disclosure', function () {
    $response = $this->actingAs(permitUser('super_admin'))
        ->get(route('superadmin.management.companies'))
        ->assertOk()
        ->assertSee('id="companyCreateForm"', false)
        ->assertSee('action="'.route('superadmin.barangays.store').'"', false)
        ->assertSee('id="companyCreateReviewModal"', false)
        ->assertSee('Review Company details')
        ->assertSee('Company Name')
        ->assertSee('Company Code')
        ->assertSee('Official Address')
        ->assertSee('Business Permit Number')
        ->assertSee('Issuing LGU')
        ->assertSee('Expiry Date')
        ->assertSee('Private Document')
        ->assertSee('Reviewer Test Company classification selected')
        ->assertSee('Back to Edit')
        ->assertSee('Confirm &amp; Create', false)
        ->assertSee('modal-dialog-scrollable', false)
        ->assertSee('max-width: 640px', false)
        ->assertSee('html.create-review-modal-open', false)
        ->assertSee("classList.add('create-review-modal-open')", false)
        ->assertSee("classList.remove('create-review-modal-open')", false)
        ->assertSee('form.checkValidity()', false)
        ->assertSee('event.defaultPrevented', false)
        ->assertSee('form.requestSubmit(createButton || undefined)', false)
        ->assertSee('data-create-review-close', false)
        ->assertSee("closeButton?.setAttribute('disabled', 'disabled')", false)
        ->assertSee("form.dataset.reviewConfirmed = 'true'", false);

    $html = $response->getContent();
    $modalStart = strpos($html, '<!-- company-review:start -->');
    $modalEnd = strpos($html, '<!-- company-review:end -->', $modalStart);
    $modalHtml = substr($html, $modalStart, $modalEnd - $modalStart);
    $scriptStart = strpos($html, "formSelector: '[data-company-create-form]'");
    $scriptHtml = substr($html, $scriptStart);

    expect($modalStart)->not->toBeFalse()
        ->and($modalEnd)->not->toBeFalse()
        ->and($modalHtml)->not->toContain('temporary')
        ->and($modalHtml)->not->toContain('storage/')
        ->and($modalHtml)->not->toContain('mime')
        ->and($scriptHtml)->toContain("selectedText('psgc_barangay_code')")
        ->and($scriptHtml)->toContain("selectedText('psgc_city_municipality_code')")
        ->and($scriptHtml)->toContain("selectedText('psgc_region_code')")
        ->and($scriptHtml)->toContain("form.elements.namedItem('business_permit_document')?.files?.[0]")
        ->and($scriptHtml)->toContain("permitFile?.name")
        ->and($scriptHtml)->not->toContain('permitFile?.path')
        ->and($scriptHtml)->not->toContain("elements.namedItem('business_permit_document')?.value");
});

it('keeps historical Companies compatible without a Business Permit', function () {
    $company = Barangay::create(['name' => 'Historical Company', 'is_active' => true]);

    expect($company->business_permit_number)->toBeNull()
        ->and($company->business_permit_document)->toBeNull()
        ->and(Schema::hasColumns('barangays', [
            'business_permit_number', 'business_permit_issuing_lgu',
            'business_permit_issue_date', 'business_permit_valid_from',
            'business_permit_expiry_date', 'business_permit_status',
            'business_permit_document',
        ]))->toBeTrue();
});

it('can roll the additive Business Permit columns down and back up on isolated SQLite', function () {
    $migration = require database_path('migrations/2026_09_20_000001_add_business_permit_fields_to_barangays_table.php');

    $migration->down();
    expect(Schema::hasColumn('barangays', 'business_permit_document'))->toBeFalse();

    $migration->up();
    expect(Schema::hasColumns('barangays', [
        'business_permit_number', 'business_permit_issuing_lgu',
        'business_permit_issue_date', 'business_permit_valid_from',
        'business_permit_expiry_date', 'business_permit_status',
        'business_permit_document',
    ]))->toBeTrue();
});

it('lets only a Super Admin create a Company with a private Business Permit', function () {
    $owner = permitUser('super_admin');
    $payload = companyPayload([
        'business_permit_number' => 'BP-2026-001',
        'business_permit_issuing_lgu' => 'City of Manila',
        'business_permit_issue_date' => '2026-01-02',
        'business_permit_valid_from' => '2026-01-02',
        'business_permit_expiry_date' => '2026-12-31',
        'business_permit_document' => UploadedFile::fake()->create('permit.pdf', 100, 'application/pdf'),
    ]);

    $this->actingAs($owner)->post(route('superadmin.barangays.store'), $payload)
        ->assertRedirect(route('superadmin.management.companies'))
        ->assertSessionHasNoErrors();

    $company = Barangay::where('name', 'Permit Company')->firstOrFail();
    expect($company->business_permit_number)->toBe('BP-2026-001')
        ->and($company->business_permit_issuing_lgu)->toBe('City of Manila')
        ->and($company->business_permit_status)->toBe('recorded');
    Storage::disk('local')->assertExists($company->business_permit_document);
    $this->assertDatabaseHas('audit_logs', [
        'barangay_id' => $company->id,
        'action_type' => 'company_business_permit_added',
    ]);
});

it('validates Business Permit dates and private file type', function () {
    $this->actingAs(permitUser('super_admin'))
        ->from(route('superadmin.management.companies'))
        ->post(route('superadmin.barangays.store'), companyPayload([
            'business_permit_issue_date' => '2026-12-31',
            'business_permit_expiry_date' => '2026-01-01',
            'business_permit_document' => UploadedFile::fake()->create('permit.txt', 10, 'text/plain'),
        ]))
        ->assertRedirect(route('superadmin.management.companies'))
        ->assertSessionHasErrors(['business_permit_expiry_date', 'business_permit_document']);

    $this->assertDatabaseMissing('barangays', ['name' => 'Permit Company']);
});

it('rejects a Business Permit document over 10MB', function () {
    $this->actingAs(permitUser('super_admin'))
        ->from(route('superadmin.management.companies'))
        ->post(route('superadmin.barangays.store'), companyPayload([
            'business_permit_document' => UploadedFile::fake()->create('permit.pdf', 10241, 'application/pdf'),
        ]))
        ->assertRedirect(route('superadmin.management.companies'))
        ->assertSessionHasErrors('business_permit_document');

    $this->assertDatabaseMissing('barangays', ['name' => 'Permit Company']);
});

it('accepts common LGU permit identifiers and rejects values without any digit', function () {
    $owner = permitUser('super_admin');

    $this->actingAs($owner)
        ->post(route('superadmin.barangays.store'), companyPayload([
            'name' => 'Invalid Permit Number Company',
            'business_permit_number' => 'LETTERS-ONLY',
        ]))
        ->assertSessionHasErrors('business_permit_number');

    $this->actingAs($owner)
        ->post(route('superadmin.barangays.store'), companyPayload([
            'name' => 'Formatted Permit Number Company',
            'code' => 'FPNC',
            'business_permit_number' => 'bp-2026/001.2',
        ]))
        ->assertRedirect(route('superadmin.management.companies'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('barangays', [
        'code' => 'FPNC',
        'business_permit_number' => 'BP-2026/001.2',
    ]);
});

it('authorizes only the Super Admin to view active or archived private permits', function () {
    $company = permitCompany('company_business_permits/private.pdf');
    Storage::disk('local')->put($company->business_permit_document, 'private permit');
    $owner = permitUser('super_admin');
    $companyAdmin = permitUser('admin', $company->id);
    $otherCompany = permitCompany();
    $otherAdmin = permitUser('admin', $otherCompany->id);
    $inactiveOwner = permitUser('super_admin');
    $inactiveOwner->update(['is_active' => false]);

    $this->actingAs($owner)->get(route('files.company-business-permit', $company->id))->assertOk();
    $this->actingAs($companyAdmin)->get(route('files.company-business-permit', $company->id))->assertForbidden();
    $this->actingAs($otherAdmin)->get(route('files.company-business-permit', $company->id))->assertForbidden();
    $this->actingAs($inactiveOwner)->get(route('files.company-business-permit', $company->id))->assertForbidden();

    $company->delete();
    $this->actingAs($owner)->get(route('files.company-business-permit', $company->id))->assertOk();
});

it('safely replaces the current document only after a successful update', function () {
    $company = permitCompany('company_business_permits/current.pdf');
    Storage::disk('local')->put($company->business_permit_document, 'current');
    $owner = permitUser('super_admin');

    $this->actingAs($owner)->put(route('superadmin.barangays.update', $company), updatePayload($company, [
        'business_permit_document' => UploadedFile::fake()->create('replacement.pdf', 100, 'application/pdf'),
    ]))->assertSessionHasNoErrors();

    $company->refresh();
    expect($company->business_permit_document)->not->toBe('company_business_permits/current.pdf');
    Storage::disk('local')->assertMissing('company_business_permits/current.pdf');
    Storage::disk('local')->assertExists($company->business_permit_document);
});

it('keeps the previous permit and removes only the new upload when an update fails', function () {
    $company = permitCompany('company_business_permits/current.pdf');
    Storage::disk('local')->put($company->business_permit_document, 'current');
    Barangay::updating(function (): void {
        throw new RuntimeException('Simulated Company update failure.');
    });

    $this->withoutExceptionHandling();
    expect(fn () => $this->actingAs(permitUser('super_admin'))
        ->put(route('superadmin.barangays.update', $company), updatePayload($company, [
            'business_permit_document' => UploadedFile::fake()->create('replacement.pdf', 100, 'application/pdf'),
        ])))
        ->toThrow(RuntimeException::class, 'Simulated Company update failure.');

    expect($company->fresh()->business_permit_document)->toBe('company_business_permits/current.pdf')
        ->and(Storage::disk('local')->allFiles('company_business_permits'))->toBe([
            'company_business_permits/current.pdf',
        ]);
});

it('preserves the permit on archive and removes its exact file after permanent deletion', function () {
    $company = permitCompany('company_business_permits/lifecycle.pdf');
    Storage::disk('local')->put($company->business_permit_document, 'permit');
    $owner = permitUser('super_admin');

    $this->actingAs($owner)->delete(route('superadmin.barangays.destroy', $company))->assertSessionHasNoErrors();
    Storage::disk('local')->assertExists('company_business_permits/lifecycle.pdf');

    $this->actingAs($owner)->post(route('superadmin.barangays.restore', $company->id))->assertSessionHasNoErrors();
    Storage::disk('local')->assertExists('company_business_permits/lifecycle.pdf');

    $company->fresh()->delete();
    $this->actingAs($owner)->delete(route('superadmin.barangays.forceDelete', $company->id))->assertSessionHasNoErrors();
    Storage::disk('local')->assertMissing('company_business_permits/lifecycle.pdf');
});

it('renders distinct shared confirmations for Company archive and permanent deletion', function () {
    $owner = permitUser('super_admin');
    $activeCompany = Barangay::create([
        'name' => '<script>alert("company")</script>',
        'is_active' => true,
    ]);
    $archivedCompany = permitCompany();
    $archivedCompany->delete();

    $this->actingAs($owner)->get(route('superadmin.management.companies'))
        ->assertOk()
        ->assertSee('action="'.route('superadmin.barangays.destroy', $activeCompany).'"', false)
        ->assertSee('Archive Company?')
        ->assertSee('Archiving is blocked while linked Company Admin accounts remain.')
        ->assertSee('data-confirm-label="Archive Company"', false)
        ->assertSee('&lt;script&gt;alert(&quot;company&quot;)&lt;/script&gt;', false)
        ->assertDontSee('onclick="return confirm(', false);

    $this->actingAs($owner)->get(route('superadmin.management.archives'))
        ->assertOk()
        ->assertSee('action="'.route('superadmin.barangays.forceDelete', $archivedCompany->id).'"', false)
        ->assertSee('data-label="Company"', false)
        ->assertSee('owner-archive-actions', false)
        ->assertSee('Permanently delete Company?')
        ->assertSee('stored Business Permit document, if present')
        ->assertSee('data-confirm-label="Delete Permanently"', false)
        ->assertDontSee('onclick="return confirm(', false);
});

function permitUser(string $role, ?int $companyId = null): User
{
    return User::factory()->create([
        'role' => $role,
        'barangay_id' => $companyId,
        'is_active' => true,
        'is_approved' => true,
        'approval_status' => 'approved',
        'privacy_terms_accepted_at' => now(),
        'privacy_terms_version' => config('privacy.terms_version'),
    ]);
}

function permitCompany(?string $document = null): Barangay
{
    return Barangay::create([
        'name' => 'Permit Company '.fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
        'business_permit_number' => 'BP-2026-001',
        'business_permit_issuing_lgu' => 'Sample City',
        'business_permit_expiry_date' => '2026-12-31',
        'business_permit_status' => 'recorded',
        'business_permit_document' => $document,
    ]);
}

function companyPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Permit Company',
        'code' => 'PC-01',
        'contact_number' => '09171234567',
        'is_test' => 0,
        'psgc_region_code' => '1300000000',
        'psgc_province_code' => null,
        'psgc_city_municipality_code' => '1380100000',
        'psgc_barangay_code' => '1380100001',
        'business_permit_number' => 'BP-2026-001',
        'business_permit_issuing_lgu' => 'City of Caloocan',
        'business_permit_expiry_date' => '2026-12-31',
        'business_permit_document' => UploadedFile::fake()->create('business-permit.pdf', 100, 'application/pdf'),
    ], $overrides);
}

function updatePayload(Barangay $company, array $overrides = []): array
{
    return array_merge([
        'name' => $company->name,
        'code' => $company->code,
        'contact_number' => $company->contact_number,
        'is_active' => 1,
        'is_test' => 0,
        'business_permit_number' => $company->business_permit_number,
        'business_permit_issuing_lgu' => $company->business_permit_issuing_lgu,
        'business_permit_issue_date' => $company->business_permit_issue_date?->format('Y-m-d'),
        'business_permit_valid_from' => $company->business_permit_valid_from?->format('Y-m-d'),
        'business_permit_expiry_date' => $company->business_permit_expiry_date?->format('Y-m-d'),
    ], $overrides);
}
