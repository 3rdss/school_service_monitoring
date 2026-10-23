<?php

use App\Models\Barangay;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
});

it('shows structured Driver fields, private license upload guidance, and accessible actions', function () {
    $context = driverManagementContext();
    $driver = driverRecord($context['company']);

    $this->actingAs($context['admin'])
        ->get(route('admin.drivers.create'))
        ->assertOk()
        ->assertSee('driver-management-form-wide', false)
        ->assertSee('data-private-file-label="Driver License document"', false)
        ->assertSee('col-12 col-md-6 col-xl-4', false)
        ->assertSee('col-12 col-md-8 col-xl-3', false)
        ->assertSee('col-12 col-md-4 col-xl-2', false)
        ->assertSee('Full middle name or initial, for example C.')
        ->assertSee('Driver License Document')
        ->assertSee('Stored privately')
        ->assertSee("var passwordPolicyMessage = 'Use 12 or more characters with uppercase, lowercase, a number, and a symbol.'", false)
        ->assertSee("var passwordMatchMessage = 'Passwords do not match.'", false)
        ->assertSee('validatePasswords(true)', false)
        ->assertSeeInOrder(['License Number', 'Driver License Document', 'Password', 'Confirm Password']);

    $this->actingAs($context['admin'])
        ->get(route('admin.drivers.edit', $driver))
        ->assertOk()
        ->assertSee('driver-management-form-wide', false)
        ->assertSee('data-private-file-label="Driver License replacement"', false)
        ->assertSee('Save Driver Changes')
        ->assertSee('>Deactivated</option>', false)
        ->assertSeeInOrder(['License Number', 'Driver License Document', 'Reset Password', 'Confirm Reset Password'])
        ->assertDontSee('>Update Driver<', false);

    $this->actingAs($context['admin'])
        ->get(route('admin.drivers.index'))
        ->assertOk()
        ->assertSee('aria-label="Edit '.$driver->full_name.'"', false)
        ->assertSee('aria-label="Deactivate '.$driver->full_name.'"', false)
        ->assertSee('aria-label="Archive '.$driver->full_name.'"', false)
        ->assertSee('driver-action-icon', false)
        ->assertSee('License not uploaded')
        ->assertSee('Deactivated');
});

it('shows only same-Company buses and rejects a forged cross-Company assignment', function () {
    $context = driverManagementContext();
    $other = driverManagementContext();
    $ownBus = Bus::create([
        'barangay_id' => $context['company']->id,
        'bus_name' => 'Authorized Company Bus',
        'plate_number' => 'AUTH-101',
        'status' => 'available',
        'capacity' => 30,
    ]);
    $otherBus = Bus::create([
        'barangay_id' => $other['company']->id,
        'bus_name' => 'Other Company Bus',
        'plate_number' => 'OTHER-202',
        'status' => 'available',
        'capacity' => 30,
    ]);

    $this->actingAs($context['admin'])->get(route('admin.drivers.create'))
        ->assertOk()
        ->assertSee('Authorized Company Bus (AUTH-101)')
        ->assertDontSee('Other Company Bus');

    $this->actingAs($context['admin'])
        ->from(route('admin.drivers.create'))
        ->post(route('admin.drivers.store'), driverCreatePayload(['bus_id' => $otherBus->id]))
        ->assertRedirect(route('admin.drivers.create'))
        ->assertSessionHasErrors('bus_id')
        ->assertSessionHasInput('bus_id', $otherBus->id);

    expect($ownBus->fresh()->barangay_id)->toBe($context['company']->id);
});

