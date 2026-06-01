<?php

use App\Models\Barangay;
use App\Models\ParentModel;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('accepts a student registration id upload under 5mb', function () {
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

it('rejects a student registration id upload over 5mb', function () {
    Storage::fake('local');

    $barangay = registrationUploadBarangay();

    $this->from(route('student.register.create'))
        ->post(route('student.register.store'), studentRegistrationPayload($barangay, [
            'student_id_photo' => UploadedFile::fake()->create('student-id.jpg', 5121, 'image/jpeg'),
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

it('accepts a parent registration proof document under 5mb with allowed pdf type', function () {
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

it('rejects a parent registration proof document over 5mb', function () {
    Storage::fake('local');

    $context = parentRegistrationUploadContext();

    $this->from(route('parent.register.create'))
        ->post(route('parent.register.store'), parentRegistrationPayload($context['barangay'], $context['student'], [
            'proof_document' => UploadedFile::fake()->create('proof-document.pdf', 5121, 'application/pdf'),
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
        'full_name' => 'Registration Upload Student',
        'email' => 'registration-upload-student-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'password' => 'password123',
        'password_confirmation' => 'password123',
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
        'full_name' => 'Registration Upload Parent',
        'email' => 'registration-upload-parent-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'password' => 'password123',
        'password_confirmation' => 'password123',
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
        'full_name' => $student->full_name,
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
        'full_name' => $parent->full_name,
        'email' => $parent->email,
        'contact_number' => $parent->contact_number,
        'student_id_number' => $student->student_id_number,
        'relationship' => $parent->relationship,
    ], $overrides);
}
