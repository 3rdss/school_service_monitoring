<?php

it('returns a successful response', function () {
    $response = $this->get('/');

    $response
        ->assertStatus(200)
        ->assertSee('Get the Android App')
        ->assertSee('Download Android App')
        ->assertSee('/downloads/school-service-monitoring-1.0.0-build3.apk', false)
        ->assertDontSee('/downloads/school-service-monitoring-1.0.0-build2.apk', false)
        ->assertSee('download the app only from this official website')
        ->assertDontSee('Pilot')
        ->assertDontSee('authorized mobile testing')
        ->assertSee('href="#android-app"', false)
        ->assertSee('images/android-app-download-build3-qr.svg', false)
        ->assertDontSee('images/android-pilot-download-qr.svg', false);
});
