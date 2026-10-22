<?php

use App\Models\Barangay;
use App\Models\ParentModel;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
});

it('registers a High School student with a flexible Student ID saved in uppercase', function () {
    $company = educationLevelCompany();

    $this->post(route('student.register.store'), educationLevelRegistrationPayload($company, [
        'education_level' => 'high_school',
        'student_id_number' => '  hs-2026-001 ',
        'grade_level' => 'Grade 10',
        'course' => 'Ignored Course',
        'year_level' => '2nd Year',
    ]))->assertRedirect(route('login'))->assertSessionHasNoErrors();

    $student = Student::where('email', 'education-student@example.test')->firstOrFail();
    expect($student->only(['student_id_number', 'education_level', 'grade_level', 'course', 'year_level']))->toBe([
        'student_id_number' => 'HS-2026-001',
        'education_level' => 'high_school',
        'grade_level' => 'Grade 10',
        'course' => null,
        'year_level' => null,
    ]);
});

it('requires and stores the Strand for Grade 11 and Grade 12', function (string $grade) {
    $company = educationLevelCompany();

    $this->post(route('student.register.store'), educationLevelRegistrationPayload($company, [
        'education_level' => 'high_school',
        'grade_level' => $grade,
    ]))->assertSessionHasErrors(['shs_strand' => 'Strand is required for Grade 11 and Grade 12 students.']);

    $this->post(route('student.register.store'), educationLevelRegistrationPayload($company, [
        'education_level' => 'high_school',
        'grade_level' => $grade,
        'shs_strand' => 'STEM',
    ]))->assertRedirect(route('login'))->assertSessionHasNoErrors();

    expect(Student::where('email', 'education-student@example.test')->value('grade_level'))->toBe("{$grade} - STEM");
})->with(['Grade 11', 'Grade 12']);

it('ignores a submitted Strand for Grade 7 to Grade 10', function () {
    $company = educationLevelCompany();

    $this->post(route('student.register.store'), educationLevelRegistrationPayload($company, [
        'education_level' => 'high_school',
        'grade_level' => 'Grade 7',
        'shs_strand' => 'STEM',
    ]))->assertRedirect(route('login'))->assertSessionHasNoErrors();

    expect(Student::where('email', 'education-student@example.test')->value('grade_level'))->toBe('Grade 7');
});

it('returns field-specific High School and College errors', function (array $overrides, string $field, string $message) {
    $this->post(route('student.register.store'), educationLevelRegistrationPayload(educationLevelCompany(), $overrides))
        ->assertSessionHasErrors([$field => $message]);

    expect(Student::where('email', 'education-student@example.test')->exists())->toBeFalse();
})->with([
    'missing grade' => [['education_level' => 'high_school', 'grade_level' => null], 'grade_level', 'Grade Level is required for High School students.'],
    'unknown grade' => [['education_level' => 'high_school', 'grade_level' => 'Grade 13'], 'grade_level', 'Select a Grade Level from Grade 7 to Grade 12.'],
    'unknown strand' => [['education_level' => 'high_school', 'grade_level' => 'Grade 11', 'shs_strand' => 'Cooking'], 'shs_strand', 'Select a Strand from the list.'],
    'unknown level' => [['education_level' => 'elementary'], 'education_level', 'Select College or High School.'],
    'college without course' => [['education_level' => 'college', 'course' => null], 'course', 'Course is required for College students.'],
    'college without year' => [['education_level' => 'college', 'year_level' => null], 'year_level', 'Year Level is required for College students.'],
]);

it('keeps College registration working and treats an omitted level as College', function () {
    $company = educationLevelCompany();
    $payload = educationLevelRegistrationPayload($company);
    unset($payload['education_level']);

    $this->post(route('student.register.store'), $payload)
        ->assertRedirect(route('login'))
        ->assertSessionHasNoErrors();

    $student = Student::where('email', 'education-student@example.test')->firstOrFail();
    expect($student->only(['student_id_number', 'education_level', 'grade_level', 'course', 'year_level']))->toBe([
        'student_id_number' => '202312345',
        'education_level' => 'college',
        'grade_level' => null,
        'course' => 'BSIT',
        'year_level' => '3rd Year',
    ]);
});

