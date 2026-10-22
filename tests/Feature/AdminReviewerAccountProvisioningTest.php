<?php

use App\Models\AuditLog;
use App\Models\Barangay;
use App\Models\ParentModel;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(fn () => Notification::fake());

it('allows only a test barangay admin to open reviewer provisioning', function () {
    $testAdmin = reviewerProvisioningAdmin(true, 'test-admin');
    $officialAdmin = reviewerProvisioningAdmin(false, 'official-admin');

    $this->actingAs($testAdmin)->get(route('admin.reviewer-accounts.create'))
        ->assertOk()
        ->assertSee('Reviewer Account Provisioning')
        ->assertSee('For authorized app-review testing only.');
    $this->actingAs($officialAdmin)->get(route('admin.reviewer-accounts.create'))->assertForbidden();
    $this->actingAs($officialAdmin)->get(route('admin.dashboard'))->assertDontSee('Reviewer Account Provisioning');
});

it('renders reviewer input safeguards and password visibility controls', function () {
    $admin = reviewerProvisioningAdmin(true, 'ui-admin');

    $this->actingAs($admin)
        ->get(route('admin.reviewer-accounts.create'))
        ->assertOk()
        ->assertSee('maxlength="20"', false)
        ->assertSee('inputmode="tel"', false)
        ->assertSee('maxlength="30"', false)
        ->assertDontSee('data-digits-only', false)
        ->assertSee('col-12 col-md-6 col-xl-4', false)
        ->assertSee('col-12 col-md-6 col-xl-3', false)
        ->assertSee('col-12 col-md-8 col-xl-3', false)
        ->assertSee('col-12 col-md-4 col-xl-2', false)
        ->assertSee('autocomplete="given-name"', false)
        ->assertSee('autocomplete="additional-name"', false)
        ->assertSee('autocomplete="family-name"', false)
        ->assertSee('autocomplete="honorific-suffix"', false)
        ->assertSee('Full middle name or initial, for example C.')
        ->assertSee('data-password-toggle="password"', false)
        ->assertSee('data-password-toggle="password_confirmation"', false)
        ->assertSee("var passwordPolicyMessage = 'Use 12 or more characters with uppercase, lowercase, a number, and a symbol.'", false)
        ->assertSee("var passwordMatchMessage = 'Passwords do not match.'", false)
        ->assertSee('validatePasswords(true)', false);
});

it('creates an approved reviewer student without proof email or privacy acceptance', function () {
    $admin = reviewerProvisioningAdmin(true, 'student-admin');

    $this->actingAs($admin)->post(route('admin.reviewer-accounts.store'), reviewerProvisioningPayload())
        ->assertRedirect(route('admin.reviewer-accounts.create'));

    $user = User::where('email', 'reviewer+student@example.test')->firstOrFail();
    $student = Student::where('user_id', $user->id)->firstOrFail();

    expect($user->role)->toBe('student')
        ->and($user->first_name)->toBe('Reviewer')
        ->and($user->middle_name)->toBe('Test')
        ->and($user->last_name)->toBe('Student')
        ->and($user->suffix)->toBe('Jr.')
        ->and($user->name)->toBe('Reviewer Test Student Jr.')
        ->and($student->full_name)->toBe($user->name)
        ->and($user->approval_status)->toBe('approved')->and($user->is_approved)->toBeTrue()->and($user->is_active)->toBeTrue()
        ->and($user->privacy_terms_accepted_at)->toBeNull()->and($user->privacy_terms_version)->toBeNull()
        ->and(Hash::check('Reviewer1234!', $user->password))->toBeTrue()
        ->and($student->student_id_photo)->toBeNull()->and($student->status)->toBe('approved')->and($student->is_approved)->toBeTrue()
        ->and(AuditLog::where('action_type', 'reviewer_student_account_created')->where('student_id', $student->id)->exists())->toBeTrue();
    Notification::assertNothingSent();
});