it('quickly changes Driver status only inside the Admin Company scope', function () {
    $context = driverManagementContext();
    $driver = driverRecord($context['company']);
    $driver->user->createToken('driver-device');
    $other = driverManagementContext();

    $this->actingAs($other['admin'])
        ->patch(route('admin.drivers.toggle-status', $driver))
        ->assertForbidden();

    expect($driver->fresh()->is_active)->toBeTrue()
        ->and($driver->user->fresh()->is_active)->toBeTrue();

    $this->actingAs($context['admin'])
        ->patch(route('admin.drivers.toggle-status', $driver))
        ->assertRedirect(route('admin.drivers.index'))
        ->assertSessionHas('success', 'Driver account deactivated successfully.');

    expect($driver->fresh()->is_active)->toBeFalse()
        ->and($driver->user->fresh()->is_active)->toBeFalse()
        ->and($driver->user->tokens()->count())->toBe(0);

    $this->actingAs($context['admin'])
        ->patch(route('admin.drivers.toggle-status', $driver))
        ->assertRedirect(route('admin.drivers.index'))
        ->assertSessionHas('success', 'Driver account activated successfully.');

    expect($driver->fresh()->is_active)->toBeTrue()
        ->and($driver->user->fresh()->is_active)->toBeTrue();
});

it('creates synchronized Driver names with a private license document', function () {
    $context = driverManagementContext();

    $this->actingAs($context['admin'])
        ->post(route('admin.drivers.store'), driverCreatePayload([
            'first_name' => '  Juan   Carlos ',
            'middle_name' => ' C. ',
            'last_name' => ' Dela   Cruz ',
            'suffix' => ' Jr. ',
        ]))
        ->assertRedirect(route('admin.drivers.index'))
        ->assertSessionHasNoErrors();

    $user = User::where('email', 'structured-driver@example.test')->firstOrFail();
    $driver = Driver::where('user_id', $user->id)->firstOrFail();

    expect($user->name)->toBe('Juan Carlos C. Dela Cruz Jr.')
        ->and($user->first_name)->toBe('Juan Carlos')
        ->and($user->middle_name)->toBe('C.')
        ->and($user->last_name)->toBe('Dela Cruz')
        ->and($user->suffix)->toBe('Jr.')
        ->and($driver->full_name)->toBe($user->name)
        ->and($driver->license_document)->not->toBeNull();
    Storage::disk('local')->assertExists($driver->license_document);
});

it('validates Driver name and license document fields', function (array $overrides, string $field): void {
    $context = driverManagementContext();

    $this->actingAs($context['admin'])
        ->from(route('admin.drivers.create'))
        ->post(route('admin.drivers.store'), driverCreatePayload($overrides))
        ->assertRedirect(route('admin.drivers.create'))
        ->assertSessionHasErrors($field);

    $this->assertDatabaseMissing('users', ['email' => 'structured-driver@example.test']);
})->with([
    'missing first name' => [['first_name' => ''], 'first_name'],
    'invalid last name' => [['last_name' => 'Driver123'], 'last_name'],
    'missing license document' => [['license_document' => null], 'license_document'],
    'invalid license document type' => [[
        'license_document' => fn () => UploadedFile::fake()->create('license.txt', 100, 'text/plain'),
    ], 'license_document'],
    'license document over 10MB' => [[
        'license_document' => fn () => UploadedFile::fake()->create('license.pdf', 10241, 'application/pdf'),
    ], 'license_document'],
]);

it('uses field-specific client validation on the Driver create form', function () {
    $context = driverManagementContext();

    $this->actingAs($context['admin'])
        ->get(route('admin.drivers.create'))
        ->assertOk()
        ->assertSee('data-registration-form', false)
        ->assertSee('novalidate', false)
        ->assertSee("document.querySelectorAll('[data-registration-form]')", false)
        ->assertSee('name="license_document"', false)
        ->assertSee('id="license_document"', false)
        ->assertSee("emailInput?.addEventListener('blur'", false)
        ->assertSee('Email format is valid.')
        ->assertSee('required', false);
});

it('normalizes Driver email on create and edit', function () {
    $context = driverManagementContext();

    $this->actingAs($context['admin'])
        ->post(route('admin.drivers.store'), driverCreatePayload([
            'email' => '  Structured.Driver@Example.Test  ',
        ]))
        ->assertRedirect(route('admin.drivers.index'))
        ->assertSessionHasNoErrors();

    $driver = Driver::where('email', 'structured.driver@example.test')->firstOrFail();
    expect($driver->user->email)->toBe('structured.driver@example.test');

    $this->actingAs($context['admin'])
        ->put(route('admin.drivers.update', $driver), driverStructuredUpdatePayload($driver, [
            'email' => '  Updated.Driver@Example.Test  ',
        ]))
        ->assertRedirect(route('admin.drivers.index'))
        ->assertSessionHasNoErrors();

    expect($driver->fresh()->email)->toBe('updated.driver@example.test')
        ->and($driver->user->fresh()->email)->toBe('updated.driver@example.test');
});

