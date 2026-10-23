<?php

use App\Models\Barangay;
use App\Models\ParentModel;
use App\Models\Student;
use App\Models\User;
use App\Services\FcmService;
use App\Services\NotificationEventService;
use App\Support\AccountEmailVerification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('accepts a student id school proof upload under 10mb', function () {
    Storage::fake('local');

    $barangay = registrationUploadBarangay();
    $payload = studentRegistrationPayload($barangay, [
        'student_id_photo' => UploadedFile::fake()->create('student-id.jpg', 5000, 'image/jpeg'),
    ]);

    $this->post(route('student.register.store'), $payload)
        ->assertRedirect(route('login'))
        ->assertSessionHasNoErrors();

    $student = Student::where('student_id_number', $payload['student_id_number'])->first();

    expect($student)->not->toBeNull();
    Storage::disk('local')->assertExists($student->student_id_photo);
});

it('accepts a ten digit student id number beginning with 20', function () {
    Storage::fake('local');

    $barangay = registrationUploadBarangay();
    $payload = studentRegistrationPayload($barangay, [
        'student_id_number' => '2012345678',
    ]);

    $this->post(route('student.register.store'), $payload)
        ->assertRedirect(route('login'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('students', [
        'student_id_number' => '2012345678',
    ]);
});

it('accepts a cropped cor pdf as the student school proof', function () {
    Storage::fake('local');

    $barangay = registrationUploadBarangay();
    $payload = studentRegistrationPayload($barangay, [
        'student_id_photo' => UploadedFile::fake()->create('cropped-cor-general-information.pdf', 5000, 'application/pdf'),
    ]);

    $this->post(route('student.register.store'), $payload)
        ->assertRedirect(route('login'))
        ->assertSessionHasNoErrors();

    $student = Student::where('student_id_number', $payload['student_id_number'])->firstOrFail();

    Storage::disk('local')->assertExists($student->student_id_photo);
});

it('explains the minimal student id or cropped cor school proof requirement', function () {
    $this->get(route('student.register.create'))
        ->assertOk()
        ->assertSee('Student ID or Cropped COR')
        ->assertSee('Student General Information/header section')
        ->assertSee('grades, subjects, units, schedules, payment details')
        ->assertSee('data-private-file-label="school proof document"', false)
        ->assertSee('<strong>10MB</strong>', false);
});

it('explains the minimal linked student school proof for parent registration', function () {
    $this->get(route('parent.register.create'))
        ->assertOk()
        ->assertSee("Child's Student ID or Cropped COR", false)
        ->assertSee('Student General Information/header section')
        ->assertSee('data-private-file-label="linked Student school proof"', false)
        ->assertSee('<strong>Crop or cover grades, subjects, units, schedules, payment details, and other unnecessary information.</strong>', false);
});

it('notifies only active approved same barangay admins when a student registers', function () {
    Storage::fake('local');

    $barangay = registrationUploadBarangay();
    $sameBarangayAdmin = registrationUploadAdmin($barangay->id, 'student-registration-admin@example.test');
    $inactiveAdmin = registrationUploadAdmin($barangay->id, 'inactive-student-registration-admin@example.test', [
        'is_active' => false,
    ]);
    $otherBarangay = registrationUploadBarangay();
    $otherBarangayAdmin = registrationUploadAdmin($otherBarangay->id, 'other-student-registration-admin@example.test');
    $superAdmin = registrationUploadUser('super_admin', $barangay->id);
    $driver = registrationUploadUser('driver', $barangay->id);
    $parent = registrationUploadUser('parent', $barangay->id);
    $payload = studentRegistrationPayload($barangay, [
        'first_name' => 'New',
        'middle_name' => 'Student',
        'last_name' => 'Alert',
        'email' => 'new-student-alert@example.test',
    ]);

    $this->mock(FcmService::class, function ($mock) use ($sameBarangayAdmin, $inactiveAdmin, $otherBarangayAdmin, $superAdmin, $driver, $parent): void {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $userId === $sameBarangayAdmin->id
                && $title === 'New Student Registration'
                && $body === 'New Student Registration: New Student Alert - Pending Approval'
                && $data['type'] === NotificationEventService::TYPE_STUDENT_REGISTRATION_ALERT
                && $data['student_id'] !== ''
                && $data['click_action'] === route('admin.students.index', absolute: false)
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);

        $mock->shouldReceive('sendToUser')
            ->withArgs(fn ($userId) => in_array($userId, [
                $inactiveAdmin->id,
                $otherBarangayAdmin->id,
                $superAdmin->id,
                $driver->id,
                $parent->id,
            ], true))
            ->never();
    });

    $this->post(route('student.register.store'), $payload)
        ->assertRedirect(route('login'))
        ->assertSessionHasNoErrors();

    $student = Student::where('email', 'new-student-alert@example.test')->firstOrFail();

    // The Company Admin is alerted only after the registrant confirms their email.
    $this->assertDatabaseMissing('notification_events', ['student_id' => $student->id]);
    $this->get(AccountEmailVerification::url($student->user))->assertRedirect(route('login'));

    $this->assertDatabaseHas('notification_events', [
        'barangay_id' => $barangay->id,
        'student_id' => $student->id,
        'user_id' => $sameBarangayAdmin->id,
        'type' => NotificationEventService::TYPE_STUDENT_REGISTRATION_ALERT,
        'dedupe_key' => "student_registration:{$student->id}:user:{$sameBarangayAdmin->id}:type:student_registration_alert",
    ]);

    foreach ([$inactiveAdmin, $otherBarangayAdmin, $superAdmin, $driver, $parent] as $excludedUser) {
        $this->assertDatabaseMissing('notification_events', [
            'user_id' => $excludedUser->id,
            'type' => NotificationEventService::TYPE_STUDENT_REGISTRATION_ALERT,
        ]);
    }
});

it('rejects a student registration id upload over 10mb', function () {
    Storage::fake('local');

    $barangay = registrationUploadBarangay();

    $this->from(route('student.register.create'))
        ->post(route('student.register.store'), studentRegistrationPayload($barangay, [
            'student_id_photo' => UploadedFile::fake()->create('student-id.jpg', 10241, 'image/jpeg'),
        ]))
        ->assertRedirect(route('student.register.create'))
        ->assertSessionHasErrors('student_id_photo');
});

it('rejects disallowed student registration id upload file types', function () {
    Storage::fake('local');

    $barangay = registrationUploadBarangay();

    $this->from(route('student.register.create'))
        ->post(route('student.register.store'), studentRegistrationPayload($barangay, [
            'student_id_photo' => UploadedFile::fake()->create('student-id.txt', 100, 'text/plain'),
        ]))
        ->assertRedirect(route('student.register.create'))
        ->assertSessionHasErrors('student_id_photo');
});

it('accepts a parent registration proof document under 10mb with allowed pdf type', function () {
    Storage::fake('local');

    $context = parentRegistrationUploadContext();
    $payload = parentRegistrationPayload($context['barangay'], $context['student'], [
        'proof_document' => UploadedFile::fake()->create('proof-document.pdf', 5000, 'application/pdf'),
    ]);

    $this->post(route('parent.register.store'), $payload)
        ->assertRedirect(route('login'))
        ->assertSessionHasNoErrors();

    $parent = ParentModel::where('email', $payload['email'])->first();

    expect($parent)->not->toBeNull();
    Storage::disk('local')->assertExists($parent->proof_document);
});

it('notifies only active approved same barangay admins when a parent registers', function () {
    Storage::fake('local');

    $context = parentRegistrationUploadContext();
    $sameBarangayAdmin = registrationUploadAdmin($context['barangay']->id, 'parent-registration-admin@example.test');
    $inactiveAdmin = registrationUploadAdmin($context['barangay']->id, 'inactive-parent-registration-admin@example.test', [
        'is_active' => false,
    ]);
    $otherBarangay = registrationUploadBarangay();
    $otherBarangayAdmin = registrationUploadAdmin($otherBarangay->id, 'other-parent-registration-admin@example.test');
    $superAdmin = registrationUploadUser('super_admin', $context['barangay']->id);
    $driver = registrationUploadUser('driver', $context['barangay']->id);
    $studentUser = registrationUploadUser('student', $context['barangay']->id);
    $payload = parentRegistrationPayload($context['barangay'], $context['student'], [
        'first_name' => 'New',
        'middle_name' => 'Parent',
        'last_name' => 'Alert',
        'email' => 'new-parent-alert@example.test',
    ]);

    $this->mock(FcmService::class, function ($mock) use ($sameBarangayAdmin, $inactiveAdmin, $otherBarangayAdmin, $superAdmin, $driver, $studentUser): void {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $userId === $sameBarangayAdmin->id
                && $title === 'New Parent Registration'
                && $body === 'New Parent Registration: New Parent Alert - Pending Approval'
                && $data['type'] === NotificationEventService::TYPE_PARENT_REGISTRATION_ALERT
                && $data['parent_id'] !== ''
                && $data['click_action'] === route('admin.parents.index', absolute: false)
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);

        $mock->shouldReceive('sendToUser')
            ->withArgs(fn ($userId) => in_array($userId, [
                $inactiveAdmin->id,
                $otherBarangayAdmin->id,
                $superAdmin->id,
                $driver->id,
                $studentUser->id,
            ], true))
            ->never();
    });

    $this->post(route('parent.register.store'), $payload)
        ->assertRedirect(route('login'))
        ->assertSessionHasNoErrors();

    $parent = ParentModel::where('email', 'new-parent-alert@example.test')->firstOrFail();

    // The Company Admin is alerted only after the registrant confirms their email.
    $this->assertDatabaseMissing('notification_events', ['parent_id' => $parent->id]);
    $this->get(AccountEmailVerification::url($parent->user))->assertRedirect(route('login'));

    $this->assertDatabaseHas('notification_events', [
        'barangay_id' => $context['barangay']->id,
        'parent_id' => $parent->id,
        'user_id' => $sameBarangayAdmin->id,
        'type' => NotificationEventService::TYPE_PARENT_REGISTRATION_ALERT,
        'dedupe_key' => "parent_registration:{$parent->id}:user:{$sameBarangayAdmin->id}:type:parent_registration_alert",
    ]);

    foreach ([$inactiveAdmin, $otherBarangayAdmin, $superAdmin, $driver, $studentUser] as $excludedUser) {
        $this->assertDatabaseMissing('notification_events', [
            'user_id' => $excludedUser->id,
            'type' => NotificationEventService::TYPE_PARENT_REGISTRATION_ALERT,
        ]);
    }
});