it('normalizes Reviewer email and renders inline email feedback', function () {
    $admin = reviewerProvisioningAdmin(true, 'email-admin');

    $this->actingAs($admin)->post(route('admin.reviewer-accounts.store'), reviewerProvisioningPayload([
        'email' => '  Reviewer+Normalized@Example.Test  ',
    ]))->assertRedirect(route('admin.reviewer-accounts.create'))
        ->assertSessionHasNoErrors();

    expect(User::where('email', 'reviewer+normalized@example.test')->exists())->toBeTrue();

    $this->actingAs($admin)
        ->get(route('admin.reviewer-accounts.create'))
        ->assertOk()
        ->assertSee('Email format is valid.');

    expect(file_get_contents(resource_path('views/admin/reviewer-accounts/create.blade.php')))
        ->toContain("@error('email')")
        ->toContain('id="email_error"');
});

it('creates an approved reviewer parent linked to an approved test student', function () {
    $admin = reviewerProvisioningAdmin(true, 'parent-admin');
    $student = reviewerProvisioningStudent($admin, '202600001');

    $payload = reviewerProvisioningPayload([
        'account_type' => 'parent', 'first_name' => 'Reviewer', 'middle_name' => null, 'last_name' => 'Parent', 'suffix' => null, 'email' => 'reviewer+parent@example.test',
        'student_id_number' => $student->student_id_number, 'course' => null, 'year_level' => null, 'relationship' => 'Guardian',
    ]);
    $this->actingAs($admin)->post(route('admin.reviewer-accounts.store'), $payload)
        ->assertRedirect(route('admin.reviewer-accounts.create'));

    $parent = ParentModel::where('email', 'reviewer+parent@example.test')->firstOrFail();
    expect($parent->user->first_name)->toBe('Reviewer')->and($parent->user->middle_name)->toBeNull()
        ->and($parent->user->last_name)->toBe('Parent')->and($parent->user->suffix)->toBeNull()
        ->and($parent->user->name)->toBe('Reviewer Parent')->and($parent->full_name)->toBe($parent->user->name)
        ->and($parent->proof_document)->toBeNull()->and($parent->student_id_number)->toBe($student->student_id_number)
        ->and($parent->status)->toBe('approved')->and($parent->is_approved)->toBeTrue()
        ->and($parent->user->privacy_terms_accepted_at)->toBeNull()
        ->and(AuditLog::where('action_type', 'reviewer_parent_account_created')->where('student_id', $student->id)->exists())->toBeTrue();
    Notification::assertNothingSent();
});

it('blocks official barangay admins from posting reviewer accounts', function () {
    $admin = reviewerProvisioningAdmin(false, 'blocked-admin');
    $this->actingAs($admin)->post(route('admin.reviewer-accounts.store'), reviewerProvisioningPayload())->assertForbidden();
    expect(User::where('email', 'reviewer+student@example.test')->exists())->toBeFalse();
});

it('rejects a reviewer parent linked outside the test admins barangay', function () {
    $admin = reviewerProvisioningAdmin(true, 'scoped-admin');
    $otherAdmin = reviewerProvisioningAdmin(true, 'other-test-admin');
    reviewerProvisioningStudent($otherAdmin, '202600009');

    $this->actingAs($admin)->from(route('admin.reviewer-accounts.create'))
        ->post(route('admin.reviewer-accounts.store'), reviewerProvisioningPayload([
            'account_type' => 'parent', 'email' => 'reviewer+parent@example.test', 'student_id_number' => '202600009',
            'course' => null, 'year_level' => null, 'relationship' => 'Guardian',
        ]))->assertRedirect(route('admin.reviewer-accounts.create'))->assertSessionHasErrors('student_id_number');
    expect(User::where('email', 'reviewer+parent@example.test')->exists())->toBeFalse();
});

it('shows only students from the authorized reviewer tenant in the parent-link list', function () {
    $admin = reviewerProvisioningAdmin(true, 'visible-scope-admin');
    $officialAdmin = reviewerProvisioningAdmin(false, 'hidden-official-admin');
    reviewerProvisioningStudent($admin, '202600007');
    reviewerProvisioningStudent($officialAdmin, '202600008');

    $this->actingAs($admin)
        ->get(route('admin.reviewer-accounts.create'))
        ->assertOk()
        ->assertSee('202600007')
        ->assertDontSee('202600008');
});

it('rejects overlong reviewer contact and student identifiers server side', function () {
    $admin = reviewerProvisioningAdmin(true, 'validation-admin');

    $this->actingAs($admin)
        ->from(route('admin.reviewer-accounts.create'))
        ->post(route('admin.reviewer-accounts.store'), reviewerProvisioningPayload([
            'contact_number' => '091234567890',
            'student_id_number' => str_repeat('2', 31),
        ]))
        ->assertRedirect(route('admin.reviewer-accounts.create'))
        ->assertSessionHasErrors(['contact_number', 'student_id_number']);

    expect(User::where('email', 'reviewer+student@example.test')->exists())->toBeFalse();
});

