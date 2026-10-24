<?php

use App\Models\Barangay;
use App\Models\Bus;
use App\Models\ContactRequest;
use App\Models\Driver;
use App\Models\ParentModel;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('offers 6th Year for College students', function () {
    expect(Student::YEAR_LEVELS)->toBe(['1st Year', '2nd Year', '3rd Year', '4th Year', '5th Year', '6th Year']);

    $this->get(route('student.register.create'))
        ->assertOk()
        ->assertSeeInOrder(['<option value="5th Year"', '<option value="6th Year"'], false);
});

it('lets a pending or rejected Student and Parent open their own school proof, and nobody else unapproved', function () {
    Storage::fake('local');
    Storage::disk('local')->put('student_id_photos/pending-proof.png', 'student proof');
    Storage::disk('local')->put('parent_proof_documents/pending-proof.png', 'parent proof');
    $company = Barangay::create(['name' => 'Pending Proof Company', 'is_active' => true]);

    $studentUser = followUpUser('student', $company->id, ['is_approved' => false, 'approval_status' => 'pending']);
    $student = followUpStudent($company->id, $studentUser, ['student_id_photo' => 'student_id_photos/pending-proof.png']);
    $parentUser = followUpUser('parent', $company->id, ['is_approved' => false, 'approval_status' => 'rejected']);
    $parent = ParentModel::create([
        'user_id' => $parentUser->id, 'barangay_id' => $company->id, 'full_name' => 'Pending Parent', 'email' => $parentUser->email,
        'contact_number' => '09179876543', 'student_id_number' => $student->student_id_number, 'relationship' => 'Guardian',
        'proof_document' => 'parent_proof_documents/pending-proof.png', 'status' => 'rejected', 'is_approved' => false,
    ]);

    $this->actingAs($studentUser)->get(route('files.student-id', $student))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->actingAs($parentUser)->get(route('files.parent-proof', $parent))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

    // Another unapproved Student and an unapproved Company Admin still cannot open them.
    $otherStudent = followUpUser('student', $company->id, ['is_approved' => false, 'approval_status' => 'pending']);
    $this->actingAs($otherStudent)->get(route('files.student-id', $student))->assertForbidden();
    $unapprovedAdmin = followUpUser('admin', $company->id, ['is_approved' => false, 'approval_status' => 'pending']);
    $this->actingAs($unapprovedAdmin)->get(route('files.student-id', $student))->assertForbidden();
    $this->actingAs($unapprovedAdmin)->get(route('files.parent-proof', $parent))->assertForbidden();

    // An unconfirmed email or an inactive account still blocks the owner.
    $studentUser->forceFill(['email_verified_at' => null])->save();
    $this->actingAs($studentUser)->get(route('files.student-id', $student))->assertForbidden();
    $parentUser->forceFill(['is_active' => false])->save();
    $this->actingAs($parentUser)->get(route('files.parent-proof', $parent))->assertForbidden();
});

it('answers email availability with the same tables as each form\'s unique rule', function () {
    $company = Barangay::create(['name' => 'Availability Company', 'is_active' => true]);
    followUpUser('admin', $company->id, ['email' => 'taken-user@example.test']);
    $archived = followUpUser('admin', $company->id, ['email' => 'archived-user@example.test']);
    $archived->delete();
    // A Driver row whose email differs from its login account, so the email exists only in drivers.
    $driverUser = followUpUser('driver', $company->id, ['email' => 'driver-login@example.test']);
    Driver::create(['user_id' => $driverUser->id, 'barangay_id' => $company->id, 'full_name' => 'Only In Drivers', 'email' => 'driver-only@example.test',
        'contact_number' => '09170000001', 'license_number' => 'A01-00-000001', 'is_active' => true]);
    followUpStudent($company->id, null, ['email' => 'student-only@example.test']);

    $check = fn (string $email, string $scope) => $this->postJson(route('account.email-availability'), ['email' => $email, 'scope' => $scope])
        ->assertOk()->json('available');

    expect($check('free@example.test', 'student'))->toBeTrue()
        ->and($check('TAKEN-user@example.test ', 'account'))->toBeFalse()
        ->and($archived->trashed())->toBeTrue()
        ->and($check('archived-user@example.test', 'account'))->toBeFalse()
        ->and($check('driver-only@example.test', 'driver'))->toBeFalse()
        ->and($check('driver-only@example.test', 'account'))->toBeTrue()
        ->and($check('student-only@example.test', 'student'))->toBeFalse()
        ->and($check('student-only@example.test', 'reviewer'))->toBeFalse()
        ->and($check('student-only@example.test', 'parent'))->toBeTrue();

    $this->postJson(route('account.email-availability'), ['email' => 'free@example.test', 'scope' => 'everything'])->assertUnprocessable();
    $this->postJson(route('account.email-availability'), ['email' => 'not-an-email', 'scope' => 'student'])->assertUnprocessable();
    $this->get('/account/email-availability')->assertMethodNotAllowed();
});

