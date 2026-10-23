<?php

use App\Mail\AccountVerificationMail;
use App\Models\Barangay;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\ParentModel;
use App\Models\Student;
use App\Models\Trip;
use App\Models\User;
use App\Services\NotificationEventService;
use App\Support\AccountEmailVerification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Mail::fake();
    Storage::fake('local');
});

it('emails a registration confirmation and keeps the Student hidden from the Company until confirmed', function () {
    $company = accountCompany();
    $admin = accountUser('admin', $company->id);

    $this->post(route('student.register.store'), accountStudentPayload($company))
        ->assertRedirect(route('login'))
        ->assertSessionHas('email_unconfirmed', true)
        ->assertSessionHas('status', fn (string $status): bool => str_contains($status, 'We sent a confirmation email to new-student@example.test'));

    $user = User::where('email', 'new-student@example.test')->firstOrFail();
    $student = Student::where('user_id', $user->id)->firstOrFail();
    expect($user->hasVerifiedEmail())->toBeFalse();

    Mail::assertSent(AccountVerificationMail::class, fn (AccountVerificationMail $mail): bool => $mail->hasTo('new-student@example.test')
        && $mail->purpose === AccountVerificationMail::PURPOSE_REGISTRATION
        && str_contains($mail->verificationUrl, "/account/confirm-email/{$user->id}/"));

    // Hidden from the Company Admin, with no alert yet.
    $this->actingAs($admin)->get(route('admin.students.index'))->assertOk()->assertDontSee('New Student');
    $this->actingAs($admin)->get(route('admin.students.show', $student))->assertNotFound();
    $this->actingAs($admin)->post(route('admin.students.approve', $student))->assertNotFound();
    expect($student->fresh()->status)->toBe('pending');
    $this->assertDatabaseMissing('notification_events', ['student_id' => $student->id]);

    auth()->logout();

    // The Student cannot log in yet and is offered the resend form.
    $this->post(route('login'), ['email' => 'new-student@example.test', 'password' => 'StrongPass!234'])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => AccountEmailVerification::ACCOUNT_BLOCKED_MESSAGE])
        ->assertSessionHas('email_unconfirmed', true);
    $this->assertGuest();
    $this->get(route('login'))->assertSee('data-resend-confirmation-form', false);
});

it('confirms the Student email, then shows the registration to the Company and alerts its admins', function () {
    $company = accountCompany();
    $admin = accountUser('admin', $company->id);
    $this->post(route('student.register.store'), accountStudentPayload($company));
    $user = User::where('email', 'new-student@example.test')->firstOrFail();
    $student = Student::where('user_id', $user->id)->firstOrFail();

    $this->get(AccountEmailVerification::url($user))
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', 'Your email address has been confirmed. Your registration is now under review by your Company. You may log in to follow its status.');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $this->assertDatabaseHas('notification_events', [
        'student_id' => $student->id,
        'user_id' => $admin->id,
        'type' => NotificationEventService::TYPE_STUDENT_REGISTRATION_ALERT,
    ]);

    // A second click does not alert again.
    $this->get(AccountEmailVerification::url($user->fresh()));
    expect(DB::table('notification_events')->where('student_id', $student->id)->count())->toBe(1);

    $this->actingAs($admin)->get(route('admin.students.index'))->assertOk()->assertSee('New Student');
    $this->actingAs($admin)->post(route('admin.students.approve', $student))->assertRedirect();
    expect($student->fresh()->status)->toBe('approved');

    auth()->logout();
    $this->post(route('login'), ['email' => 'new-student@example.test', 'password' => 'StrongPass!234'])
        ->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($user->fresh());
});