it('shows a legacy Driver name without splitting it', function () {
    $context = driverManagementContext();
    $driver = driverRecord($context['company']);

    $this->actingAs($context['admin'])
        ->get(route('admin.drivers.edit', $driver))
        ->assertOk()
        ->assertSee('Existing Driver name')
        ->assertSee('Legacy Driver Name')
        ->assertDontSee('value="Legacy"', false);
});

it('transactionally synchronizes Driver edit and safely replaces the license file', function () {
    $context = driverManagementContext();
    $driver = driverRecord($context['company'], 'driver_license_documents/current.pdf');
    Storage::disk('local')->put($driver->license_document, 'current');

    $this->actingAs($context['admin'])
        ->put(route('admin.drivers.update', $driver), driverStructuredUpdatePayload($driver, [
            'first_name' => 'Anne-Marie',
            'middle_name' => null,
            'last_name' => 'O’Connor-Santos',
            'suffix' => 'III.',
            'license_document' => UploadedFile::fake()->create('replacement.pdf', 100, 'application/pdf'),
        ]))
        ->assertRedirect(route('admin.drivers.index'))
        ->assertSessionHasNoErrors();

    $driver = $driver->fresh();
    $user = $driver->user->fresh();

    expect($user->name)->toBe('Anne-Marie O’Connor-Santos III.')
        ->and($driver->full_name)->toBe($user->name)
        ->and($driver->license_document)->not->toBe('driver_license_documents/current.pdf');
    Storage::disk('local')->assertMissing('driver_license_documents/current.pdf');
    Storage::disk('local')->assertExists($driver->license_document);
});