it('rejects a parent registration proof document over 10mb', function () {
    Storage::fake('local');

    $context = parentRegistrationUploadContext();

    $this->from(route('parent.register.create'))
        ->post(route('parent.register.store'), parentRegistrationPayload($context['barangay'], $context['student'], [
            'proof_document' => UploadedFile::fake()->create('proof-document.pdf', 10241, 'application/pdf'),
        ]))
        ->assertRedirect(route('parent.register.create'))
        ->assertSessionHasErrors('proof_document');
});

it('rejects disallowed parent registration proof document file types', function () {
    Storage::fake('local');

    $context = parentRegistrationUploadContext();

    $this->from(route('parent.register.create'))
        ->post(route('parent.register.store'), parentRegistrationPayload($context['barangay'], $context['student'], [
            'proof_document' => UploadedFile::fake()->create('proof-document.txt', 100, 'text/plain'),
        ]))
        ->assertRedirect(route('parent.register.create'))
        ->assertSessionHasErrors('proof_document');
});

it('keeps student edit upload optional when an existing id file is present', function () {
    Storage::fake('local');

    $context = editableStudentRegistrationContext(['student_id_photo' => 'student_id_photos/current-id.jpg']);
    Storage::disk('local')->put($context['student']->student_id_photo, 'current id');

    $this->actingAs($context['user'])
        ->put(route('student.registration.update'), studentUpdatePayload($context['barangay'], $context['student']))
        ->assertRedirect(route('student.dashboard'))
        ->assertSessionHasNoErrors();

    expect($context['student']->fresh()->student_id_photo)->toBe('student_id_photos/current-id.jpg');
});

