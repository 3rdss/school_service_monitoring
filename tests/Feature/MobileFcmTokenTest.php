<?php

use App\Models\Barangay;
use App\Models\FcmToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('requires a bearer token before saving a mobile fcm token', function () {
    $this->postJson('/api/mobile/fcm-token', [
        'token' => 'guest-mobile-fcm-token',
        'device_type' => 'android',
    ])->assertUnauthorized();

    expect(FcmToken::query()->count())->toBe(0);
});

it('saves a mobile fcm token to the authenticated sanctum user', function () {
    $barangay = mobileFcmBarangay();
    $user = mobileFcmUser('student', $barangay->id);
    $token = $user->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/fcm-token', [
            'token' => 'student-mobile-fcm-token',
            'device_type' => 'android',
        ])
        ->assertOk()
        ->assertJsonPath('message', 'Mobile FCM token saved successfully.')
        ->assertJsonPath('data.user_id', $user->id)
        ->assertJsonPath('data.device_type', 'android')
        ->assertJsonMissingPath('data.token');

    $this->assertDatabaseHas('fcm_tokens', [
        'user_id' => $user->id,
        'token' => 'student-mobile-fcm-token',
        'device_type' => 'android',
    ]);
});

it('prevents pending or rejected student and parent accounts from registering mobile fcm tokens', function (string $role, string $approvalStatus) {
    $barangay = mobileFcmBarangay();
    $user = mobileFcmUser($role, $barangay->id, [
        'approval_status' => $approvalStatus,
        'is_approved' => false,
    ]);
    $token = $user->createToken("{$role}-phone", ["mobile:{$role}"])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/fcm-token', [
            'token' => "{$role}-{$approvalStatus}-mobile-fcm-token",
            'device_type' => 'android',
        ])
        ->assertForbidden()
        ->assertJsonPath('message', 'Approval is required before this device can receive mobile notifications.');

    $this->assertDatabaseMissing('fcm_tokens', [
        'user_id' => $user->id,
        'token' => "{$role}-{$approvalStatus}-mobile-fcm-token",
    ]);
})->with([
    ['student', 'pending'],
    ['student', 'rejected'],
    ['parent', 'pending'],
    ['parent', 'rejected'],
]);

it('updates an existing mobile fcm token when the same device switches users', function () {
    $barangay = mobileFcmBarangay();
    $oldUser = mobileFcmUser('student', $barangay->id, [
        'email' => 'old-mobile-fcm@example.test',
    ]);
    $newUser = mobileFcmUser('parent', $barangay->id, [
        'email' => 'new-mobile-fcm@example.test',
    ]);
    $token = $newUser->createToken('parent-phone', ['mobile:parent'])->plainTextToken;

    FcmToken::create([
        'user_id' => $oldUser->id,
        'token' => 'shared-mobile-device-fcm-token',
        'device_type' => 'android',
        'last_used_at' => now()->subDay(),
    ]);

    $this->withToken($token)
        ->postJson('/api/mobile/fcm-token', [
            'token' => 'shared-mobile-device-fcm-token',
            'device_type' => 'ios',
        ])
        ->assertOk()
        ->assertJsonPath('data.user_id', $newUser->id)
        ->assertJsonPath('data.device_type', 'ios');

    expect(FcmToken::query()->where('token', 'shared-mobile-device-fcm-token')->count())->toBe(1);

    $this->assertDatabaseHas('fcm_tokens', [
        'user_id' => $newUser->id,
        'token' => 'shared-mobile-device-fcm-token',
        'device_type' => 'ios',
    ]);

    $this->assertDatabaseMissing('fcm_tokens', [
        'user_id' => $oldUser->id,
        'token' => 'shared-mobile-device-fcm-token',
    ]);
});

it('removes only the authenticated users matching mobile fcm token', function () {
    $barangay = mobileFcmBarangay();
    $currentUser = mobileFcmUser('driver', $barangay->id, [
        'email' => 'current-mobile-fcm@example.test',
    ]);
    $otherUser = mobileFcmUser('student', $barangay->id, [
        'email' => 'other-mobile-fcm@example.test',
    ]);
    $token = $currentUser->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    FcmToken::create([
        'user_id' => $currentUser->id,
        'token' => 'current-user-mobile-fcm-token',
        'device_type' => 'android',
        'last_used_at' => now(),
    ]);

    FcmToken::create([
        'user_id' => $otherUser->id,
        'token' => 'other-user-mobile-fcm-token',
        'device_type' => 'android',
        'last_used_at' => now(),
    ]);

    $this->withToken($token)
        ->deleteJson('/api/mobile/fcm-token', [
            'token' => 'current-user-mobile-fcm-token',
        ])
        ->assertOk()
        ->assertJsonPath('message', 'Mobile FCM token removed successfully.')
        ->assertJsonPath('deleted', true);

    $this->assertDatabaseMissing('fcm_tokens', [
        'user_id' => $currentUser->id,
        'token' => 'current-user-mobile-fcm-token',
    ]);

    $this->assertDatabaseHas('fcm_tokens', [
        'user_id' => $otherUser->id,
        'token' => 'other-user-mobile-fcm-token',
    ]);
});

it('does not remove another users mobile fcm token', function () {
    $barangay = mobileFcmBarangay();
    $currentUser = mobileFcmUser('student', $barangay->id, [
        'email' => 'not-owner-mobile-fcm@example.test',
    ]);
    $otherUser = mobileFcmUser('parent', $barangay->id, [
        'email' => 'owner-mobile-fcm@example.test',
    ]);
    $token = $currentUser->createToken('student-phone', ['mobile:student'])->plainTextToken;

    FcmToken::create([
        'user_id' => $otherUser->id,
        'token' => 'owned-by-other-user-mobile-fcm-token',
        'device_type' => 'ios',
        'last_used_at' => now(),
    ]);

    $this->withToken($token)
        ->deleteJson('/api/mobile/fcm-token', [
            'token' => 'owned-by-other-user-mobile-fcm-token',
        ])
        ->assertOk()
        ->assertJsonPath('deleted', false);

    $this->assertDatabaseHas('fcm_tokens', [
        'user_id' => $otherUser->id,
        'token' => 'owned-by-other-user-mobile-fcm-token',
    ]);
});

function mobileFcmBarangay(): Barangay
{
    return Barangay::create([
        'name' => 'Mobile FCM Barangay ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'MFC' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);
}

function mobileFcmUser(string $role, ?int $barangayId, array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'name' => 'Mobile FCM User',
        'email' => 'mobile-fcm-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'password' => 'password',
        'role' => $role,
        'barangay_id' => $barangayId,
        'contact_number' => '09170000000',
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ], $overrides));
}