it('rolls back Driver creation and removes its new license upload on failure', function () {
    $context = driverManagementContext();

    Driver::creating(function (): void {
        throw new RuntimeException('Simulated Driver write failure.');
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->actingAs($context['admin'])
        ->post(route('admin.drivers.store'), driverCreatePayload()))
        ->toThrow(RuntimeException::class, 'Simulated Driver write failure.');

    $this->assertDatabaseMissing('users', ['email' => 'structured-driver@example.test']);
    expect(Storage::disk('local')->allFiles('driver_license_documents'))->toBe([]);
});

it('rolls back Driver updates and removes only the new license upload on failure', function () {
    $context = driverManagementContext();
    $driver = driverRecord($context['company'], 'driver_license_documents/current.pdf');
    Storage::disk('local')->put($driver->license_document, 'current');

    Driver::updating(function (): void {
        throw new RuntimeException('Simulated Driver update failure.');
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->actingAs($context['admin'])
        ->put(route('admin.drivers.update', $driver), driverStructuredUpdatePayload($driver, [
            'first_name' => 'Changed',
            'last_name' => 'Name',
            'license_document' => UploadedFile::fake()->create('replacement.pdf', 100, 'application/pdf'),
        ])))
        ->toThrow(RuntimeException::class, 'Simulated Driver update failure.');

    expect($driver->fresh()->full_name)->toBe('Legacy Driver Name')
        ->and($driver->user->fresh()->name)->toBe('Legacy Driver Name')
        ->and(Storage::disk('local')->allFiles('driver_license_documents'))->toBe([
            'driver_license_documents/current.pdf',
        ]);
});

it('preserves the license while archived and deletes it only on permanent deletion', function () {
    $context = driverManagementContext();
    $driver = driverRecord($context['company'], 'driver_license_documents/lifecycle.pdf');
    Storage::disk('local')->put($driver->license_document, 'license');

    $this->actingAs($context['admin'])
        ->delete(route('admin.drivers.destroy', $driver))
        ->assertRedirect(route('admin.drivers.index'));

    Storage::disk('local')->assertExists('driver_license_documents/lifecycle.pdf');

    $this->actingAs($context['admin'])
        ->delete(route('admin.drivers.forceDelete', $driver->id))
        ->assertRedirect(route('admin.drivers.index'));

    Storage::disk('local')->assertMissing('driver_license_documents/lifecycle.pdf');
});

it('authorizes private Driver license access by role and Company', function () {
    $context = driverManagementContext();
    $driver = driverRecord($context['company'], 'driver_license_documents/private.pdf');
    Storage::disk('local')->put($driver->license_document, 'private license');
    $other = driverManagementContext();
    $superAdmin = User::factory()->create(['role' => 'super_admin']);

    $this->actingAs($context['admin'])
        ->get(route('files.driver-license', $driver))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    $context['admin']->update(['is_active' => false]);
    $this->actingAs($context['admin'])->get(route('files.driver-license', $driver))->assertForbidden();
    $this->actingAs($superAdmin)->get(route('files.driver-license', $driver))->assertForbidden();
    $this->actingAs($driver->user)->get(route('files.driver-license', $driver))->assertForbidden();
    $this->actingAs($other['admin'])->get(route('files.driver-license', $driver))->assertForbidden();
});

function driverManagementContext(): array
{
    $company = Barangay::create([
        'name' => 'Driver Company '.fake()->unique()->numberBetween(10000, 99999),
        'code' => 'DC'.fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
    ]);
    $admin = User::factory()->create([
        'role' => 'admin',
        'barangay_id' => $company->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
        'privacy_terms_accepted_at' => now(),
        'privacy_terms_version' => config('privacy.terms_version'),
    ]);

    return compact('company', 'admin');
}

function driverCreatePayload(array $overrides = []): array
{
    $payload = [
        'first_name' => 'Structured',
        'middle_name' => 'Driver',
        'last_name' => 'Account',
        'suffix' => null,
        'email' => 'structured-driver@example.test',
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
    ];

    foreach ($overrides as $key => $value) {
        $payload[$key] = $value instanceof Closure ? $value() : $value;
    }

    return $payload;
}

function driverRecord(Barangay $company, ?string $licenseDocument = null): Driver
{
    $user = User::factory()->create([
        'name' => 'Legacy Driver Name',
        'role' => 'driver',
        'barangay_id' => $company->id,
        'is_active' => true,
        'first_name' => null,
        'middle_name' => null,
        'last_name' => null,
        'suffix' => null,
    ]);

    return Driver::create([
        'user_id' => $user->id,
        'barangay_id' => $company->id,
        'full_name' => 'Legacy Driver Name',
        'email' => $user->email,
        'contact_number' => '09181234567',
        'license_number' => 'A01-00-123456',
        'license_document' => $licenseDocument,
        'is_active' => true,
    ]);
}

function driverStructuredUpdatePayload(Driver $driver, array $overrides = []): array
{
    return array_merge([
        'first_name' => 'Updated',
        'middle_name' => 'Driver',
        'last_name' => 'Name',
        'suffix' => null,
        'email' => $driver->email,
        'contact_number' => $driver->contact_number,
        'license_number' => $driver->license_number,
        'bus_id' => $driver->bus_id,
        'notes' => $driver->notes,
        'is_active' => true,
    ], $overrides);
}

it('stores common Philippine mobile formats as 09XXXXXXXXX on Driver create and edit', function () {
    $context = driverManagementContext();

    $this->actingAs($context['admin'])
        ->post(route('admin.drivers.store'), driverCreatePayload([
            'email' => 'mobile-format.driver@example.test',
            'contact_number' => '+63 917 123 4567',
        ]))
        ->assertRedirect(route('admin.drivers.index'))
        ->assertSessionHasNoErrors();

    $driver = Driver::where('email', 'mobile-format.driver@example.test')->firstOrFail();
    expect($driver->contact_number)->toBe('09171234567')
        ->and($driver->user->contact_number)->toBe('09171234567');

    $this->actingAs($context['admin'])
        ->put(route('admin.drivers.update', $driver), driverStructuredUpdatePayload($driver, [
            'contact_number' => '0918-765-4321',
        ]))
        ->assertRedirect(route('admin.drivers.index'))
        ->assertSessionHasNoErrors();

    expect($driver->fresh()->contact_number)->toBe('09187654321')
        ->and($driver->user->fresh()->contact_number)->toBe('09187654321');
});
