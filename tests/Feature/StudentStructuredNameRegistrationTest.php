<?php

use App\Models\Barangay;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
});

it('shows the responsive student name layout with ordinary-user guidance', function () {
    structuredStudentBarangay();

    $response = $this->get(route('student.register.create'))
        ->assertOk()
        ->assertSee('Company')
        ->assertSee('col-12 col-md-6 col-xl-4', false)
        ->assertSee('col-12 col-md-8 col-xl-3', false)
        ->assertSee('col-12 col-md-4 col-xl-2', false)
        ->assertSee('Full middle name or initial, for example C.')
        ->assertSee('Jr., Sr., II, III')
        ->assertDontSee('Enter your full middle name or an initial such as C.')
        ->assertDontSee('Examples: Jr., Sr., II, or III.')
        ->assertSee('autocomplete="given-name"', false)
        ->assertSee('autocomplete="additional-name"', false)
        ->assertSee('autocomplete="family-name"', false)
        ->assertSee('autocomplete="honorific-suffix"', false);

    expect(substr_count($response->getContent(), 'id="middle_name_help"'))->toBe(1)
        ->and(substr_count($response->getContent(), 'id="name_fields_help"'))->toBe(0)
        ->and(substr_count($response->getContent(), '<div class="col-12">'))->toBeGreaterThanOrEqual(3);
});

it('stores normalized structured and compatibility names for public student registration', function () {
    $barangay = structuredStudentBarangay();

    $response = $this->post(route('student.register.store'), structuredStudentRegistrationPayload($barangay, [
        'first_name' => '  Juan   Carlos ',
        'middle_name' => ' Santos ',
        'last_name' => ' Dela   Cruz ',
        'suffix' => ' Jr. ',
    ]));

    $response->assertRedirect(route('login'))->assertSessionHasNoErrors();

    $user = User::where('email', 'structured-student@example.test')->firstOrFail();
    $student = Student::where('user_id', $user->id)->firstOrFail();

    expect($user->only(['first_name', 'middle_name', 'last_name', 'suffix', 'name']))->toBe([
        'first_name' => 'Juan Carlos',
        'middle_name' => 'Santos',
        'last_name' => 'Dela Cruz',
        'suffix' => 'Jr.',
        'name' => 'Juan Carlos Santos Dela Cruz Jr.',
    ])->and($student->full_name)->toBe($user->name);
});

it('normalizes student email and renders inline format and duplicate feedback', function () {
    $barangay = structuredStudentBarangay();

    $this->post(route('student.register.store'), structuredStudentRegistrationPayload($barangay, [
        'email' => '  Structured.Student@Example.Test  ',
    ]))->assertRedirect(route('login'))->assertSessionHasNoErrors();

    expect(User::where('email', 'structured.student@example.test')->exists())->toBeTrue();

    $this->get(route('student.register.create'))
        ->assertOk()
        ->assertSee("emailInput?.addEventListener('blur'", false)
        ->assertSee('Email format is valid.');

    expect(file_get_contents(resource_path('views/student-registration/create.blade.php')))
        ->toContain("@error('email')")
        ->toContain('id="email_error"');

    $this->from(route('student.register.create'))
        ->post(route('student.register.store'), structuredStudentRegistrationPayload($barangay, [
            'email' => ' STRUCTURED.STUDENT@EXAMPLE.TEST ',
            'student_id_number' => '209876543',
        ]))
        ->assertRedirect(route('student.register.create'))
        ->assertSessionHasErrors(['email' => 'An account with this email address already exists.']);
});

it('rejects an email without a complete domain suffix', function (string $email) {
    $barangay = structuredStudentBarangay();

    $this->from(route('student.register.create'))
        ->post(route('student.register.store'), structuredStudentRegistrationPayload($barangay, [
            'email' => $email,
        ]))
        ->assertRedirect(route('student.register.create'))
        ->assertSessionHasErrors(['email' => 'Enter a valid email address, such as name@example.com.']);

    expect(User::query()->where('email', $email)->exists())->toBeFalse();
})->with([
    'missing suffix' => 'viper@gmail',
    'one-letter suffix' => 'viper@gmail.c',
]);