it('accepts common school ID formats and rejects invalid ones', function (string $input, ?string $stored) {
    $response = $this->post(route('student.register.store'), educationLevelRegistrationPayload(educationLevelCompany(), [
        'student_id_number' => $input,
    ]));

    if ($stored === null) {
        $response->assertSessionHasErrors([
            'student_id_number' => 'Student ID number must be 4 to 30 characters using letters, numbers, and hyphens, with at least one number.',
        ]);
        expect(Student::where('email', 'education-student@example.test')->exists())->toBeFalse();

        return;
    }

    $response->assertSessionHasNoErrors();
    expect(Student::where('email', 'education-student@example.test')->value('student_id_number'))->toBe($stored);
})->with([
    'PSAU format' => ['202312345', '202312345'],
    'year and sequence' => ['2024-00123', '2024-00123'],
    'letters and digits' => ['shs2026a01', 'SHS2026A01'],
    'too short' => ['A1', null],
    'no digit' => ['HS-ABC', null],
    'space inside' => ['2024 00123', null],
    'underscore' => ['2024_00123', null],
    'too long' => [str_repeat('1', 31), null],
]);

it('keeps Student ID numbers unique across Companies with a clear message', function () {
    $first = educationLevelCompany();
    $second = educationLevelCompany();

    $this->post(route('student.register.store'), educationLevelRegistrationPayload($first, ['student_id_number' => 'HS-2026-001']))
        ->assertSessionHasNoErrors();

    $this->post(route('student.register.store'), educationLevelRegistrationPayload($second, [
        'email' => 'second-education-student@example.test',
        'student_id_number' => 'hs-2026-001',
    ]))->assertSessionHasErrors(['student_id_number' => 'This Student ID Number is already registered.']);

    expect(Student::count())->toBe(1);
});

it('refills and switches the education level when a pending student edits registration', function () {
    $context = educationLevelEditableStudent([
        'education_level' => 'high_school',
        'grade_level' => 'Grade 11 - ABM',
        'course' => null,
        'year_level' => null,
    ]);

    $this->actingAs($context['user'])
        ->get(route('student.registration.edit'))
        ->assertOk()
        ->assertSee('id="education_level_high_school" value="high_school" checked', false)
        ->assertSee('<option value="Grade 11" selected>', false)
        ->assertSee('<option value="ABM" selected>', false);

    $this->actingAs($context['user'])
        ->put(route('student.registration.update'), educationLevelUpdatePayload($context, [
            'education_level' => 'college',
            'course' => 'BSED',
            'year_level' => '1st Year',
            'grade_level' => 'Grade 11',
            'shs_strand' => 'ABM',
        ]))
        ->assertRedirect(route('student.dashboard'))
        ->assertSessionHasNoErrors();

    expect($context['student']->fresh()->only(['education_level', 'grade_level', 'course', 'year_level']))->toBe([
        'education_level' => 'college',
        'grade_level' => null,
        'course' => 'BSED',
        'year_level' => '1st Year',
    ]);
});

it('preselects College on the edit form for a legacy student without a level', function () {
    $context = educationLevelEditableStudent();

    $this->actingAs($context['user'])
        ->get(route('student.registration.edit'))
        ->assertOk()
        ->assertSee('id="education_level_college" value="college" checked', false)
        ->assertSee('value="BSIT"', false);
});

it('shows High School details to the Company Admin and keeps legacy College details', function () {
    $company = educationLevelCompany();
    $admin = User::factory()->create([
        'role' => 'admin',
        'barangay_id' => $company->id,
        'is_active' => true,
        'is_approved' => true,
        'approval_status' => 'approved',
    ]);
    $highSchool = educationLevelStudentRecord($company, [
        'student_id_number' => 'HS-2026-009',
        'education_level' => 'high_school',
        'grade_level' => 'Grade 12 - TVL',
        'course' => null,
        'year_level' => null,
    ]);
    $legacy = educationLevelStudentRecord($company, ['student_id_number' => '202300009']);

    $this->actingAs($admin)
        ->get(route('admin.students.show', $highSchool))
        ->assertOk()
        ->assertSee('High School · Grade Level')
        ->assertSee('Grade 12 - TVL');

    $this->actingAs($admin)
        ->get(route('admin.students.show', $legacy))
        ->assertOk()
        ->assertSee('Course / Year')
        ->assertSee('BSIT · 3rd Year');
});

