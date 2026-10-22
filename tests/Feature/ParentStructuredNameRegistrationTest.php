<?php

use App\Models\Barangay;
use App\Models\ParentModel;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
});

it('shows the finalized responsive parent name layout', function () {
    structuredParentCompany();

    $response = $this->get(route('parent.register.create'))
        ->assertOk()
        ->assertSee('Company')
        ->assertSee('col-12 col-md-6 col-xl-4', false)
        ->assertSee('col-12 col-md-8 col-xl-3', false)
        ->assertSee('col-12 col-md-4 col-xl-2', false)
        ->assertSee('Full middle name or initial, for example C.')
        ->assertSee('autocomplete="given-name"', false)
        ->assertSee('autocomplete="additional-name"', false)
        ->assertSee('autocomplete="family-name"', false)
        ->assertSee('autocomplete="honorific-suffix"', false);

    expect(substr_count($response->getContent(), 'id="middle_name_help"'))->toBe(1)
        ->and(substr_count($response->getContent(), 'id="name_fields_help"'))->toBe(0)
        ->and(substr_count($response->getContent(), '<div class="col-12">'))->toBeGreaterThanOrEqual(3);
});

it('stores normalized structured and compatibility names for parent registration', function () {
    $context = structuredParentStudentContext();

    $this->post(route('parent.register.store'), structuredParentRegistrationPayload($context, [
        'first_name' => '  María-Jane ',
        'middle_name' => ' C. ',
        'last_name' => ' De la   Cruz ',
        'suffix' => ' Jr. ',
    ]))->assertRedirect(route('login'))->assertSessionHasNoErrors();

    $user = User::where('email', 'structured-parent@example.test')->firstOrFail();
    $parent = ParentModel::where('user_id', $user->id)->firstOrFail();

    expect($user->only(['first_name', 'middle_name', 'last_name', 'suffix', 'name']))->toBe([
        'first_name' => 'María-Jane',
        'middle_name' => 'C.',
        'last_name' => 'De la Cruz',
        'suffix' => 'Jr.',
        'name' => 'María-Jane C. De la Cruz Jr.',
    ])->and($parent->full_name)->toBe($user->name);
});

it('normalizes parent email and renders inline server feedback', function () {
    $context = structuredParentStudentContext();

    $this->post(route('parent.register.store'), structuredParentRegistrationPayload($context, [
        'email' => '  Structured.Parent@Example.Test  ',
    ]))->assertRedirect(route('login'))->assertSessionHasNoErrors();

    expect(User::where('email', 'structured.parent@example.test')->exists())->toBeTrue();

    $this->get(route('parent.register.create'))
        ->assertOk()
        ->assertSee('Email format is valid.');

    expect(file_get_contents(resource_path('views/parent-registration/create.blade.php')))
        ->toContain("@error('email')")
        ->toContain('id="email_error"');
});

it('accepts optional parent name components', function (?string $middleName, ?string $suffix, string $expected): void {
    $context = structuredParentStudentContext();

    $this->post(route('parent.register.store'), structuredParentRegistrationPayload($context, [
        'middle_name' => $middleName,
        'suffix' => $suffix,
    ]))->assertRedirect(route('login'))->assertSessionHasNoErrors();

    expect(User::where('email', 'structured-parent@example.test')->value('name'))->toBe($expected);
})->with([
    'full middle name without suffix' => ['Santos', null, 'Maria Santos Dela Cruz'],
    'middle initial without suffix' => ['C.', null, 'Maria C. Dela Cruz'],
    'no optional components' => ['  ', '  ', 'Maria Dela Cruz'],
]);

it('accepts supported punctuation in parent names', function () {
    $context = structuredParentStudentContext();

    $this->post(route('parent.register.store'), structuredParentRegistrationPayload($context, [
        'first_name' => 'Anne-Marie',
        'middle_name' => null,
        'last_name' => 'O’Connor-Santos',
        'suffix' => 'III.',
    ]))->assertRedirect(route('login'))->assertSessionHasNoErrors();

    expect(User::where('email', 'structured-parent@example.test')->value('name'))
        ->toBe('Anne-Marie O’Connor-Santos III.');
});

it('returns field-specific parent name errors and preserves non-empty input', function (array $overrides, string $field, bool $expectsOldInput): void {
    $context = structuredParentStudentContext();

    $response = $this->from(route('parent.register.create'))
        ->post(route('parent.register.store'), structuredParentRegistrationPayload($context, $overrides))
        ->assertRedirect(route('parent.register.create'))
        ->assertSessionHasErrors($field);

    if ($expectsOldInput) {
        $response->assertSessionHasInput(array_key_first($overrides));
    }

    $this->assertDatabaseMissing('users', ['email' => 'structured-parent@example.test']);
})->with([
    'missing first name' => [['first_name' => ''], 'first_name', false],
    'invalid last name' => [['last_name' => 'Dela Cruz 123'], 'last_name', true],
]);

