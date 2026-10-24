<?php

use App\Models\Barangay;
use App\Models\Driver;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Mail::fake();
    Storage::fake('local');
});

it('lists the newest Companies and Company Admins first', function () {
    $owner = feedbackUser('super_admin', null);
    $older = Barangay::create(['name' => 'Alpha Older Company', 'is_active' => true]);
    $older->forceFill(['created_at' => now()->subDays(2)])->save();
    $newer = Barangay::create(['name' => 'Zulu Newer Company', 'is_active' => true]);
    $olderAdmin = feedbackUser('admin', $older->id, ['first_name' => 'Aaron', 'last_name' => 'Abad', 'name' => 'Aaron Abad']);
    $olderAdmin->forceFill(['created_at' => now()->subDays(2)])->save();
    feedbackUser('admin', $newer->id, ['first_name' => 'Zed', 'last_name' => 'Zamora', 'name' => 'Zed Zamora']);

    $this->actingAs($owner)->get(route('superadmin.management.companies'))
        ->assertOk()
        ->assertSeeInOrder(['Zulu Newer Company', 'Alpha Older Company']);

    $this->actingAs($owner)->get(route('superadmin.management.admins'))
        ->assertOk()
        ->assertSeeInOrder(['Zamora, Zed', 'Abad, Aaron']);
});

it('shows compact labelled icon actions on the Company Admin list', function () {
    $owner = feedbackUser('super_admin', null);
    $company = Barangay::create(['name' => 'Icon Company', 'is_active' => true]);
    $admin = feedbackUser('admin', $company->id, ['first_name' => 'Ivy', 'last_name' => 'Icon', 'name' => 'Ivy Icon']);
    $admin->forceFill(['email_verified_at' => null])->save();

    $this->actingAs($owner)->get(route('superadmin.management.admins'))
        ->assertOk()
        ->assertSee('owner-icon-btn', false)
        ->assertSee('aria-label="Edit Icon, Ivy"', false)
        ->assertSee('aria-label="Resend confirmation email to Icon, Ivy"', false)
        ->assertSee('aria-label="Archive Icon, Ivy"', false)
        ->assertDontSee('>Resend confirmation</button>', false);
});

it('caps every registration contact field at 11 digits in the shared form script', function () {
    $this->get(route('student.register.create'))
        ->assertOk()
        ->assertSee("var digits = input.value.replace(/\\D/g, '');", false)
        ->assertSee('var nextValue = digits.slice(0, 11);', false);
});

it('requires a Driver address on create, keeps it optional for older Drivers, and preserves it when not sent', function () {
    $company = Barangay::create(['name' => 'Address Company', 'is_active' => true]);
    $admin = feedbackUser('admin', $company->id);
    $payload = [
        'first_name' => 'Ana', 'middle_name' => null, 'last_name' => 'Driver', 'suffix' => null,
        'email' => 'address-driver@example.test', 'password' => 'StrongPass!234', 'password_confirmation' => 'StrongPass!234',
        'contact_number' => '09171234567', 'license_number' => 'A01-00-123456',
        'license_expiry_date' => now()->addYears(2)->toDateString(),
        'license_document' => UploadedFile::fake()->create('license.pdf', 100, 'application/pdf'),
        'bus_id' => null, 'notes' => null, 'is_active' => true,
    ];

    $this->actingAs($admin)->post(route('admin.drivers.store'), $payload)
        ->assertSessionHasErrors(['address' => 'Address is required.']);

    $this->actingAs($admin)->post(route('admin.drivers.store'), $payload + ['address' => "  123  Rizal St.,\n Arayat  "])
        ->assertSessionHasNoErrors();
    $driver = Driver::where('email', 'address-driver@example.test')->firstOrFail();
    expect($driver->address)->toBe('123 Rizal St., Arayat');

    $update = [
        'first_name' => 'Ana', 'middle_name' => null, 'last_name' => 'Driver', 'suffix' => null,
        'email' => 'address-driver@example.test', 'contact_number' => '09171234567', 'license_number' => 'A01-00-123456',
        'license_expiry_date' => $driver->license_expiry_date->toDateString(), 'bus_id' => null, 'notes' => null, 'is_active' => true,
    ];
    $this->actingAs($admin)->put(route('admin.drivers.update', $driver), $update)->assertSessionHasNoErrors();
    expect($driver->fresh()->address)->toBe('123 Rizal St., Arayat');

    $this->actingAs($admin)->put(route('admin.drivers.update', $driver), $update + ['address' => ''])->assertSessionHasNoErrors();
    expect($driver->fresh()->address)->toBeNull();

    $this->actingAs($admin)->get(route('admin.drivers.create'))
        ->assertSeeInOrder(['for="license_document"', 'for="address"', 'for="password"', 'for="password_confirmation"'], false)
        ->assertSee('autocomplete="street-address"', false);
});

it('confirms Reviewer test accounts on creation so app reviewers can sign in', function () {
    $company = Barangay::create(['name' => 'Reviewer Feedback Company', 'is_active' => true, 'is_test' => true]);
    $admin = feedbackUser('admin', $company->id);

    $this->actingAs($admin)->post(route('admin.reviewer-accounts.store'), [
        'account_type' => 'student', 'first_name' => 'Rev', 'middle_name' => null, 'last_name' => 'Student', 'suffix' => null,
        'email' => 'reviewer-feedback@example.test', 'password' => 'Reviewer1234!', 'password_confirmation' => 'Reviewer1234!',
        'contact_number' => '09171234567', 'student_id_number' => 'REV-2026-900', 'course' => 'TEST', 'year_level' => 'TEST',
    ])->assertSessionHasNoErrors();

    expect(User::where('email', 'reviewer-feedback@example.test')->firstOrFail()->hasVerifiedEmail())->toBeTrue();
});

it('can roll the additive Driver address column down and back up on isolated SQLite', function () {
    $migration = require database_path('migrations/2026_10_23_000001_add_address_to_drivers_table.php');

    $migration->down();
    expect(Schema::hasColumn('drivers', 'address'))->toBeFalse()
        ->and(Schema::hasColumn('drivers', 'license_expiry_date'))->toBeTrue();

    $migration->up();
    expect(Schema::hasColumn('drivers', 'address'))->toBeTrue();
});

function feedbackUser(string $role, ?int $companyId, array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'role' => $role,
        'barangay_id' => $companyId,
        'is_active' => true,
        'is_approved' => true,
        'approval_status' => 'approved',
        'privacy_terms_accepted_at' => now(),
        'privacy_terms_version' => config('privacy.terms_version'),
    ], $overrides));
}
