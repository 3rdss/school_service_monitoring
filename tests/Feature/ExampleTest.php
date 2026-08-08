<?php

it('returns a successful response', function () {
    $response = $this->get('/');

    $response
        ->assertStatus(200)
        ->assertSee('Download Android Pilot App')
        ->assertSee('/downloads/school-service-monitoring-1.0.0-build2.apk', false)
        ->assertSee('Pilot version 1.0.0 (Build 2)')
        ->assertSee('images/android-pilot-download-qr.svg', false);
});