it('keeps student edit upload required when no existing id file is present', function () {
    Storage::fake('local');

    $context = editableStudentRegistrationContext(['student_id_photo' => null]);

    $this->actingAs($context['user'])
        ->from(route('student.registration.edit'))
        ->put(route('student.registration.update'), studentUpdatePayload($context['barangay'], $context['student']))
        ->assertRedirect(route('student.registration.edit'))
        ->assertSessionHasErrors('student_id_photo');
});

it('keeps parent edit upload optional when an existing proof document is present', function () {
    Storage::fake('local');

    $context = editableParentRegistrationContext(['proof_document' => 'parent_proof_documents/current-proof.pdf']);
    Storage::disk('local')->put($context['parent']->proof_document, 'current proof');

    $this->actingAs($context['user'])
        ->put(route('parent.registration.update'), parentUpdatePayload($context['barangay'], $context['student'], $context['parent']))
        ->assertRedirect(route('parent.dashboard'))
        ->assertSessionHasNoErrors();

    expect($context['parent']->fresh()->proof_document)->toBe('parent_proof_documents/current-proof.pdf');
});

it('keeps parent edit upload required when no existing proof document is present', function () {
    Storage::fake('local');

    $context = editableParentRegistrationContext(['proof_document' => null]);

    $this->actingAs($context['user'])
        ->from(route('parent.registration.edit'))
        ->put(route('parent.registration.update'), parentUpdatePayload($context['barangay'], $context['student'], $context['parent']))
        ->assertRedirect(route('parent.registration.edit'))
        ->assertSessionHasErrors('proof_document');
});