it('accepts omitted optional student name components', function (?string $middleName, ?string $suffix, ?string $expectedMiddleName, ?string $expectedSuffix, string $expected): void {
    $barangay = structuredStudentBarangay();

    $this->post(route('student.register.store'), structuredStudentRegistrationPayload($barangay, [
        'middle_name' => $middleName,
        'suffix' => $suffix,
    ]))->assertRedirect(route('login'))->assertSessionHasNoErrors();

    $user = User::where('email', 'structured-student@example.test')->firstOrFail();

    expect($user->middle_name)->toBe($expectedMiddleName)
        ->and($user->suffix)->toBe($expectedSuffix)
        ->and($user->name)->toBe($expected);
})->with([
    'no middle name' => [null, 'Jr.', null, 'Jr.', 'Juan Dela Cruz Jr.'],
    'no suffix' => ['Santos', null, 'Santos', null, 'Juan Santos Dela Cruz'],
    'both optional fields blank' => ['   ', '  ', null, null, 'Juan Dela Cruz'],
]);

it('accepts supported punctuation and Unicode marks in student names', function (array $name, string $expected): void {
    $barangay = structuredStudentBarangay();

    $this->post(route('student.register.store'), structuredStudentRegistrationPayload($barangay, $name))
        ->assertRedirect(route('login'))
        ->assertSessionHasNoErrors();

    expect(User::where('email', 'structured-student@example.test')->value('name'))->toBe($expected);
})->with([
    'hyphen and straight apostrophe' => [[
        'first_name' => 'Anne-Marie', 'middle_name' => null, 'last_name' => "O'Connor", 'suffix' => null,
    ], "Anne-Marie O'Connor"],
    'curly apostrophe and period' => [[
        'first_name' => 'Ma.', 'middle_name' => 'Luz', 'last_name' => 'D’Angelo', 'suffix' => 'III.',
    ], 'Ma. Luz D’Angelo III.'],
    'middle initial with period' => [[
        'first_name' => 'Thirds', 'middle_name' => 'C.', 'last_name' => 'Chua', 'suffix' => null,
    ], 'Thirds C. Chua'],
    'Unicode combining mark' => [[
        'first_name' => "Jose\u{0301}", 'middle_name' => null, 'last_name' => 'Dela Cruz', 'suffix' => null,
    ], "Jose\u{0301} Dela Cruz"],
]);

it('returns field-specific validation and preserves non-empty submitted name input', function (array $overrides, string $field, bool $expectsOldInput): void {
    $barangay = structuredStudentBarangay();

    $response = $this->from(route('student.register.create'))
        ->post(route('student.register.store'), structuredStudentRegistrationPayload($barangay, $overrides))
        ->assertRedirect(route('student.register.create'))
        ->assertSessionHasErrors($field);

    if ($expectsOldInput) {
        $response->assertSessionHasInput(array_key_first($overrides));
    }

    $this->assertDatabaseMissing('users', ['email' => 'structured-student@example.test']);
})->with([
    'missing first name' => [['first_name' => ''], 'first_name', false],
    'invalid last name' => [['last_name' => 'Dela Cruz 123'], 'last_name', true],
]);

it('shows legacy name guidance without inferring structured components', function () {
    $context = structuredEditableStudent();

    $this->actingAs($context['user'])
        ->get(route('student.registration.edit'))
        ->assertOk()
        ->assertSee('Existing name on your registration')
        ->assertSee('Legacy Unparsed Student')
        ->assertSee('name="first_name"', false)
        ->assertDontSee('value="Legacy"', false);

    expect($context['user']->fresh()->first_name)->toBeNull()
        ->and($context['student']->fresh()->full_name)->toBe('Legacy Unparsed Student');
});