it('tags each account email field with its uniqueness rule and keeps the own email exempt on edits', function () {
    $this->get(route('student.register.create'))->assertOk()->assertSee('data-email-availability-scope="student"', false);
    $this->get(route('parent.register.create'))->assertOk()->assertSee('data-email-availability-scope="parent"', false);
    $this->get(route('password.request'))->assertOk()->assertDontSee('data-email-availability-scope', false);

    $company = Barangay::create(['name' => 'Tagged Company', 'is_active' => true]);
    $admin = followUpUser('admin', $company->id);
    $driver = followUpDriver($company, 'tagged-driver@example.test');

    $this->actingAs($admin)->get(route('admin.drivers.create'))->assertOk()->assertSee('data-email-availability-scope="driver"', false);
    $this->actingAs($admin)->get(route('admin.drivers.edit', $driver))->assertOk()
        ->assertSee('data-email-availability-scope="driver"', false)
        ->assertSee('data-current-email="tagged-driver@example.test"', false);
});

it('shows live phone feedback in the shared form script', function () {
    $this->get(route('student.register.create'))
        ->assertOk()
        ->assertSee('function validateContactNumber(input, finished)', false)
        ->assertSee("var contactNumberMessage = 'Must start with 09 and be exactly 11 digits.';", false)
        ->assertSee('function checkEmailAvailability(email)', false);
});

it('places Address beside the License Document and the two password fields side by side', function () {
    $company = Barangay::create(['name' => 'Layout Company', 'is_active' => true]);
    $admin = followUpUser('admin', $company->id);
    $driver = followUpDriver($company, 'layout-driver@example.test');

    foreach ([route('admin.drivers.create'), route('admin.drivers.edit', $driver)] as $url) {
        $this->actingAs($admin)->get($url)->assertOk()->assertSeeInOrder([
            'for="license_number"', 'for="license_expiry_date"', 'for="license_document"', 'for="address"',
            'for="password"', 'for="password_confirmation"', 'for="bus_id"',
        ], false);
    }
});

it('greys out buses that already have another Driver but keeps the Driver\'s own bus selectable', function () {
    $company = Barangay::create(['name' => 'Bus Picker Company', 'is_active' => true]);
    $admin = followUpUser('admin', $company->id);
    $takenBus = Bus::create(['barangay_id' => $company->id, 'bus_name' => 'Taken Bus', 'plate_number' => 'TKN-001', 'status' => 'available', 'capacity' => 20]);
    $freeBus = Bus::create(['barangay_id' => $company->id, 'bus_name' => 'Free Bus', 'plate_number' => 'FRE-001', 'status' => 'available', 'capacity' => 20]);
    $owner = followUpDriver($company, 'bus-owner@example.test', ['full_name' => 'Owner Driver', 'bus_id' => $takenBus->id]);
    $other = followUpDriver($company, 'bus-other@example.test', ['full_name' => 'Other Driver']);

    $create = $this->actingAs($admin)->get(route('admin.drivers.create'))->assertOk()->getContent();
    expect($create)->toMatch('/<option value="'.$takenBus->id.'"\s+disabled>[^<]*Assigned to Owner Driver/')
        ->and($create)->toMatch('/<option value="'.$freeBus->id.'"\s*>/');

    $ownEdit = $this->actingAs($admin)->get(route('admin.drivers.edit', $owner))->assertOk()->getContent();
    expect($ownEdit)->toMatch('/<option value="'.$takenBus->id.'" selected\s*>/')
        ->and($ownEdit)->not->toContain('Assigned to Owner Driver');

    $otherEdit = $this->actingAs($admin)->get(route('admin.drivers.edit', $other))->assertOk()->getContent();
    expect($otherEdit)->toMatch('/<option value="'.$takenBus->id.'"\s+disabled>[^<]*Assigned to Owner Driver/');

    // The server check is still the final guard.
    $this->actingAs($admin)->put(route('admin.drivers.update', $other), [
        'first_name' => 'Other', 'middle_name' => null, 'last_name' => 'Driver', 'suffix' => null, 'email' => 'bus-other@example.test',
        'contact_number' => '09170000002', 'license_number' => $other->license_number,
        'license_expiry_date' => $other->license_expiry_date->toDateString(), 'bus_id' => $takenBus->id, 'notes' => null, 'is_active' => true,
    ])->assertSessionHasErrors(['bus_id' => 'That bus is already assigned to another driver.']);
});

