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

test('forgot password normalizes email before requesting a reset link', function () {
    Notification::fake();

    $user = User::factory()->create([
        'email' => 'normalized.reset@example.com',
    ]);

    $this->post('/forgot-password', [
        'email' => '  NORMALIZED.RESET@EXAMPLE.COM  ',
    ])->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'If this email is registered, check your inbox and spam folder for password reset instructions.');

    Notification::assertSentTo($user, ResetPasswordNotification::class);
});

test('forgot password uses the same generic response for an unknown email', function () {
    Notification::fake();

    $this->post('/forgot-password', [
        'email' => 'unknown.person@example.com',
    ])->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'If this email is registered, check your inbox and spam folder for password reset instructions.');

    Notification::assertNothingSent();
});

test('reset password link requests are throttled for the same email', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email])
        ->assertSessionHasNoErrors();

    $this->post('/forgot-password', ['email' => $user->email])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'If this email is registered, check your inbox and spam folder for password reset instructions.');

    Notification::assertSentToTimes($user, ResetPasswordNotification::class, 1);
});

test('forgot password rejects an incomplete domain suffix', function (string $email) {
    Notification::fake();

    $this->from('/forgot-password')
        ->post('/forgot-password', ['email' => $email])
        ->assertRedirect('/forgot-password')
        ->assertSessionHasErrors(['email' => 'Enter a valid email address, such as name@example.com.']);

    Notification::assertNothingSent();
})->with([
    'missing suffix' => 'viper@gmail',
    'one-letter suffix' => 'viper@gmail.c',
]);

test('forgot password renders the shared email format feedback', function () {
    $this->get('/forgot-password')
        ->assertOk()
        ->assertSee('data-registration-form', false)
        ->assertSee("emailInput?.addEventListener('blur'", false)
        ->assertSee('Email format is valid.');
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
