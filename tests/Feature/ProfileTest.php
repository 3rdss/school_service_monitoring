<?php

use App\Models\Barangay;
use App\Models\Driver;
use App\Models\ParentModel;
use App\Models\Student;
use App\Models\User;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    $this->assertSame('Test User', $user->name);
    $this->assertSame('test@example.com', $user->email);
    $this->assertNull($user->email_verified_at);
});

test('profile information is synchronized with each linked role profile', function (string $role, string $modelClass) {
    $barangay = Barangay::create([
        'name' => 'Profile Sync Barangay',
    ]);

    $user = User::factory()->create([
        'role' => $role,
        'barangay_id' => $barangay->id,
    ]);

    $profile = $modelClass::create(array_filter([
        'user_id' => $user->id,
        'barangay_id' => $barangay->id,
        'full_name' => 'Original Profile Name',
        'email' => $user->email,
        'student_id_number' => in_array($role, ['student', 'parent'], true) ? 'PROFILE-SYNC-001' : null,
        'status' => in_array($role, ['student', 'parent'], true) ? 'approved' : null,
        'is_approved' => in_array($role, ['student', 'parent'], true) ? true : null,
        'is_active' => $role === 'driver' ? true : null,
    ], static fn (mixed $value): bool => $value !== null));

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Updated Profile Name',
            'email' => 'updated-' . $role . '@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'profile-updated')
        ->assertRedirect('/profile');

    expect($user->refresh()->name)->toBe('Updated Profile Name')
        ->and($user->email)->toBe('updated-' . $role . '@example.com')
        ->and($profile->refresh()->full_name)->toBe('Updated Profile Name')
        ->and($profile->email)->toBe('updated-' . $role . '@example.com');
})->with([
    'student' => ['student', Student::class],
    'parent' => ['parent', ParentModel::class],
    'driver' => ['driver', Driver::class],
]);

test('profile validation errors use the profile information error bag', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->patch('/profile', [
            'name' => 'Updated Name',
            'email' => $otherUser->email,
        ]);

    $response
        ->assertSessionHasErrorsIn('updateProfileInformation', 'email')
        ->assertRedirect('/profile');
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $this->assertNotNull($user->refresh()->email_verified_at);
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete('/profile', [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertSoftDeleted($user);
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->delete('/profile', [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrorsIn('userDeletion', 'password')
        ->assertRedirect('/profile');

    $this->assertNotNull($user->fresh());
});