it('normalizes Reviewer names and returns field-specific validation errors', function () {
    $admin = reviewerProvisioningAdmin(true, 'name-validation-admin');

    $this->actingAs($admin)
        ->from(route('admin.reviewer-accounts.create'))
        ->post(route('admin.reviewer-accounts.store'), reviewerProvisioningPayload([
            'first_name' => '1234',
            'last_name' => '   ',
        ]))
        ->assertRedirect(route('admin.reviewer-accounts.create'))
        ->assertSessionHasErrors(['first_name', 'last_name'])
        ->assertSessionHasInput('first_name', '1234');

    expect(User::where('email', 'reviewer+student@example.test')->exists())->toBeFalse();
});

function reviewerProvisioningAdmin(bool $isTest, string $slug): User
{
    $barangay = Barangay::create(['name' => ucwords(str_replace('-', ' ', $slug)).' Barangay', 'is_active' => true, 'is_test' => $isTest]);
    // An existing Company Admin with a confirmed email (Step D blocks unconfirmed admins).
    $admin = User::create([
        'name' => 'Admin '.$slug, 'email' => $slug.'@example.test', 'password' => 'Reviewer1234!', 'role' => 'admin',
        'barangay_id' => $barangay->id, 'approval_status' => 'approved', 'is_approved' => true, 'is_active' => true,
        'privacy_terms_accepted_at' => now(), 'privacy_terms_version' => config('privacy.terms_version'),
    ]);
    $admin->forceFill(['email_verified_at' => now()])->save();

    return $admin;
}

function reviewerProvisioningStudent(User $admin, string $studentId): Student
{
    $user = User::create([
        'name' => 'Reviewer Student '.$studentId, 'email' => $studentId.'@example.test', 'password' => 'Reviewer1234!',
        'role' => 'student', 'barangay_id' => $admin->barangay_id, 'approval_status' => 'approved', 'is_approved' => true, 'is_active' => true,
    ]);
    return Student::create([
        'user_id' => $user->id, 'barangay_id' => $admin->barangay_id, 'student_id_number' => $studentId,
        'full_name' => $user->name, 'email' => $user->email, 'status' => 'approved', 'is_approved' => true,
    ]);
}

function reviewerProvisioningPayload(array $overrides = []): array
{
    return array_merge([
        'account_type' => 'student', 'first_name' => '  Reviewer ', 'middle_name' => ' Test ',
        'last_name' => ' Student ', 'suffix' => ' Jr. ', 'email' => 'reviewer+student@example.test',
        'password' => 'Reviewer1234!', 'password_confirmation' => 'Reviewer1234!', 'contact_number' => '09123456789',
        'student_id_number' => '202600001', 'course' => 'TEST', 'year_level' => 'TEST', 'relationship' => null,
    ], $overrides);
}

it('stores a +63 Reviewer contact number as 09XXXXXXXXX', function () {
    $admin = reviewerProvisioningAdmin(true, 'mobile-format-admin');

    $this->actingAs($admin)->post(route('admin.reviewer-accounts.store'), reviewerProvisioningPayload([
        'contact_number' => '+63 912 345 6789',
    ]))->assertRedirect(route('admin.reviewer-accounts.create'))->assertSessionHasNoErrors();

    $user = User::where('email', 'reviewer+student@example.test')->firstOrFail();
    expect($user->contact_number)->toBe('09123456789')
        ->and(Student::where('user_id', $user->id)->value('contact_number'))->toBe('09123456789');
});

it('accepts a flexible Reviewer Student ID and saves it in uppercase', function () {
    $admin = reviewerProvisioningAdmin(true, 'flexible-id-admin');

    $this->actingAs($admin)->post(route('admin.reviewer-accounts.store'), reviewerProvisioningPayload([
        'student_id_number' => ' rev-2026-001 ',
    ]))->assertRedirect(route('admin.reviewer-accounts.create'))->assertSessionHasNoErrors();

    expect(Student::where('email', 'reviewer+student@example.test')->value('student_id_number'))->toBe('REV-2026-001');
});
