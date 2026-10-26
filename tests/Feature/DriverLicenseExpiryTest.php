<?php

use App\Models\Barangay;
use App\Models\Driver;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
});

it('requires a current License Expiry Date when a Company Admin creates a Driver', function () {
    $admin = licenseExpiryAdmin();

    $this->actingAs($admin)
        ->post(route('admin.drivers.store'), licenseExpiryCreatePayload(['license_expiry_date' => null]))
        ->assertSessionHasErrors(['license_expiry_date' => 'License expiry date is required.']);

    $this->actingAs($admin)
        ->post(route('admin.drivers.store'), licenseExpiryCreatePayload(['license_expiry_date' => now()->subDay()->toDateString()]))
        ->assertSessionHasErrors(['license_expiry_date' => 'The Driver license is expired. Expired licenses cannot be registered in the system.']);

    expect(Driver::count())->toBe(0);
    expect(Storage::disk('local')->allFiles())->toBe([]);

    $this->actingAs($admin)
        ->post(route('admin.drivers.store'), licenseExpiryCreatePayload(['license_expiry_date' => now()->toDateString()]))
        ->assertRedirect(route('admin.drivers.index'))
        ->assertSessionHasNoErrors();

    expect(Driver::firstOrFail()->license_expiry_date->toDateString())->toBe(now()->toDateString());
});

it('keeps older Drivers editable and only checks a new or changed expiry', function () {
    $admin = licenseExpiryAdmin();
    $legacy = licenseExpiryDriver($admin, null);
    $expired = licenseExpiryDriver($admin, now()->subMonth()->toDateString());

    // A Driver recorded before Step G may stay without an expiry date.
    $this->actingAs($admin)
        ->put(route('admin.drivers.update', $legacy), licenseExpiryUpdatePayload($legacy))
        ->assertRedirect(route('admin.drivers.index'))
        ->assertSessionHasNoErrors();
    expect($legacy->fresh()->license_expiry_date)->toBeNull();

    // An unchanged expired date does not block unrelated edits.
    $this->actingAs($admin)
        ->put(route('admin.drivers.update', $expired), licenseExpiryUpdatePayload($expired, ['notes' => 'Updated note']))
        ->assertSessionHasNoErrors();
    expect($expired->fresh()->notes)->toBe('Updated note');

    // Changing to another past date is rejected.
    $this->actingAs($admin)
        ->put(route('admin.drivers.update', $expired), licenseExpiryUpdatePayload($expired, ['license_expiry_date' => now()->subDay()->toDateString()]))
        ->assertSessionHasErrors(['license_expiry_date' => 'The Driver license is expired. Expired licenses cannot be registered in the system.']);

    // Uploading a renewed license with the old expired date is rejected and stores no file.
    $this->actingAs($admin)
        ->put(route('admin.drivers.update', $expired), licenseExpiryUpdatePayload($expired, [
            'license_document' => UploadedFile::fake()->create('renewed.pdf', 100, 'application/pdf'),
        ]))
        ->assertSessionHasErrors('license_expiry_date');
    expect(Storage::disk('local')->allFiles())->toBe([]);

    $renewed = now()->addYears(5)->toDateString();
    $this->actingAs($admin)
        ->put(route('admin.drivers.update', $expired), licenseExpiryUpdatePayload($expired, [
            'license_expiry_date' => $renewed,
            'license_document' => UploadedFile::fake()->create('renewed.pdf', 100, 'application/pdf'),
        ]))
        ->assertSessionHasNoErrors();
    expect($expired->fresh()->license_expiry_date->toDateString())->toBe($renewed)
        ->and($expired->fresh()->hasExpiredLicense())->toBeFalse();
});

it('keeps the stored expiry when an update request does not include the field', function () {
    $admin = licenseExpiryAdmin();
    $stored = now()->addYear()->toDateString();
    $driver = licenseExpiryDriver($admin, $stored);
    $payload = licenseExpiryUpdatePayload($driver);
    unset($payload['license_expiry_date']);

    $this->actingAs($admin)->put(route('admin.drivers.update', $driver), $payload)->assertSessionHasNoErrors();

    expect($driver->fresh()->license_expiry_date->toDateString())->toBe($stored);
});

