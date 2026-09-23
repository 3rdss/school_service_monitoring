<?php

use App\Models\Barangay;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\RouteModel;
use App\Models\Student;
use App\Models\Trip;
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

it('trims and lowercases email before mobile authentication', function () {
    $barangay = mobileAuthBarangay();
    $user = mobileAuthUser('student', $barangay->id, [
        'email' => 'normalized.mobile@example.test',
    ]);

    $this->postJson('/api/mobile/login', [
        'email' => '  NORMALIZED.MOBILE@EXAMPLE.TEST  ',
        'password' => 'password',
        'device_name' => 'Normalization Test Phone',
    ])->assertOk()
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonPath('user.email', 'normalized.mobile@example.test')
        ->assertJsonPath('token_type', 'Bearer');

    expect(PersonalAccessToken::query()->count())->toBe(1);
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

it('rate limits repeated mobile login attempts and allows retry after the window', function () {
    $barangay = mobileAuthBarangay();
    $user = mobileAuthUser('student', $barangay->id, [
        'email' => 'mobile-throttled-login@example.test',
    ]);
    $existingToken = $user->createToken('already-authenticated-phone', ['mobile:student'])->plainTextToken;

    $payload = [
        'email' => 'mobile-throttled-login@example.test',
        'password' => 'wrong-password',
    ];

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/mobile/login', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    $this->postJson('/api/mobile/login', $payload)
        ->assertTooManyRequests()
        ->assertJsonPath('message', 'Too many login attempts. Please wait before trying again.');

    $this->withToken($existingToken)
        ->getJson('/api/mobile/me')
        ->assertOk()
        ->assertJsonPath('user.id', $user->id);

    $this->travel(121)->seconds();

    $this->postJson('/api/mobile/login', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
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

it('allows an inactive driver to login only when finishing an active trip', function () {
    $barangay = mobileAuthBarangay();
    $route = mobileAuthRoute($barangay->id);
    $bus = mobileAuthBus($barangay->id, $route->id);
    $driverUser = mobileAuthUser('driver', $barangay->id, [
        'email' => 'mobile-inactive-driver-trip@example.test',
        'is_active' => false,
    ]);
    $driver = mobileAuthDriver($barangay->id, $driverUser->id, $bus->id, [
        'is_active' => false,
    ]);

    Trip::create([
        'barangay_id' => $barangay->id,
        'driver_id' => $driver->id,
        'bus_id' => $bus->id,
        'route_model_id' => $route->id,
        'trip_status' => 'active',
        'trip_direction' => 'outbound',
        'started_at' => now()->subMinutes(10),
        'ended_at' => null,
    ]);

    $this->postJson('/api/mobile/login', [
        'email' => 'mobile-inactive-driver-trip@example.test',
        'password' => 'password',
    ])->assertOk()
        ->assertJsonPath('user.role', 'driver')
        ->assertJsonPath('user.is_active', false)
        ->assertJsonPath('profile.id', $driver->id)
        ->assertJsonPath('profile.is_active', false);

    expect(PersonalAccessToken::query()->count())->toBe(1);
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

it('additively returns structured name components while preserving legacy name keys', function () {
    $barangay = mobileAuthBarangay();
    $user = mobileAuthUser('student', $barangay->id, [
        'name' => 'María C. De la Cruz Jr.',
        'first_name' => 'María',
        'middle_name' => 'C.',
        'last_name' => 'De la Cruz',
        'suffix' => 'Jr.',
        'email' => 'mobile-structured-name@example.test',
    ]);
    $student = mobileAuthStudent($barangay->id, $user->id, [
        'full_name' => 'María C. De la Cruz Jr.',
    ]);

    $response = $this->postJson('/api/mobile/login', [
        'email' => 'mobile-structured-name@example.test',
        'password' => 'password',
    ]);

    $response->assertOk()
        ->assertJsonPath('user.name', 'María C. De la Cruz Jr.')
        ->assertJsonPath('user.first_name', 'María')
        ->assertJsonPath('user.middle_name', 'C.')
        ->assertJsonPath('user.last_name', 'De la Cruz')
        ->assertJsonPath('user.suffix', 'Jr.')
        ->assertJsonPath('profile.full_name', 'María C. De la Cruz Jr.');

    $token = $response->json('token');

    $this->withToken($token)
        ->getJson('/api/mobile/me')
        ->assertOk()
        ->assertJsonPath('user.name', 'María C. De la Cruz Jr.')
        ->assertJsonPath('user.first_name', 'María')
        ->assertJsonPath('user.middle_name', 'C.')
        ->assertJsonPath('user.last_name', 'De la Cruz')
        ->assertJsonPath('user.suffix', 'Jr.')
        ->assertJsonPath('profile.id', $student->id)
        ->assertJsonPath('profile.full_name', 'María C. De la Cruz Jr.');
});

it('returns null structured components for a legacy account without changing its name', function () {
    $barangay = mobileAuthBarangay();
    $user = mobileAuthUser('student', $barangay->id, [
        'name' => 'Existing Legacy Mobile Account',
        'first_name' => null,
        'middle_name' => null,
        'last_name' => null,
        'suffix' => null,
    ]);
    mobileAuthStudent($barangay->id, $user->id, [
        'full_name' => 'Existing Legacy Mobile Account',
    ]);
    $token = $user->createToken('legacy-test-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/me')
        ->assertOk()
        ->assertJsonPath('user.name', 'Existing Legacy Mobile Account')
        ->assertJsonPath('user.first_name', null)
        ->assertJsonPath('user.middle_name', null)
        ->assertJsonPath('user.last_name', null)
        ->assertJsonPath('user.suffix', null)
        ->assertJsonPath('profile.full_name', 'Existing Legacy Mobile Account');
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

function mobileAuthRoute(int $barangayId): RouteModel
{
    return RouteModel::create([
        'barangay_id' => $barangayId,
        'route_name' => 'Mobile Auth Route ' . fake()->unique()->numberBetween(1000, 9999),
        'start_latitude' => 14.6000000,
        'start_longitude' => 121.0000000,
        'end_latitude' => 14.7000000,
        'end_longitude' => 121.1000000,
    ]);
}

function mobileAuthBus(int $barangayId, int $routeId): Bus
{
    return Bus::create([
        'barangay_id' => $barangayId,
        'route_id' => $routeId,
        'bus_name' => 'Mobile Auth Bus',
        'plate_number' => 'MAB-' . fake()->unique()->numberBetween(10000, 99999),
        'status' => 'available',
        'capacity' => 30,
    ]);
}

function mobileAuthDriver(int $barangayId, int $userId, int $busId, array $overrides = []): Driver
{
    return Driver::create(array_merge([
        'user_id' => $userId,
        'barangay_id' => $barangayId,
        'bus_id' => $busId,
        'full_name' => 'Mobile Auth Driver',
        'email' => 'mobile-auth-driver-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09172222222',
        'license_number' => 'MAD-DL-' . fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
    ], $overrides));
}
