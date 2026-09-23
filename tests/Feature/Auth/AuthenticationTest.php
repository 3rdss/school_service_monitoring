<?php

use App\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200)
        ->assertSee("emailInput.value = emailInput.value.trim().toLowerCase();", false)
        ->assertSee("emailInput?.addEventListener('blur', normalizeEmail);", false);
});

test('login screen is not cached by the browser', function () {
    $response = $this->get('/login')
        ->assertStatus(200)
        ->assertHeader('Pragma', 'no-cache')
        ->assertHeader('Expires', '0');

    expect($response->headers->get('Cache-Control'))
        ->toContain('no-store')
        ->toContain('no-cache')
        ->toContain('must-revalidate')
        ->toContain('max-age=0');
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('login trims and lowercases email before authentication', function () {
    $user = User::factory()->create([
        'email' => 'normalized.login@example.com',
    ]);

    $this->post('/login', [
        'email' => '  NORMALIZED.LOGIN@EXAMPLE.COM  ',
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('inactive users cannot authenticate using the login screen', function () {
    $user = User::factory()->create([
        'is_active' => false,
    ]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasErrors([
        'email' => 'Your account is inactive. Please contact the administrator.',
    ]);

    $this->assertGuest();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('fifth wrong login attempt immediately starts the 120 second cooldown', function () {
    $user = User::factory()->create();

    for ($attempt = 1; $attempt <= 4; $attempt++) {
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors([
            'email' => trans('auth.failed'),
        ]);
    }

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertSessionHasErrors([
        'email' => trans('auth.throttle', [
            'seconds' => 120,
            'minutes' => 2,
        ]),
    ]);

    $this->assertGuest();
});

test('cooldown remaining time survives reloads and repeated submits', function () {
    $user = User::factory()->create();

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);
    }

    $this->travel(40)->seconds();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $message = $response->baseResponse->getSession()->get('errors')->get('email')[0] ?? '';

    preg_match('/try again in (\d+) seconds/i', $message, $matches);

    expect((int) ($matches[1] ?? 0))
        ->toBeLessThan(120)
        ->toBeGreaterThanOrEqual(75);

    $this->assertGuest();
    $this->travelBack();
});

test('correct password cannot bypass login cooldown', function () {
    $user = User::factory()->create();

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);
    }

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $message = $response->baseResponse->getSession()->get('errors')->get('email')[0] ?? '';

    expect($message)->toContain('Too many login attempts. Please try again in');

    $this->assertGuest();
});

test('different email from the same ip can still login during another email cooldown', function () {
    $lockedUser = User::factory()->create();
    $otherUser = User::factory()->create();

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $this->post('/login', [
            'email' => $lockedUser->email,
            'password' => 'wrong-password',
        ]);
    }

    $this->post('/login', [
        'email' => $otherUser->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($otherUser);
});

test('successful login clears previous failed login attempts', function () {
    $user = User::factory()->create();

    for ($attempt = 1; $attempt <= 4; $attempt++) {
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);
    }

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);

    auth()->logout();
    $this->flushSession();

    for ($attempt = 1; $attempt <= 4; $attempt++) {
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors([
            'email' => trans('auth.failed'),
        ]);
    }
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/')
        ->assertHeader('Pragma', 'no-cache')
        ->assertHeader('Expires', '0');

    expect($response->headers->get('Cache-Control'))
        ->toContain('no-store')
        ->toContain('no-cache')
        ->toContain('must-revalidate')
        ->toContain('max-age=0');
});

test('authenticated private pages are not cached by the browser', function () {
    $user = User::factory()->create([
        'role' => 'student',
        'is_active' => true,
    ]);

    $response = $this->actingAs($user)
        ->get('/general/dashboard')
        ->assertStatus(200)
        ->assertHeader('Pragma', 'no-cache')
        ->assertHeader('Expires', '0');

    expect($response->headers->get('Cache-Control'))
        ->toContain('no-store')
        ->toContain('no-cache')
        ->toContain('must-revalidate')
        ->toContain('max-age=0');
});