it('synchronizes names when a pending or rejected student edits registration', function (string $status): void {
    $context = structuredEditableStudent($status);

    $this->actingAs($context['user'])
        ->put(route('student.registration.update'), structuredStudentUpdatePayload($context, [
            'first_name' => ' Ana-María ',
            'middle_name' => null,
            'last_name' => ' De la   Cruz ',
            'suffix' => ' II ',
        ]))
        ->assertRedirect(route('student.dashboard'))
        ->assertSessionHasNoErrors();

    $user = $context['user']->fresh();
    $student = $context['student']->fresh();

    expect($user->first_name)->toBe('Ana-María')
        ->and($user->middle_name)->toBeNull()
        ->and($user->last_name)->toBe('De la Cruz')
        ->and($user->suffix)->toBe('II')
        ->and($user->name)->toBe('Ana-María De la Cruz II')
        ->and($student->full_name)->toBe($user->name)
        ->and($student->status)->toBe('pending')
        ->and($student->rejection_reason)->toBeNull();
})->with(['pending', 'rejected']);

it('keeps the current upload and names when edit name validation fails', function () {
    $context = structuredEditableStudent();
    Storage::disk('local')->put($context['student']->student_id_photo, 'current proof');

    $this->actingAs($context['user'])
        ->from(route('student.registration.edit'))
        ->put(route('student.registration.update'), structuredStudentUpdatePayload($context, [
            'first_name' => '1234',
            'student_id_photo' => UploadedFile::fake()->create('replacement.pdf', 100, 'application/pdf'),
        ]))
        ->assertRedirect(route('student.registration.edit'))
        ->assertSessionHasErrors('first_name');

    expect($context['user']->fresh()->name)->toBe('Legacy Unparsed Student')
        ->and($context['student']->fresh()->student_id_photo)->toBe('student_id_photos/current-id.jpg');
});