it('keeps linked student lookup inside the selected Company', function () {
    $context = structuredParentStudentContext();
    $otherCompany = structuredParentCompany();

    $this->from(route('parent.register.create'))
        ->post(route('parent.register.store'), structuredParentRegistrationPayload($context, [
            'barangay_id' => $otherCompany->id,
        ]))
        ->assertRedirect(route('parent.register.create'))
        ->assertSessionHasErrors('student_id_number');

    $this->assertDatabaseMissing('users', ['email' => 'structured-parent@example.test']);
});

it('shows a legacy parent name without splitting it', function () {
    $context = structuredEditableParent();

    $this->actingAs($context['user'])
        ->get(route('parent.registration.edit'))
        ->assertOk()
        ->assertSee('Existing name on your registration')
        ->assertSee('Legacy Unparsed Parent')
        ->assertDontSee('value="Legacy"', false);

    expect($context['user']->fresh()->first_name)->toBeNull()
        ->and($context['parent']->fresh()->full_name)->toBe('Legacy Unparsed Parent');
});

it('synchronizes pending and rejected parent registration edits', function (string $status): void {
    $context = structuredEditableParent($status);

    $this->actingAs($context['user'])
        ->put(route('parent.registration.update'), structuredParentUpdatePayload($context, [
            'first_name' => ' Ana-María ',
            'middle_name' => ' L. ',
            'last_name' => ' Dela   Cruz ',
            'suffix' => null,
        ]))
        ->assertRedirect(route('parent.dashboard'))
        ->assertSessionHasNoErrors();

    $user = $context['user']->fresh();
    $parent = $context['parent']->fresh();

    expect($user->first_name)->toBe('Ana-María')
        ->and($user->middle_name)->toBe('L.')
        ->and($user->last_name)->toBe('Dela Cruz')
        ->and($user->suffix)->toBeNull()
        ->and($user->name)->toBe('Ana-María L. Dela Cruz')
        ->and($parent->full_name)->toBe($user->name)
        ->and($parent->status)->toBe('pending')
        ->and($parent->rejection_reason)->toBeNull();
})->with(['pending', 'rejected']);

it('preserves the existing proof when parent name validation fails', function () {
    $context = structuredEditableParent();
    Storage::disk('local')->put($context['parent']->proof_document, 'current proof');

    $this->actingAs($context['user'])
        ->from(route('parent.registration.edit'))
        ->put(route('parent.registration.update'), structuredParentUpdatePayload($context, [
            'first_name' => '1234',
            'proof_document' => UploadedFile::fake()->create('replacement.pdf', 100, 'application/pdf'),
        ]))
        ->assertRedirect(route('parent.registration.edit'))
        ->assertSessionHasErrors('first_name');

    expect($context['parent']->fresh()->proof_document)->toBe('parent_proof_documents/current-proof.pdf')
        ->and($context['user']->fresh()->name)->toBe('Legacy Unparsed Parent');
});

