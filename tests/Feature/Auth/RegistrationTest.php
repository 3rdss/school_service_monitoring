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
