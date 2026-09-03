<?php

test('generic registration redirects to role registration choices', function () {
    $response = $this->get('/register');

    $response->assertRedirect('/');
});

test('generic registration post does not create a logged in account', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertGuest();
    $response->assertRedirect('/');
});

test('student registration keeps the privacy agreement inside the form page', function () {
    $this->get(route('student.register.create'))
        ->assertOk()
        ->assertSee('id="registrationPrivacyModal"', false)
        ->assertSee('data-bs-target="#registrationPrivacyModal"', false)
        ->assertSee('data-registration-form', false)
        ->assertSee('validationAttempted', false)
        ->assertSee('minlength="12"', false)
        ->assertSee('pattern="20[0-9]{7,8}"', false)
        ->assertSee('maxlength="10"', false)
        ->assertSee('Must start with 20 and contain 9 or 10 digits.')
        ->assertSee('Use 12 or more characters with uppercase, lowercase, a number, and a symbol.')
        ->assertSee('Passwords do not match.')
        ->assertDontSee('Open Full Agreement');
});

test('parent registration keeps the privacy agreement inside the form page', function () {
    $this->get(route('parent.register.create'))
        ->assertOk()
        ->assertSee('id="registrationPrivacyModal"', false)
        ->assertSee('data-bs-target="#registrationPrivacyModal"', false)
        ->assertSee('data-registration-form', false)
        ->assertSee('validationAttempted', false)
        ->assertSee('minlength="12"', false)
        ->assertSee('pattern="20[0-9]{7,8}"', false)
        ->assertSee('maxlength="10"', false)
        ->assertSee('Must start with 20 and contain 9 or 10 digits.')
        ->assertSee('Use 12 or more characters with uppercase, lowercase, a number, and a symbol.')
        ->assertSee('Passwords do not match.')
        ->assertDontSee('Open Full Agreement');
});