it('rolls back parent name updates and removes only a new proof after failure', function () {
    $context = structuredEditableParent();
    Storage::disk('local')->put($context['parent']->proof_document, 'current proof');

    ParentModel::updating(function (): void {
        throw new RuntimeException('Simulated parent update failure.');
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->actingAs($context['user'])
        ->put(route('parent.registration.update'), structuredParentUpdatePayload($context, [
            'proof_document' => UploadedFile::fake()->create('replacement.pdf', 100, 'application/pdf'),
        ])))->toThrow(RuntimeException::class, 'Simulated parent update failure.');

    $user = $context['user']->fresh();
    $parent = $context['parent']->fresh();

    expect($user->name)->toBe('Legacy Unparsed Parent')
        ->and($user->first_name)->toBeNull()
        ->and($parent->full_name)->toBe('Legacy Unparsed Parent')
        ->and($parent->proof_document)->toBe('parent_proof_documents/current-proof.pdf');
    Storage::disk('local')->assertExists('parent_proof_documents/current-proof.pdf');
    expect(Storage::disk('local')->allFiles('parent_proof_documents'))->toBe(['parent_proof_documents/current-proof.pdf']);
});

it('blocks editing an approved parent registration', function () {
    $context = structuredEditableParent('approved');

    $this->actingAs($context['user'])
        ->put(route('parent.registration.update'), structuredParentUpdatePayload($context))
        ->assertForbidden();

    expect($context['parent']->fresh()->full_name)->toBe('Legacy Unparsed Parent');
});

it('shows a mobile-friendly pending or rejected Parent summary with a clear proof action', function (string $status, string $statusLabel) {
    $context = structuredEditableParent($status);
    Storage::disk('local')->put($context['parent']->proof_document, 'school proof');

    $this->actingAs($context['user'])
        ->get(route('parent.dashboard'))
        ->assertOk()
        ->assertSee('parent-registration-detail-row', false)
        ->assertSee('View School Proof')
        ->assertSee('Review / Edit Registration')
        ->assertSee('Legacy Unparsed Parent')
        ->assertSee($statusLabel);
})->with([
    'pending' => ['pending', 'Pending'],
    'rejected' => ['rejected', 'Rejected'],
]);

function structuredParentCompany(): Barangay
{
    return Barangay::create([
        'name' => 'Structured Parent Company ' . fake()->unique()->numberBetween(10000, 99999),
        'code' => 'SP' . fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
    ]);
}

function structuredParentStudentContext(): array
{
    $company = structuredParentCompany();
    $studentUser = User::factory()->create([
        'role' => 'student',
        'barangay_id' => $company->id,
        'is_active' => true,
    ]);
    $student = Student::create([
        'user_id' => $studentUser->id,
        'barangay_id' => $company->id,
        'student_id_number' => '20' . fake()->unique()->numerify('#######'),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => $studentUser->name,
        'email' => $studentUser->email,
        'contact_number' => '09171234567',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    return compact('company', 'studentUser', 'student');
}

function structuredParentRegistrationPayload(array $context, array $overrides = []): array
{
    return array_merge([
        'barangay_id' => $context['company']->id,
        'first_name' => 'Maria',
        'middle_name' => 'Santos',
        'last_name' => 'Dela Cruz',
        'suffix' => null,
        'email' => 'structured-parent@example.test',
        'password' => 'StrongPass!234',
        'password_confirmation' => 'StrongPass!234',
        'contact_number' => '09181234567',
        'student_id_number' => $context['student']->student_id_number,
        'relationship' => 'Mother',
        'proof_document' => UploadedFile::fake()->create('proof.pdf', 100, 'application/pdf'),
        'privacy_terms_agreed' => '1',
    ], $overrides);
}

function structuredEditableParent(string $status = 'pending'): array
{
    $linked = structuredParentStudentContext();
    $user = User::factory()->create([
        'name' => 'Legacy Unparsed Parent',
        'email' => 'legacy-parent-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'role' => 'parent',
        'barangay_id' => $linked['company']->id,
        'contact_number' => '09181234567',
        'approval_status' => $status,
        'is_approved' => $status === 'approved',
        'is_active' => true,
        'first_name' => null,
        'middle_name' => null,
        'last_name' => null,
        'suffix' => null,
    ]);
    $parent = ParentModel::create([
        'user_id' => $user->id,
        'barangay_id' => $linked['company']->id,
        'full_name' => 'Legacy Unparsed Parent',
        'email' => $user->email,
        'contact_number' => $user->contact_number,
        'student_id_number' => $linked['student']->student_id_number,
        'relationship' => 'Mother',
        'proof_document' => 'parent_proof_documents/current-proof.pdf',
        'status' => $status,
        'is_approved' => $status === 'approved',
        'rejection_reason' => $status === 'rejected' ? 'Please correct your details.' : null,
    ]);

    return [
        'company' => $linked['company'],
        'student' => $linked['student'],
        'user' => $user,
        'parent' => $parent,
    ];
}

function structuredParentUpdatePayload(array $context, array $overrides = []): array
{
    return array_merge([
        'barangay_id' => $context['company']->id,
        'first_name' => 'Updated',
        'middle_name' => 'Parent',
        'last_name' => 'Name',
        'suffix' => null,
        'email' => $context['parent']->email,
        'contact_number' => $context['parent']->contact_number,
        'student_id_number' => $context['student']->student_id_number,
        'relationship' => $context['parent']->relationship,
    ], $overrides);
}

it('stores a spaced Philippine mobile number as 09XXXXXXXXX for parent registration', function () {
    $context = structuredParentStudentContext();

    $this->post(route('parent.register.store'), structuredParentRegistrationPayload($context, [
        'contact_number' => '0918 123 4567',
    ]))->assertRedirect(route('login'))->assertSessionHasNoErrors();

    $user = User::where('email', 'structured-parent@example.test')->firstOrFail();
    expect($user->contact_number)->toBe('09181234567')
        ->and(ParentModel::where('user_id', $user->id)->value('contact_number'))->toBe('09181234567');
});