it('applies the same confirm-first flow to Parent registration', function () {
    $company = accountCompany();
    $admin = accountUser('admin', $company->id);
    accountStudentRecord($company, ['student_id_number' => 'PARENT-LINK-01', 'status' => 'approved', 'is_approved' => true]);

    $this->post(route('parent.register.store'), [
        'barangay_id' => $company->id,
        'first_name' => 'Maria',
        'middle_name' => null,
        'last_name' => 'Reyes',
        'suffix' => null,
        'email' => 'new-parent@example.test',
        'password' => 'StrongPass!234',
        'password_confirmation' => 'StrongPass!234',
        'contact_number' => '09181234567',
        'student_id_number' => 'PARENT-LINK-01',
        'relationship' => 'Mother',
        'proof_document' => UploadedFile::fake()->create('proof.pdf', 100, 'application/pdf'),
        'privacy_terms_agreed' => '1',
    ])->assertRedirect(route('login'))->assertSessionHas('email_unconfirmed', true);

    $user = User::where('email', 'new-parent@example.test')->firstOrFail();
    $parent = ParentModel::where('user_id', $user->id)->firstOrFail();
    $this->actingAs($admin)->get(route('admin.parents.index'))->assertDontSee('new-parent@example.test');
    $this->actingAs($admin)->post(route('admin.parents.approve', $parent))->assertNotFound();
    auth()->logout();

    $this->get(AccountEmailVerification::url($user))->assertSessionHas('status', fn (string $status): bool => str_contains($status, 'under review'));
    $this->actingAs($admin)->get(route('admin.parents.index'))->assertSee('new-parent@example.test');
    $this->assertDatabaseHas('notification_events', ['parent_id' => $parent->id, 'user_id' => $admin->id]);
});

it('counts only visible registrations on the Company Admin dashboard and keeps older unlinked records', function () {
    $company = accountCompany();
    $admin = accountUser('admin', $company->id);
    accountStudentRecord($company, ['student_id_number' => 'CONFIRMED-01'], verified: true);
    accountStudentRecord($company, ['student_id_number' => 'UNCONFIRMED-01'], verified: false);
    accountStudentRecord($company, ['student_id_number' => 'APPROVED-01', 'status' => 'approved', 'is_approved' => true], verified: false);
    Student::create(['barangay_id' => $company->id, 'student_id_number' => 'NO-USER-01', 'full_name' => 'Legacy Without User', 'status' => 'pending', 'is_approved' => false]);

    expect(Student::where('barangay_id', $company->id)->visibleToCompany()->pluck('student_id_number')->sort()->values()->all())
        ->toBe(['APPROVED-01', 'CONFIRMED-01', 'NO-USER-01']);

    $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertViewHas('totalStudents', 3);
});

it('lets anyone resend a confirmation without revealing whether the account exists', function () {
    $company = accountCompany();
    $unconfirmed = accountUser('student', $company->id, verified: false);
    $confirmed = accountUser('parent', $company->id);
    $superAdmin = accountUser('super_admin', null, verified: false);
    $neutral = 'If that email still needs to be confirmed, a new confirmation email was sent. Check your inbox and Spam folder.';

    foreach ([$unconfirmed->email, $confirmed->email, $superAdmin->email, 'nobody@example.test'] as $email) {
        $this->post(route('account.verification.resend'), ['email' => strtoupper($email)])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', $neutral);
    }

    Mail::assertSent(AccountVerificationMail::class, 1);
    Mail::assertSent(AccountVerificationMail::class, fn (AccountVerificationMail $mail): bool => $mail->hasTo($unconfirmed->email));
});

