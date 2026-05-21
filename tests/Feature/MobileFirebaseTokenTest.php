<?php

use App\Models\Barangay;
use App\Models\User;
use App\Services\Firebase\FirebaseCustomTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('requires a bearer token before issuing a mobile firebase custom token', function () {
    $this->postJson('/api/mobile/firebase/custom-token')
        ->assertUnauthorized();
});

it('issues a mobile firebase custom token for an authenticated sanctum user', function () {
    config([
        'firebase.project_id' => 'school-service-test',
        'firebase.web.api_key' => 'test-api-key',
        'firebase.web.auth_domain' => 'school-service-test.firebaseapp.com',
        'firebase.web.app_id' => 'test-app-id',
        'firebase.web.messaging_sender_id' => '123456789',
    ]);

    $barangay = mobileFirebaseBarangay();
    $user = mobileFirebaseUser('student', $barangay->id, [
        'email' => 'mobile-firebase-student@example.test',
    ]);
    $token = $user->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->mock(FirebaseCustomTokenService::class, function ($mock) use ($user, $barangay) {
        $mock->shouldReceive('createToken')
            ->once()
            ->with('web_user_' . $user->id, [
                'user_id' => $user->id,
                'role' => 'student',
                'barangay_id' => $barangay->id,
                'is_active' => true,
                'is_approved' => true,
                'approval_status' => 'approved',
            ])
            ->andReturn('mock-mobile-firebase-custom-token');
    });

    $this->withToken($token)
        ->postJson('/api/mobile/firebase/custom-token')
        ->assertOk()
        ->assertJsonPath('custom_token', 'mock-mobile-firebase-custom-token')
        ->assertJsonPath('firebase.apiKey', 'test-api-key')
        ->assertJsonPath('firebase.authDomain', 'school-service-test.firebaseapp.com')
        ->assertJsonPath('firebase.projectId', 'school-service-test')
        ->assertJsonPath('firebase.appId', 'test-app-id')
        ->assertJsonPath('firebase.messagingSenderId', '123456789');
});

it('includes pending approval state in mobile firebase claims for active users', function () {
    $barangay = mobileFirebaseBarangay();
    $user = mobileFirebaseUser('parent', $barangay->id, [
        'email' => 'mobile-firebase-pending-parent@example.test',
        'approval_status' => 'pending',
        'is_approved' => false,
        'is_active' => true,
    ]);
    $token = $user->createToken('parent-phone', ['mobile:parent'])->plainTextToken;

    $this->mock(FirebaseCustomTokenService::class, function ($mock) use ($user, $barangay) {
        $mock->shouldReceive('createToken')
            ->once()
            ->with('web_user_' . $user->id, [
                'user_id' => $user->id,
                'role' => 'parent',
                'barangay_id' => $barangay->id,
                'is_active' => true,
                'is_approved' => false,
                'approval_status' => 'pending',
            ])
            ->andReturn('mock-pending-mobile-firebase-custom-token');
    });

    $this->withToken($token)
        ->postJson('/api/mobile/firebase/custom-token')
        ->assertOk()
        ->assertJsonPath('custom_token', 'mock-pending-mobile-firebase-custom-token');
});

function mobileFirebaseBarangay(): Barangay
{
    return Barangay::create([
        'name' => 'Mobile Firebase Barangay ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'MFB' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);
}

function mobileFirebaseUser(string $role, ?int $barangayId, array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'name' => 'Mobile Firebase User',
        'email' => 'mobile-firebase-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'password' => 'password',
        'role' => $role,
        'barangay_id' => $barangayId,
        'contact_number' => '09170000000',
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ], $overrides));
}
