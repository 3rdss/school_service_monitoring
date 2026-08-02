<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('rate limits repeated student registration submissions and resets after the window', function () {
    $payload = [
        'email' => 'throttled-student-registration@example.test',
    ];

    foreach (range(1, 5) as $attempt) {
        $this->from(route('student.register.create'))
            ->post(route('student.register.store'), $payload)
            ->assertRedirect(route('student.register.create'))
            ->assertSessionHasErrors('barangay_id')
            ->assertSessionDoesntHaveErrors('registration');
    }

    $this->from(route('student.register.create'))
        ->post(route('student.register.store'), $payload)
        ->assertRedirect(route('student.register.create'))
        ->assertSessionHasErrors('registration');

    $this->travel(601)->seconds();

    $this->from(route('student.register.create'))
        ->post(route('student.register.store'), $payload)
        ->assertRedirect(route('student.register.create'))
        ->assertSessionHasErrors('barangay_id')
        ->assertSessionDoesntHaveErrors('registration');
});

it('rate limits repeated parent registration submissions without affecting student registration', function () {
    $payload = [
        'email' => 'throttled-parent-registration@example.test',
    ];

    foreach (range(1, 5) as $attempt) {
        $this->post(route('parent.register.store'), $payload)
            ->assertSessionHasErrors('barangay_id');
    }

    $this->post(route('parent.register.store'), $payload)
        ->assertSessionHasErrors('registration');

    $this->post(route('student.register.store'), $payload)
        ->assertSessionHasErrors('barangay_id')
        ->assertSessionDoesntHaveErrors('registration');
});

it('rate limits repeated contact requests with an understandable retry message', function () {
    config()->set('features.public_contact_requests', true);

    $payload = [
        'email' => 'throttled-contact-request@example.test',
    ];

    foreach (range(1, 3) as $attempt) {
        $this->post(route('contact-requests.store'), $payload)
            ->assertSessionHasErrors('contact_person');
    }

    $this->post(route('contact-requests.store'), $payload)
        ->assertSessionHasErrors('contact_request');
});