it('rejects a student registration that reuses an existing account email', function () {
    Storage::fake('local');

    $barangay = registrationUploadBarangay();
    $existingUser = registrationUploadUser('student', $barangay->id);
    $existingUser->update(['email' => 'existing-registration-email@example.test']);

    $this->post(route('student.register.store'), studentRegistrationPayload($barangay, [
        'email' => 'existing-registration-email@example.test',
    ]))
        ->assertSessionHasErrors('email');

    expect(Storage::disk('local')->allFiles('student_id_photos'))->toBe([]);
});

it('rejects a student registration that reuses an existing student id number', function () {
    Storage::fake('local');

    $barangay = registrationUploadBarangay();
    $existingUser = registrationUploadUser('student', $barangay->id);
    $existingStudent = registrationUploadStudent($barangay, $existingUser);

    $this->post(route('student.register.store'), studentRegistrationPayload($barangay, [
        'student_id_number' => $existingStudent->student_id_number,
    ]))
        ->assertSessionHasErrors('student_id_number');

    expect(Storage::disk('local')->allFiles('student_id_photos'))->toBe([]);
});

it('rejects another parent registration for a student that already has a parent record', function () {
    Storage::fake('local');

    $context = parentRegistrationUploadContext();
    $existingParentUser = registrationUploadUser('parent', $context['barangay']->id);

    ParentModel::create([
        'user_id' => $existingParentUser->id,
        'barangay_id' => $context['barangay']->id,
        'full_name' => $existingParentUser->name,
        'email' => $existingParentUser->email,
        'contact_number' => $existingParentUser->contact_number,
        'student_id_number' => $context['student']->student_id_number,
        'relationship' => 'Guardian',
        'proof_document' => 'parent_proof_documents/existing-proof.pdf',
        'status' => 'pending',
        'is_approved' => false,
    ]);

    $this->post(route('parent.register.store'), parentRegistrationPayload(
        $context['barangay'],
        $context['student'],
    ))
        ->assertSessionHasErrors('student_id_number');

    expect(Storage::disk('local')->allFiles('parent_proof_documents'))->toBe([]);
});