it('lets a parent find a High School student ID regardless of letter case', function () {
    $company = educationLevelCompany();
    educationLevelStudentRecord($company, [
        'student_id_number' => 'HS-2026-002',
        'education_level' => 'high_school',
        'grade_level' => 'Grade 9',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $this->post(route('parent.register.store'), [
        'barangay_id' => $company->id,
        'first_name' => 'Maria',
        'middle_name' => null,
        'last_name' => 'Santos',
        'suffix' => null,
        'email' => 'education-parent@example.test',
        'password' => 'StrongPass!234',
        'password_confirmation' => 'StrongPass!234',
        'contact_number' => '09181234567',
        'student_id_number' => ' hs-2026-002 ',
        'relationship' => 'Mother',
        'proof_document' => UploadedFile::fake()->create('proof.pdf', 100, 'application/pdf'),
        'privacy_terms_agreed' => '1',
    ])->assertRedirect(route('login'))->assertSessionHasNoErrors();

    expect(ParentModel::where('email', 'education-parent@example.test')->value('student_id_number'))->toBe('HS-2026-002');
});

it('can roll the additive education columns down and back up on isolated SQLite', function () {
    $migration = require database_path('migrations/2026_10_22_000002_add_education_fields_to_students_table.php');

    $migration->down();
    expect(Schema::hasColumn('students', 'education_level'))->toBeFalse()
        ->and(Schema::hasColumn('students', 'grade_level'))->toBeFalse()
        ->and(Schema::hasColumns('students', ['course', 'year_level', 'student_id_number']))->toBeTrue();

    $migration->up();
    expect(Schema::hasColumns('students', ['education_level', 'grade_level']))->toBeTrue();
});

function educationLevelCompany(): Barangay
{
    return Barangay::create([
        'name' => 'Education Level Company ' . fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
    ]);
}

function educationLevelRegistrationPayload(Barangay $company, array $overrides = []): array
{
    return array_merge([
        'barangay_id' => $company->id,
        'first_name' => 'Juan',
        'middle_name' => null,
        'last_name' => 'Dela Cruz',
        'suffix' => null,
        'email' => 'education-student@example.test',
        'password' => 'StrongPass!234',
        'password_confirmation' => 'StrongPass!234',
        'contact_number' => '09171234567',
        'student_id_number' => '202312345',
        'education_level' => 'college',
        'course' => 'BSIT',
        'year_level' => '3rd Year',
        'student_id_photo' => UploadedFile::fake()->create('student-id.jpg', 100, 'image/jpeg'),
        'privacy_terms_agreed' => '1',
    ], $overrides);
}

function educationLevelStudentRecord(Barangay $company, array $overrides = []): Student
{
    $user = User::factory()->create([
        'role' => 'student',
        'barangay_id' => $company->id,
        'is_active' => true,
    ]);

    return Student::create(array_merge([
        'user_id' => $user->id,
        'barangay_id' => $company->id,
        'student_id_number' => '2023' . fake()->unique()->numerify('#####'),
        'course' => 'BSIT',
        'year_level' => '3rd Year',
        'full_name' => $user->name,
        'email' => $user->email,
        'contact_number' => '09171234567',
        'student_id_photo' => 'student_id_photos/current-id.jpg',
        'status' => 'pending',
        'is_approved' => false,
    ], $overrides));
}

function educationLevelEditableStudent(array $overrides = []): array
{
    $company = educationLevelCompany();
    $student = educationLevelStudentRecord($company, $overrides);

    return ['company' => $company, 'student' => $student, 'user' => $student->user];
}

function educationLevelUpdatePayload(array $context, array $overrides = []): array
{
    return array_merge([
        'barangay_id' => $context['company']->id,
        'first_name' => 'Updated',
        'middle_name' => null,
        'last_name' => 'Student',
        'suffix' => null,
        'email' => $context['student']->email,
        'contact_number' => '09171234567',
        'student_id_number' => $context['student']->student_id_number,
    ], $overrides);
}
