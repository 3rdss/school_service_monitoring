<?php

use App\Models\User;
use App\Models\FcmToken;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('requires a bearer token for mobile privacy agreement status and acceptance', function () {
    $this->getJson('/api/mobile/privacy-agreement/status')
        ->assertUnauthorized();

    $this->postJson('/api/mobile/privacy-agreement/accept', [
        'accepted' => true,
    ])->assertUnauthorized();
});

it('returns when the authenticated mobile user has not accepted the current terms', function () {
    $user = User::factory()->create([
        'privacy_terms_accepted_at' => null,
        'privacy_terms_version' => null,
    ]);
    $token = $user->createToken('test-phone')->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/privacy-agreement/status')
        ->assertOk()
        ->assertJsonPath('privacy_terms.accepted', false)
        ->assertJsonPath('privacy_terms.current_version', config('privacy.terms_version'))
        ->assertJsonPath('privacy_terms.accepted_version', null)
        ->assertJsonPath('privacy_terms.accepted_at', null);
});

it('treats an older accepted version as requiring current terms acceptance', function () {
    $user = User::factory()->create([
        'privacy_terms_accepted_at' => now()->subDay(),
        'privacy_terms_version' => 'older-version',
    ]);
    $token = $user->createToken('test-phone')->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/privacy-agreement/status')
        ->assertOk()
        ->assertJsonPath('privacy_terms.accepted', false)
        ->assertJsonPath('privacy_terms.accepted_version', 'older-version');
});

it('records current mobile privacy acceptance only after explicit agreement', function () {
    $user = User::factory()->create([
        'privacy_terms_accepted_at' => null,
        'privacy_terms_version' => null,
    ]);
    $token = $user->createToken('test-phone')->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/privacy-agreement/accept', [
            'accepted' => false,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('accepted');

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'privacy_terms_accepted_at' => null,
        'privacy_terms_version' => null,
    ]);

    $this->withToken($token)
        ->postJson('/api/mobile/privacy-agreement/accept', [
            'accepted' => true,
        ])
        ->assertOk()
        ->assertJsonPath('privacy_terms.accepted', true)
        ->assertJsonPath('privacy_terms.current_version', config('privacy.terms_version'))
        ->assertJsonPath('privacy_terms.accepted_version', config('privacy.terms_version'));

    $user->refresh();

    expect($user->privacy_terms_accepted_at)->not->toBeNull()
        ->and($user->privacy_terms_version)->toBe(config('privacy.terms_version'));
});

it('blocks protected mobile features until the current agreement is accepted', function () {
    $user = User::factory()->create([
        'role' => 'student',
        'privacy_terms_accepted_at' => null,
        'privacy_terms_version' => null,
    ]);
    $token = $user->createToken('test-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/notifications')
        ->assertForbidden()
        ->assertJsonPath(
            'message',
            'Accept the current Privacy Notice & User Agreement before continuing.'
        )
        ->assertJsonPath('privacy_terms.accepted', false);

    $this->withToken($token)
        ->getJson('/api/mobile/me')
        ->assertOk()
        ->assertJsonPath('privacy_terms.accepted', false);

    $this->withToken($token)
        ->postJson('/api/mobile/privacy-agreement/accept', [
            'accepted' => true,
        ])
        ->assertOk();

    $this->withToken($token)
        ->getJson('/api/mobile/notifications')
        ->assertOk();
});

it('allows an unaccepted mobile user to remove their device token before logout', function () {
    $user = User::factory()->create([
        'privacy_terms_accepted_at' => null,
        'privacy_terms_version' => null,
    ]);
    $token = $user->createToken('test-phone')->plainTextToken;

    FcmToken::create([
        'user_id' => $user->id,
        'token' => 'unaccepted-user-device-token',
        'device_type' => 'android',
        'last_used_at' => now(),
    ]);

    $this->withToken($token)
        ->deleteJson('/api/mobile/fcm-token', [
            'token' => 'unaccepted-user-device-token',
        ])
        ->assertOk();

    $this->assertDatabaseMissing('fcm_tokens', [
        'user_id' => $user->id,
        'token' => 'unaccepted-user-device-token',
    ]);
});