it('rolls back a student user and removes the new upload when student creation fails', function () {
    Storage::fake('local');

    $barangay = registrationUploadBarangay();
    $payload = studentRegistrationPayload($barangay, [
        'email' => 'student-registration-rollback@example.test',
    ]);

    Student::creating(function (): void {
        throw new RuntimeException('Simulated student write failure.');
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->post(route('student.register.store'), $payload))
        ->toThrow(RuntimeException::class, 'Simulated student write failure.');

    $this->assertDatabaseMissing('users', [
        'email' => 'student-registration-rollback@example.test',
    ]);
    $this->assertDatabaseMissing('students', [
        'email' => 'student-registration-rollback@example.test',
    ]);
    expect(Storage::disk('local')->allFiles('student_id_photos'))->toBe([]);
});

it('rolls back a parent user and removes the new upload when parent creation fails', function () {
    Storage::fake('local');

    $context = parentRegistrationUploadContext();
    $payload = parentRegistrationPayload($context['barangay'], $context['student'], [
        'email' => 'parent-registration-rollback@example.test',
    ]);

    ParentModel::creating(function (): void {
        throw new RuntimeException('Simulated parent write failure.');
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->post(route('parent.register.store'), $payload))
        ->toThrow(RuntimeException::class, 'Simulated parent write failure.');

    $this->assertDatabaseMissing('users', [
        'email' => 'parent-registration-rollback@example.test',
    ]);
    $this->assertDatabaseMissing('parents', [
        'email' => 'parent-registration-rollback@example.test',
    ]);
    expect(Storage::disk('local')->allFiles('parent_proof_documents'))->toBe([]);
});

function registrationUploadBarangay(): Barangay
{
    return Barangay::create([
        'name' => 'Registration Upload Barangay ' . fake()->unique()->numberBetween(10000, 99999),
        'code' => 'RU' . fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
    ]);
}

function studentRegistrationPayload(Barangay $barangay, array $overrides = []): array
{
    $studentNumber = '20' . fake()->unique()->numerify('#######');

    return array_merge([
        'barangay_id' => $barangay->id,
        'first_name' => 'Registration',
        'middle_name' => 'Upload',
        'last_name' => 'Student',
        'suffix' => null,
        'email' => 'registration-upload-student-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'password' => 'StrongPass!234',
        'password_confirmation' => 'StrongPass!234',
        'contact_number' => '0917' . fake()->unique()->numerify('#######'),
        'student_id_number' => $studentNumber,
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'student_id_photo' => UploadedFile::fake()->create('student-id.jpg', 100, 'image/jpeg'),
        'privacy_terms_agreed' => '1',
    ], $overrides);
}

function parentRegistrationPayload(Barangay $barangay, Student $student, array $overrides = []): array
{
    return array_merge([
        'barangay_id' => $barangay->id,
        'first_name' => 'Registration',
        'middle_name' => 'Upload',
        'last_name' => 'Parent',
        'suffix' => null,
        'email' => 'registration-upload-parent-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'password' => 'StrongPass!234',
        'password_confirmation' => 'StrongPass!234',
        'contact_number' => '0918' . fake()->unique()->numerify('#######'),
        'student_id_number' => $student->student_id_number,
        'relationship' => 'Guardian',
        'proof_document' => UploadedFile::fake()->create('proof-document.pdf', 100, 'application/pdf'),
        'privacy_terms_agreed' => '1',
    ], $overrides);
}

function parentRegistrationUploadContext(): array
{
    $barangay = registrationUploadBarangay();
    $studentUser = registrationUploadUser('student', $barangay->id);
    $student = registrationUploadStudent($barangay, $studentUser);

    return compact('barangay', 'studentUser', 'student');
}

function editableStudentRegistrationContext(array $studentOverrides = []): array
{
    $barangay = registrationUploadBarangay();
    $user = registrationUploadUser('student', $barangay->id);
    $student = registrationUploadStudent($barangay, $user, $studentOverrides);

    return compact('barangay', 'user', 'student');
}

function editableParentRegistrationContext(array $parentOverrides = []): array
{
    $barangay = registrationUploadBarangay();
    $studentUser = registrationUploadUser('student', $barangay->id);
    $student = registrationUploadStudent($barangay, $studentUser);
    $user = registrationUploadUser('parent', $barangay->id);
    $parent = ParentModel::create(array_merge([
        'user_id' => $user->id,
        'barangay_id' => $barangay->id,
        'full_name' => 'Editable Registration Upload Parent',
        'email' => $user->email,
        'contact_number' => $user->contact_number,
        'student_id_number' => $student->student_id_number,
        'relationship' => 'Guardian',
        'proof_document' => 'parent_proof_documents/current-proof.pdf',
        'status' => 'pending',
        'is_approved' => false,
    ], $parentOverrides));

    return compact('barangay', 'studentUser', 'student', 'user', 'parent');
}

function registrationUploadUser(string $role, int $barangayId): User
{
    return User::factory()->create([
        'name' => 'Registration Upload ' . ucfirst($role),
        'email' => 'registration-upload-' . $role . '-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'role' => $role,
        'barangay_id' => $barangayId,
        'contact_number' => '0919' . fake()->unique()->numerify('#######'),
        'approval_status' => 'pending',
        'is_approved' => false,
        'is_active' => true,
        'privacy_terms_accepted_at' => now(),
        'privacy_terms_version' => config('privacy.terms_version'),
    ]);
}

function registrationUploadAdmin(int $barangayId, string $email, array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'name' => 'Registration Upload Admin',
        'email' => $email,
        'role' => 'admin',
        'barangay_id' => $barangayId,
        'contact_number' => '0920' . fake()->unique()->numerify('#######'),
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
        'privacy_terms_accepted_at' => now(),
        'privacy_terms_version' => config('privacy.terms_version'),
    ], $overrides));
}