it('renders the expiry field, the on-device OCR assistant, and expired notices', function () {
    $admin = licenseExpiryAdmin();
    $expired = licenseExpiryDriver($admin, '2025-01-15');
    licenseExpiryDriver($admin, now()->addYear()->toDateString(), 'current-license-driver@example.test');

    $this->actingAs($admin)->get(route('admin.drivers.create'))
        ->assertOk()
        ->assertSee('name="license_expiry_date"', false)
        ->assertSee('data-stored-expiry=""', false)
        ->assertSee('data-today="' . now()->toDateString() . '"', false)
        ->assertSee('data-driver-license-ocr', false)
        ->assertSee('data-use-detected-license-name', false)
        ->assertSee('Details fill only empty fields, so check every value before saving.')
        ->assertSee('data-license-document-status', false)
        ->assertSee('data-license-upload-guidance', false)
        ->assertSee('<input class="form-check-input" type="checkbox" id="licenseDocumentOverride">', false)
        ->assertSee("A National ID, other IDs, and a Student Permit are not Driver's Licenses.", false)
        ->assertSee('data-use-detected-license-address', false)
        ->assertSee('name="address"', false)
        ->assertSee('driver-license-ocr', false)
        ->assertDontSee('business-permit-ocr', false);

    $this->actingAs($admin)->get(route('admin.drivers.edit', $expired))
        ->assertOk()
        ->assertSee('data-stored-expiry="2025-01-15"', false)
        ->assertSee('The recorded license expired on Jan 15, 2025.')
        ->assertSee('data-driver-license-ocr', false);

    $this->actingAs($admin)->get(route('admin.drivers.index'))
        ->assertOk()
        ->assertSee('License expired Jan 15, 2025')
        ->assertSee('Expires ' . now()->addYear()->format('M d, Y'));
});

it('does not load the Driver license OCR on unrelated pages', function () {
    $admin = licenseExpiryAdmin();

    $this->actingAs($admin)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertDontSee('driver-license-ocr', false);
});

it('can roll the additive license expiry column down and back up on isolated SQLite', function () {
    $migration = require database_path('migrations/2026_10_22_000004_add_license_expiry_date_to_drivers_table.php');

    $migration->down();
    expect(Schema::hasColumn('drivers', 'license_expiry_date'))->toBeFalse()
        ->and(Schema::hasColumns('drivers', ['license_number', 'license_document']))->toBeTrue();

    $migration->up();
    expect(Schema::hasColumn('drivers', 'license_expiry_date'))->toBeTrue();
});

function licenseExpiryAdmin(): User
{
    $company = Barangay::create([
        'name' => 'License Expiry Company ' . fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
    ]);

    return User::factory()->create([
        'role' => 'admin',
        'barangay_id' => $company->id,
        'is_active' => true,
        'is_approved' => true,
        'approval_status' => 'approved',
        'privacy_terms_accepted_at' => now(),
        'privacy_terms_version' => config('privacy.terms_version'),
    ]);
}

function licenseExpiryDriver(User $admin, ?string $expiry, ?string $email = null): Driver
{
    $email ??= 'license-driver-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test';
    $user = User::factory()->create([
        'role' => 'driver',
        'barangay_id' => $admin->barangay_id,
        'email' => $email,
        'first_name' => 'License',
        'middle_name' => null,
        'last_name' => 'Driver',
        'suffix' => null,
        'is_active' => true,
        'is_approved' => true,
        'approval_status' => 'approved',
    ]);

    return Driver::create([
        'user_id' => $user->id,
        'barangay_id' => $admin->barangay_id,
        'full_name' => 'License Driver',
        'email' => $email,
        'contact_number' => '09171234567',
        'license_number' => 'A01-00-123456',
        'license_expiry_date' => $expiry,
        'is_active' => true,
    ]);
}

function licenseExpiryCreatePayload(array $overrides = []): array
{
    return array_merge([
        'first_name' => 'New',
        'middle_name' => null,
        'last_name' => 'Driver',
        'suffix' => null,
        'email' => 'new-license-driver@example.test',
        'password' => 'StrongPass!234',
        'password_confirmation' => 'StrongPass!234',
        'contact_number' => '09171234567',
        'license_number' => 'A01-00-123456',
        'license_expiry_date' => now()->addYears(3)->toDateString(),
        'address' => '123 Rizal St., Brgy. San Isidro, Arayat, Pampanga',
        'license_document' => UploadedFile::fake()->create('driver-license.pdf', 100, 'application/pdf'),
        'bus_id' => null,
        'notes' => null,
        'is_active' => true,
    ], $overrides);
}

function licenseExpiryUpdatePayload(Driver $driver, array $overrides = []): array
{
    return array_merge([
        'first_name' => 'License',
        'middle_name' => null,
        'last_name' => 'Driver',
        'suffix' => null,
        'email' => $driver->email,
        'contact_number' => '09171234567',
        'license_number' => $driver->license_number,
        'license_expiry_date' => $driver->license_expiry_date?->toDateString(),
        'bus_id' => null,
        'notes' => $driver->notes,
        'is_active' => true,
    ], $overrides);
}
