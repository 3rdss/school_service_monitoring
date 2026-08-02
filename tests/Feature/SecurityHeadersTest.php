<?php

it('adds safe browser security headers to web responses', function () {
    $response = $this->get('/');

    $response->assertOk();
    expect($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')
        ->and($response->headers->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin')
        ->and($response->headers->get('Permissions-Policy'))
        ->toBe('camera=(self), geolocation=(self), microphone=()')
        ->and($response->headers->has('Content-Security-Policy'))->toBeFalse();
});

it('adds the same safe headers to api responses', function () {
    $response = $this->postJson('/api/mobile/login', []);

    $response->assertUnprocessable();
    expect($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')
        ->and($response->headers->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin')
        ->and($response->headers->get('Permissions-Policy'))
        ->toBe('camera=(self), geolocation=(self), microphone=()');
});
