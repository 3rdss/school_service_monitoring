<?php

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

test('reset password link screen can be rendered', function () {
    $response = $this->get('/forgot-password');

    $response->assertStatus(200);
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPasswordNotification::class);
});

test('reset password link requests are throttled for the same email', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email])
        ->assertSessionHasNoErrors();

    $this->post('/forgot-password', ['email' => $user->email])
        ->assertSessionHasErrors([
            'email' => __(Password::RESET_THROTTLED),
        ]);

    Notification::assertSentToTimes($user, ResetPasswordNotification::class, 1);
});

test('reset password link can be requested again after throttle window', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email])
        ->assertSessionHasNoErrors();

    $this->travel(301)->seconds();

    $this->post('/forgot-password', ['email' => $user->email])
        ->assertSessionHasNoErrors();

    Notification::assertSentToTimes($user, ResetPasswordNotification::class, 2);
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) use ($user) {
        $response = $this->get('/reset-password/'.$notification->token.'?email='.urlencode($user->email));

        $response->assertStatus(200);

        return true;
    });
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) use ($user) {
        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'StrongPass!234',
            'password_confirmation' => 'StrongPass!234',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });
});

test('expired reset password link redirects to forgot password screen', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) use ($user) {
        $this->travel(61)->minutes();

        $response = $this->get('/reset-password/'.$notification->token.'?email='.urlencode($user->email));

        $response
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors([
                'email' => __(Password::INVALID_TOKEN),
            ]);

        return true;
    });
});

test('password cannot be reset with expired token', function () {
    Notification::fake();

    $user = User::factory()->create([
        'password' => 'OldStrongPass!234',
    ]);

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) use ($user) {
        $this->travel(61)->minutes();

        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'NewStrongPass!234',
            'password_confirmation' => 'NewStrongPass!234',
        ]);

        $response->assertSessionHasErrors([
            'email' => __(Password::INVALID_TOKEN),
        ]);

        $freshUser = $user->fresh();

        expect(Hash::check('OldStrongPass!234', $freshUser->password))->toBeTrue();
        expect(Hash::check('NewStrongPass!234', $freshUser->password))->toBeFalse();

        return true;
    });
});