it('requires a newly created Driver to confirm before web or mobile login', function () {
    $company = accountCompany();
    $admin = accountUser('admin', $company->id);

    $this->actingAs($admin)->post(route('admin.drivers.store'), accountDriverPayload())
        ->assertRedirect(route('admin.drivers.index'))
        ->assertSessionHas('success', 'Driver account created successfully. A confirmation email was sent; the Driver must click Confirm Email before the first login.');

    $user = User::where('email', 'new-driver@example.test')->firstOrFail();
    expect($user->hasVerifiedEmail())->toBeFalse();
    Mail::assertSent(AccountVerificationMail::class, fn (AccountVerificationMail $mail): bool => $mail->purpose === AccountVerificationMail::PURPOSE_DRIVER_CREATED);

    $this->actingAs($admin)->get(route('admin.drivers.index'))
        ->assertSee('data-driver-email-unconfirmed', false)
        ->assertSee(route('admin.drivers.resend-verification', Driver::where('user_id', $user->id)->first()), false);
    $this->actingAs($admin)->post(route('admin.drivers.resend-verification', Driver::where('user_id', $user->id)->first()))
        ->assertSessionHas('success', 'A new confirmation email was sent to new-driver@example.test.');
    auth()->logout();

    $this->post(route('login'), ['email' => 'new-driver@example.test', 'password' => 'StrongPass!234'])
        ->assertSessionHasErrors(['email' => AccountEmailVerification::ACCOUNT_BLOCKED_MESSAGE]);
    $this->postJson('/api/mobile/login', ['email' => 'new-driver@example.test', 'password' => 'StrongPass!234'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email' => AccountEmailVerification::MOBILE_ACCOUNT_BLOCKED_MESSAGE]);

    $this->get(AccountEmailVerification::url($user))->assertSessionHas('status', 'Your email address has been confirmed. You may now log in.');
    $this->post(route('login'), ['email' => 'new-driver@example.test', 'password' => 'StrongPass!234'])->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($user->fresh());
});

it('re-requires confirmation when the Company Admin changes a Driver email, but not during an active Trip', function () {
    $company = accountCompany();
    $admin = accountUser('admin', $company->id);
    $this->actingAs($admin)->post(route('admin.drivers.store'), accountDriverPayload());
    $driver = Driver::where('email', 'new-driver@example.test')->firstOrFail();
    $driver->user->markEmailAsVerified();
    $driver->user->createToken('phone', ['mobile:driver']);
    $payload = fn (array $overrides) => array_merge([
        'first_name' => 'New', 'middle_name' => null, 'last_name' => 'Driver', 'suffix' => null,
        'email' => 'new-driver@example.test', 'contact_number' => '09171234567', 'license_number' => 'A01-00-123456',
        'license_expiry_date' => $driver->license_expiry_date->toDateString(), 'address' => $driver->address,
        'bus_id' => null, 'notes' => null, 'is_active' => true,
    ], $overrides);

    $bus = Bus::create(['barangay_id' => $company->id, 'bus_name' => 'Account Bus', 'plate_number' => 'ACC-' . fake()->unique()->numberBetween(1000, 9999), 'status' => 'available']);
    $trip = Trip::create(['barangay_id' => $company->id, 'driver_id' => $driver->id, 'bus_id' => $bus->id, 'trip_status' => 'active', 'trip_direction' => 'outbound', 'started_at' => now()]);
    $this->actingAs($admin)->from(route('admin.drivers.edit', $driver))
        ->put(route('admin.drivers.update', $driver), $payload(['email' => 'changed-driver@example.test']))
        ->assertSessionHasErrors('email');
    expect($driver->fresh()->email)->toBe('new-driver@example.test');

    $trip->update(['trip_status' => 'ended', 'ended_at' => now()]);
    $this->actingAs($admin)->put(route('admin.drivers.update', $driver), $payload(['email' => 'changed-driver@example.test']))
        ->assertSessionHas('success', fn (string $message): bool => str_contains($message, 'confirmation email was sent to the new address'));

    $user = $driver->user->fresh();
    expect($user->email)->toBe('changed-driver@example.test')
        ->and($user->hasVerifiedEmail())->toBeFalse()
        ->and($user->tokens()->count())->toBe(0);
    Mail::assertSent(AccountVerificationMail::class, fn (AccountVerificationMail $mail): bool => $mail->hasTo('changed-driver@example.test')
        && $mail->purpose === AccountVerificationMail::PURPOSE_EMAIL_CHANGED);
});

it('signs a pending Student out to confirm a changed email after editing the registration', function () {
    $company = accountCompany();
    $student = accountStudentRecord($company, ['student_id_number' => 'EDIT-EMAIL-01'], verified: true);

    $this->actingAs($student->user)
        ->put(route('student.registration.update'), [
            'barangay_id' => $company->id,
            'first_name' => 'Edit',
            'middle_name' => null,
            'last_name' => 'Student',
            'suffix' => null,
            'email' => 'edited-student@example.test',
            'contact_number' => '09171234567',
            'student_id_number' => 'EDIT-EMAIL-01',
            'education_level' => 'college',
            'course' => 'BSIT',
            'year_level' => '1st Year',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHas('email_unconfirmed', true);

    $this->assertGuest();
    expect($student->user->fresh()->hasVerifiedEmail())->toBeFalse();
    Mail::assertSent(AccountVerificationMail::class, fn (AccountVerificationMail $mail): bool => $mail->hasTo('edited-student@example.test'));
});

it('renders the registration confirmation email with the review explanation', function () {
    $html = (new AccountVerificationMail('Juan Dela Cruz', 'student', 'Safe Transport', 'https://example.test/confirm', 'https://example.test/login', AccountVerificationMail::PURPOSE_REGISTRATION))->render();

    expect($html)->toContain('Thank You for Registering')
        ->toContain('will be')
        ->toContain('sent to Safe Transport for review')
        ->toContain('Confirm Email &amp; Activate Account')
        ->toContain('expires in 72 hours');
    expect((new AccountVerificationMail('Juan', 'student', 'Safe Transport', 'u', 'l', AccountVerificationMail::PURPOSE_REGISTRATION))->envelope()->subject)
        ->toBe('Confirm Your Email to Complete Your Registration');
});

it('backfills only existing unconfirmed Students, Parents, and Drivers', function () {
    $company = accountCompany();
    $student = accountUser('student', $company->id, verified: false);
    $parent = accountUser('parent', $company->id, verified: false);
    $driver = accountUser('driver', $company->id, verified: false);
    $superAdmin = accountUser('super_admin', null, verified: false);
    $admin = accountUser('admin', $company->id, verified: false);

    $migration = require database_path('migrations/2026_10_23_000002_mark_existing_students_parents_drivers_email_verified.php');
    $migration->up();

    expect($student->fresh()->hasVerifiedEmail())->toBeTrue()
        ->and($parent->fresh()->hasVerifiedEmail())->toBeTrue()
        ->and($driver->fresh()->hasVerifiedEmail())->toBeTrue()
        ->and($superAdmin->fresh()->email_verified_at)->toBeNull()
        ->and($admin->fresh()->email_verified_at)->toBeNull();
});

function accountCompany(): Barangay
{
    return Barangay::create([
        'name' => 'Account Company ' . fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
    ]);
}

function accountUser(string $role, ?int $companyId, bool $verified = true): User
{
    $factory = User::factory();

    return ($verified ? $factory : $factory->unverified())->create([
        'role' => $role,
        'barangay_id' => $companyId,
        'is_active' => true,
        'is_approved' => true,
        'approval_status' => 'approved',
        'privacy_terms_accepted_at' => now(),
        'privacy_terms_version' => config('privacy.terms_version'),
    ]);
}

function accountStudentPayload(Barangay $company, array $overrides = []): array
{
    return array_merge([
        'barangay_id' => $company->id,
        'first_name' => 'New',
        'middle_name' => null,
        'last_name' => 'Student',
        'suffix' => null,
        'email' => 'new-student@example.test',
        'password' => 'StrongPass!234',
        'password_confirmation' => 'StrongPass!234',
        'contact_number' => '09171234567',
        'student_id_number' => '202399001',
        'education_level' => 'college',
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'student_id_photo' => UploadedFile::fake()->create('student-id.jpg', 100, 'image/jpeg'),
        'privacy_terms_agreed' => '1',
    ], $overrides);
}

function accountStudentRecord(Barangay $company, array $overrides = [], bool $verified = true): Student
{
    $user = accountUser('student', $company->id, $verified);
    $user->update(['approval_status' => $overrides['status'] ?? 'pending', 'is_approved' => $overrides['is_approved'] ?? false]);

    return Student::create(array_merge([
        'user_id' => $user->id,
        'barangay_id' => $company->id,
        'full_name' => $user->name,
        'email' => $user->email,
        'contact_number' => '09171234567',
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'student_id_photo' => 'student_id_photos/current.jpg',
        'status' => 'pending',
        'is_approved' => false,
    ], $overrides));
}

function accountDriverPayload(): array
{
    return [
        'first_name' => 'New',
        'middle_name' => null,
        'last_name' => 'Driver',
        'suffix' => null,
        'email' => 'new-driver@example.test',
        'password' => 'StrongPass!234',
        'password_confirmation' => 'StrongPass!234',
        'contact_number' => '09171234567',
        'license_number' => 'A01-00-123456',
        'license_expiry_date' => now()->addYears(3)->toDateString(),
        'address' => '123 Rizal St., Arayat, Pampanga',
        'license_document' => UploadedFile::fake()->create('license.pdf', 100, 'application/pdf'),
        'bus_id' => null,
        'notes' => null,
        'is_active' => true,
    ];
}
