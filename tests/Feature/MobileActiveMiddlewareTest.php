<?php

use App\Models\Barangay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('blocks inactive mobile users from protected mobile api endpoints', function () {
    $barangay = mobileActiveMiddlewareBarangay();
    $user = mobileActiveMiddlewareUser('student', $barangay->id, [
        'is_active' => false,
    ]);
    $token = $user->createToken('old-student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/me')
        ->assertForbidden()
        ->assertJsonPath('message', 'This account is inactive. Please contact your administrator.');
});

it('blocks inactive mobile users from firebase custom token issuance', function () {
    $barangay = mobileActiveMiddlewareBarangay();
    $user = mobileActiveMiddlewareUser('student', $barangay->id, [
        'is_active' => false,
    ]);
    $token = $user->createToken('old-student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/firebase/custom-token')
        ->assertForbidden()
        ->assertJsonPath('message', 'This account is inactive. Please contact your administrator.');
});

it('still lets inactive mobile users logout and revoke their current token', function () {
    $barangay = mobileActiveMiddlewareBarangay();
    $user = mobileActiveMiddlewareUser('student', $barangay->id, [
        'is_active' => false,
    ]);
    $token = $user->createToken('old-student-phone', ['mobile:student'])->plainTextToken;

    expect($user->tokens()->count())->toBe(1);

    $this->withToken($token)
        ->postJson('/api/mobile/logout')
        ->assertOk()
        ->assertJsonPath('message', 'Logged out successfully.');

    expect($user->tokens()->count())->toBe(0);
});

it('allows active mobile users through the mobile active middleware', function () {
    $barangay = mobileActiveMiddlewareBarangay();
    $user = mobileActiveMiddlewareUser('student', $barangay->id);
    $token = $user->createToken('active-student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/me')
        ->assertOk()
        ->assertJsonPath('user.id', $user->id);
});

function mobileActiveMiddlewareBarangay(): Barangay
{
    return Barangay::create([
        'name' => 'Mobile Active Middleware Barangay ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'MAM' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);
}

function mobileActiveMiddlewareUser(string $role, ?int $barangayId, array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'name' => 'Mobile Active Middleware User',
        'email' => 'mobile-active-middleware-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'password' => 'password',
        'role' => $role,
        'barangay_id' => $barangayId,
        'contact_number' => '09170000000',
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ], $overrides));
}