it('applies the 09 / 11-digit rule and live feedback to the optional welcome contact phone', function () {
    config()->set('features.public_contact_requests', true);
    Mail::fake();
    $request = fn (array $overrides) => array_merge([
        'barangay_office_name' => 'Phone Rule Office', 'contact_person' => 'Maria Santos',
        'email' => '', 'phone' => '', 'message' => 'Please contact us about access.',
    ], $overrides);

    $this->get('/')->assertOk()
        ->assertSee('data-registration-form', false)
        ->assertSee('data-mobile-number', false)
        ->assertSee("input[name=\"contact_number\"], input[data-mobile-number]", false)
        ->assertSee('Optional. Must start with 09 and be exactly 11 digits.');

    // Each post comes from its own address so the existing contact-request rate limit (3 per 10 minutes) stays out of the way.
    foreach (['08054543534', '0917123456', '091712345678', 'not a number'] as $index => $badPhone) {
        $this->withServerVariables(['REMOTE_ADDR' => '10.20.0.'.($index + 1)])
            ->from('/#contact-us')->post(route('contact-requests.store'), $request(['phone' => $badPhone]))
            ->assertRedirect('/#contact-us')
            ->assertSessionHasErrors(['phone' => 'Phone must start with 09 and be exactly 11 digits.']);
    }
    expect(ContactRequest::count())->toBe(0);

    $this->withServerVariables(['REMOTE_ADDR' => '10.20.0.10'])
        ->post(route('contact-requests.store'), $request(['phone' => '+63 917 123 4567']))->assertSessionHasNoErrors();
    $this->withServerVariables(['REMOTE_ADDR' => '10.20.0.11'])
        ->post(route('contact-requests.store'), $request(['phone' => '', 'email' => 'maria@example.test']))->assertSessionHasNoErrors();

    expect(ContactRequest::orderBy('id')->pluck('phone')->all())->toBe(['09171234567', null]);
});

function followUpUser(string $role, ?int $companyId, array $overrides = []): User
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

function followUpStudent(int $companyId, ?User $user, array $overrides = []): Student
{
    return Student::create(array_merge([
        'user_id' => $user?->id,
        'barangay_id' => $companyId,
        'student_id_number' => 'FU-'.fake()->unique()->numberBetween(10000, 99999),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Follow Up Student',
        'email' => $user?->email ?? 'fu-student-'.fake()->unique()->numberBetween(10000, 99999).'@example.test',
        'contact_number' => '09171234567',
        'status' => 'pending',
        'is_approved' => false,
    ], $overrides));
}

function followUpDriver(Barangay $company, string $email, array $overrides = []): Driver
{
    $user = followUpUser('driver', $company->id, ['email' => $email]);

    return Driver::create(array_merge([
        'user_id' => $user->id,
        'barangay_id' => $company->id,
        'full_name' => 'Follow Up Driver',
        'email' => $email,
        'contact_number' => '09170000002',
        'license_number' => 'A01-00-'.fake()->unique()->numberBetween(100000, 999999),
        'license_expiry_date' => now()->addYears(2)->toDateString(),
        'is_active' => true,
    ], $overrides));
}