function registrationUploadStudent(Barangay $barangay, User $user, array $overrides = []): Student
{
    return Student::create(array_merge([
        'user_id' => $user->id,
        'barangay_id' => $barangay->id,
        'student_id_number' => '20' . fake()->unique()->numerify('#######'),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Registration Upload Student',
        'email' => $user->email,
        'contact_number' => $user->contact_number,
        'student_id_photo' => 'student_id_photos/current-id.jpg',
        'status' => 'pending',
        'is_approved' => false,
    ], $overrides));
}

function studentUpdatePayload(Barangay $barangay, Student $student, array $overrides = []): array
{
    return array_merge([
        'barangay_id' => $barangay->id,
        'first_name' => 'Registration',
        'middle_name' => 'Upload',
        'last_name' => 'Student',
        'suffix' => null,
        'email' => $student->email,
        'contact_number' => $student->contact_number,
        'student_id_number' => $student->student_id_number,
        'course' => $student->course,
        'year_level' => $student->year_level,
    ], $overrides);
}

function parentUpdatePayload(Barangay $barangay, Student $student, ParentModel $parent, array $overrides = []): array
{
    return array_merge([
        'barangay_id' => $barangay->id,
        'first_name' => 'Registration',
        'middle_name' => 'Upload',
        'last_name' => 'Parent',
        'suffix' => null,
        'email' => $parent->email,
        'contact_number' => $parent->contact_number,
        'student_id_number' => $student->student_id_number,
        'relationship' => $parent->relationship,
    ], $overrides);
}