it('rolls back synchronized edit names and removes only a newly uploaded replacement on failure', function () {
    $context = structuredEditableStudent();
    Storage::disk('local')->put($context['student']->student_id_photo, 'current proof');

    Student::updating(function (): void {
        throw new RuntimeException('Simulated student update failure.');
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->actingAs($context['user'])
        ->put(route('student.registration.update'), structuredStudentUpdatePayload($context, [
            'student_id_photo' => UploadedFile::fake()->create('replacement.pdf', 100, 'application/pdf'),
        ])))->toThrow(RuntimeException::class, 'Simulated student update failure.');

    $user = $context['user']->fresh();
    $student = $context['student']->fresh();

    expect($user->name)->toBe('Legacy Unparsed Student')
        ->and($user->first_name)->toBeNull()
        ->and($student->full_name)->toBe('Legacy Unparsed Student')
        ->and($student->student_id_photo)->toBe('student_id_photos/current-id.jpg');
    Storage::disk('local')->assertExists('student_id_photos/current-id.jpg');
    expect(Storage::disk('local')->allFiles('student_id_photos'))->toBe(['student_id_photos/current-id.jpg']);
});

it('updates only the authenticated student registration', function () {
    $context = structuredEditableStudent();
    $other = structuredEditableStudent('pending', 'other-structured-student@example.test');

    $this->actingAs($context['user'])
        ->put(route('student.registration.update'), structuredStudentUpdatePayload($context))
        ->assertRedirect(route('student.dashboard'));

    expect($other['user']->fresh()->name)->toBe('Legacy Unparsed Student')
        ->and($other['student']->fresh()->full_name)->toBe('Legacy Unparsed Student');
});

it('shows a mobile-friendly pending Student summary with a clear proof action', function () {
    $context = structuredEditableStudent();
    Storage::disk('local')->put($context['student']->student_id_photo, 'school proof');

    $this->actingAs($context['user'])
        ->get(route('student.dashboard'))
        ->assertOk()
        ->assertSee('student-detail-row', false)
        ->assertSee('View School Proof')
        ->assertSee('Review / Edit Registration')
        ->assertSee('Legacy Unparsed Student')
        ->assertDontSee('View Current File');
});

function structuredStudentBarangay(): Barangay
{
    return Barangay::create([
        'name' => 'Structured Student Company ' . fake()->unique()->numberBetween(10000, 99999),
        'code' => 'SS' . fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
    ]);
}

function structuredStudentRegistrationPayload(Barangay $barangay, array $overrides = []): array
{
    return array_merge([
        'barangay_id' => $barangay->id,
        'first_name' => 'Juan',
        'middle_name' => 'Santos',
        'last_name' => 'Dela Cruz',
        'suffix' => 'Jr.',
        'email' => 'structured-student@example.test',
        'password' => 'StrongPass!234',
        'password_confirmation' => 'StrongPass!234',
        'contact_number' => '09171234567',
        'student_id_number' => '201234567',
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'student_id_photo' => UploadedFile::fake()->create('student-id.jpg', 100, 'image/jpeg'),
        'privacy_terms_agreed' => '1',
    ], $overrides);
}

function structuredEditableStudent(string $status = 'pending', string $email = 'legacy-structured-student@example.test'): array
{
    $barangay = structuredStudentBarangay();
    $user = User::factory()->create([
        'name' => 'Legacy Unparsed Student',
        'email' => $email,
        'role' => 'student',
        'barangay_id' => $barangay->id,
        'contact_number' => '09181234567',
        'approval_status' => $status,
        'is_approved' => false,
        'is_active' => true,
        'first_name' => null,
        'middle_name' => null,
        'last_name' => null,
        'suffix' => null,
    ]);
    $student = Student::create([
        'user_id' => $user->id,
        'barangay_id' => $barangay->id,
        'student_id_number' => '20' . fake()->unique()->numerify('#######'),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Legacy Unparsed Student',
        'email' => $email,
        'contact_number' => '09181234567',
        'student_id_photo' => 'student_id_photos/current-id.jpg',
        'status' => $status,
        'is_approved' => false,
        'rejection_reason' => $status === 'rejected' ? 'Please correct your details.' : null,
    ]);

    return compact('barangay', 'user', 'student');
}

function structuredStudentUpdatePayload(array $context, array $overrides = []): array
{
    return array_merge([
        'barangay_id' => $context['barangay']->id,
        'first_name' => 'Updated',
        'middle_name' => 'Student',
        'last_name' => 'Name',
        'suffix' => null,
        'email' => $context['student']->email,
        'contact_number' => $context['student']->contact_number,
        'student_id_number' => $context['student']->student_id_number,
        'course' => $context['student']->course,
        'year_level' => $context['student']->year_level,
    ], $overrides);
}

it('stores common Philippine mobile formats as 09XXXXXXXXX and rejects non-mobile numbers', function () {
    $barangay = structuredStudentBarangay();

    $this->post(route('student.register.store'), structuredStudentRegistrationPayload($barangay, [
        'contact_number' => '+63 917 123 4567',
    ]))->assertRedirect(route('login'))->assertSessionHasNoErrors();

    $user = User::where('email', 'structured-student@example.test')->firstOrFail();
    expect($user->contact_number)->toBe('09171234567')
        ->and(Student::where('user_id', $user->id)->value('contact_number'))->toBe('09171234567');

    $this->post(route('student.register.store'), structuredStudentRegistrationPayload($barangay, [
        'email' => 'landline-student@example.test',
        'student_id_number' => '201234568',
        'contact_number' => '+63 45 123 4567',
    ]))->assertSessionHasErrors(['contact_number' => 'Contact number must be a valid Philippine mobile number starting with 09 and exactly 11 digits.']);
});
