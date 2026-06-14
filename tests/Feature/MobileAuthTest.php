<?php

use App\Models\Barangay;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;

uses(RefreshDatabase::class);

it('allows an active user to login and receive a mobile api token', function () {
    $barangay = mobileAuthBarangay();
    $user = mobileAuthUser('student', $barangay->id, [
        'email' => 'mobile-login@example.test',
    ]);

    $response = $this->postJson('/api/mobile/login', [
        'email' => 'mobile-login@example.test',
        'password' => 'password',
        'device_name' => 'Feature Test Phone',
    ]);

    $response->assertOk()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonPath('user.role', 'student')
        ->assertJsonPath('user.barangay_id', $barangay->id)
        ->assertJsonPath('user.approval_status', 'approved')
        ->assertJsonPath('user.is_approved', true)
        ->assertJsonPath('user.is_active', true)
        ->assertJsonPath('privacy_terms.accepted', true)
        ->assertJsonPath('privacy_terms.current_version', config('privacy.terms_version'))
        ->assertJsonMissingPath('user.password')
        ->assertJsonMissingPath('user.remember_token');

    expect($response->json('token'))->toBeString()->not->toBeEmpty()
        ->and(PersonalAccessToken::query()->count())->toBe(1);
});

it('rejects mobile login with a wrong password', function () {
    $barangay = mobileAuthBarangay();
    mobileAuthUser('student', $barangay->id, [
        'email' => 'mobile-wrong-password@example.test',
    ]);

    $this->postJson('/api/mobile/login', [
        'email' => 'mobile-wrong-password@example.test',
        'password' => 'wrong-password',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    expect(PersonalAccessToken::query()->count())->toBe(0);
});

it('rejects mobile login for inactive users', function () {
    $barangay = mobileAuthBarangay();
    mobileAuthUser('student', $barangay->id, [
        'email' => 'mobile-inactive@example.test',
        'is_active' => false,
    ]);

    $this->postJson('/api/mobile/login', [
        'email' => 'mobile-inactive@example.test',
        'password' => 'password',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    expect(PersonalAccessToken::query()->count())->toBe(0);
});

it('allows a pending student to login but returns pending status', function () {
    $barangay = mobileAuthBarangay();
    $user = mobileAuthUser('student', $barangay->id, [
        'email' => 'mobile-pending-student@example.test',
        'approval_status' => 'pending',
        'is_approved' => false,
    ]);

    $student = mobileAuthStudent($barangay->id, $user->id, [
        'status' => 'pending',
        'is_approved' => false,
    ]);

    $this->postJson('/api/mobile/login', [
        'email' => 'mobile-pending-student@example.test',
        'password' => 'password',
    ])->assertOk()
        ->assertJsonPath('user.approval_status', 'pending')
        ->assertJsonPath('user.is_approved', false)
        ->assertJsonPath('profile.id', $student->id)
        ->assertJsonPath('profile.status', 'pending')
        ->assertJsonPath('profile.is_approved', false);
});

it('returns linked approved student profile data on mobile login', function () {
    $barangay = mobileAuthBarangay();
    $user = mobileAuthUser('student', $barangay->id, [
        'email' => 'mobile-approved-student@example.test',
    ]);

    $student = mobileAuthStudent($barangay->id, $user->id, [
        'full_name' => 'Approved Mobile Student',
        'student_id_number' => 'MOBILE-STUDENT-001',
        'course' => 'BSIT',
        'year_level' => '2nd Year',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $this->postJson('/api/mobile/login', [
        'email' => 'mobile-approved-student@example.test',
        'password' => 'password',
    ])->assertOk()
        ->assertJsonPath('profile.id', $student->id)
        ->assertJsonPath('profile.full_name', 'Approved Mobile Student')
        ->assertJsonPath('profile.student_id_number', 'MOBILE-STUDENT-001')
        ->assertJsonPath('profile.course', 'BSIT')
        ->assertJsonPath('profile.year_level', '2nd Year')
        ->assertJsonPath('profile.status', 'approved')
        ->assertJsonPath('profile.is_approved', true);
});

it('requires a bearer token for the mobile me endpoint', function () {
    $this->getJson('/api/mobile/me')
        ->assertUnauthorized();
});

it('returns the authenticated mobile user payload from me', function () {
    $barangay = mobileAuthBarangay();
    $user = mobileAuthUser('student', $barangay->id, [
        'email' => 'mobile-me@example.test',
    ]);

    mobileAuthStudent($barangay->id, $user->id, [
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $token = $user->createToken('test-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/me')
        ->assertOk()
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonPath('user.email', 'mobile-me@example.test')
        ->assertJsonPath('profile.status', 'approved')
        ->assertJsonPath('privacy_terms.accepted', true)
        ->assertJsonMissingPath('token')
        ->assertJsonMissingPath('user.password')
        ->assertJsonMissingPath('user.remember_token');
});

it('revokes only the current mobile token on logout', function () {
    $barangay = mobileAuthBarangay();
    $user = mobileAuthUser('student', $barangay->id, [
        'email' => 'mobile-logout@example.test',
    ]);

    $currentToken = $user->createToken('current-phone', ['mobile:student'])->plainTextToken;
    $otherToken = $user->createToken('other-phone', ['mobile:student'])->plainTextToken;

    expect(PersonalAccessToken::query()->count())->toBe(2);

    $this->withToken($currentToken)
        ->postJson('/api/mobile/logout')
        ->assertOk()
        ->assertJsonPath('message', 'Logged out successfully.');

    expect(PersonalAccessToken::query()->count())->toBe(1);

    auth()->forgetGuards();

    $this->withToken($currentToken)
        ->getJson('/api/mobile/me')
        ->assertUnauthorized();

    auth()->forgetGuards();

    $this->withToken($otherToken)
        ->getJson('/api/mobile/me')
        ->assertOk();
});

function mobileAuthBarangay(): Barangay
{
    return Barangay::create([
        'name' => 'Mobile Auth Barangay ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'MOB' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);
}

function mobileAuthUser(string $role, ?int $barangayId, array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'name' => 'Mobile Auth User',
        'email' => 'mobile-user-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'password' => 'password',
        'role' => $role,
        'barangay_id' => $barangayId,
        'contact_number' => '09171234567',
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ], $overrides));
}

function mobileAuthStudent(int $barangayId, int $userId, array $overrides = []): Student
{
    return Student::create(array_merge([
        'user_id' => $userId,
        'barangay_id' => $barangayId,
        'student_id_number' => 'MOBILE-STUDENT-' . fake()->unique()->numberBetween(10000, 99999),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Mobile Auth Student',
        'email' => 'mobile-student-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09179876543',
        'student_id_photo' => null,
        'status' => 'pending',
        'is_approved' => false,
    ], $overrides));
}
