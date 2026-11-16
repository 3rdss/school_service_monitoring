<?php

use App\Models\Barangay;
use App\Models\AuditLog;
use App\Models\BoardingLog;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\ParentModel;
use App\Models\PickupPoint;
use App\Models\RouteModel;
use App\Models\Student;
use App\Models\StudentQrToken;
use App\Models\StudentReusableQrCredential;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use App\Models\User;
use App\Services\FcmService;
use App\Services\NotificationEventService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;

uses(RefreshDatabase::class);

it('submits camera QR scans directly while retaining review for manual fallback', function () {
    $driverDashboard = file_get_contents(resource_path('views/driver/dashboard.blade.php'));

    expect($driverDashboard)
        ->toContain("if (scanSource === 'qr')")
        ->toContain('finalizeQrBoarding(scannedToken, scanSource)')
        ->toContain('Review Manual Token')
        ->toContain('driverQrPreviewUrl')
        ->toContain("@env('local')")
        ->toContain('id="qrImageFile"')
        ->toContain("setScanStatus('Waiting for camera permission...', 'info')")
        ->toContain('await html5QrCode.start(')
        ->toContain("errorName === 'NotAllowedError'")
        ->toContain("set Camera to Allow")
        ->toContain('You may also use Manual Token Fallback.')
        ->toContain("showQrBoardingError(message, 'Camera unavailable', false)")
        ->toContain("qrScanAgainButton.textContent = allowScannerRestart ? 'Scan Again' : 'Close'")
        ->toContain('Scan the Student\'s current QR or enter the token manually.')
        ->toContain('maxlength="64"')
        ->not->toContain('Must be exactly 64 characters.')
        ->not->toContain('Check camera permission or use image/manual fallback.');
});

it('uses the generic wording only for malformed or unknown qr values', function () {
    $context = mobileQrBoardingContext();
    $driverToken = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;
    $invalidMessage = 'QR is invalid or not registered.';

    $this->withToken($driverToken)
        ->postJson(route('api.mobile.driver.qr-validation.preview'), [
            'qr_token' => 'random-google-qr',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', $invalidMessage);

    $unknownToken = str_repeat('X', 64);
    $this->withToken($driverToken)
        ->postJson(route('api.mobile.driver.qr-validation.preview'), [
            'qr_token' => $unknownToken,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', $invalidMessage);

    $this->withToken($driverToken)
        ->postJson(route('api.mobile.driver.qr-validation.store'), [
            'qr_token' => $unknownToken,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', $invalidMessage);

    $this->assertDatabaseMissing('boarding_logs', [
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'scan_source' => 'qr',
    ]);
});

it('uses separate wording for a valid qr registered under another company', function () {
    $context = mobileQrBoardingContext();
    $driverToken = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;
    $otherCompany = mobileQrBoardingBarangay();
    $otherStudentUser = mobileQrBoardingUser('student', $otherCompany->id);
    $otherStudent = Student::create([
        'user_id' => $otherStudentUser->id,
        'barangay_id' => $otherCompany->id,
        'student_id_number' => fake()->unique()->numerify('#########'),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Other Company QR Student',
        'email' => 'other-company-qr-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09174444444',
        'status' => 'approved',
        'is_approved' => true,
    ]);
    $otherCompanyToken = mobileQrBoardingToken($otherCompany->id, $otherStudent->id);
    $companyMessage = 'No Student in this Company is registered with this QR.';

    $this->withToken($driverToken)
        ->postJson(route('api.mobile.driver.qr-validation.preview'), [
            'qr_token' => $otherCompanyToken->token,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', $companyMessage);

    $this->withToken($driverToken)
        ->postJson(route('api.mobile.driver.qr-validation.store'), [
            'qr_token' => $otherCompanyToken->token,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', $companyMessage);
});

it('uses generic invalid wording for malformed web manual qr input', function () {
    $context = mobileQrBoardingContext();
    $invalidMessage = 'QR is invalid or not registered.';

    $this->actingAs($context['driverUser'])
        ->from(route('driver.dashboard'))
        ->post(route('driver.qr.validate.store'), [
            'qr_token' => 'random-google-qr',
            'scan_source' => 'manual',
        ])
        ->assertRedirect(route('driver.dashboard'))
        ->assertSessionHasErrors(['qr_token' => $invalidMessage]);
});

it('asks the Student to show their current qr only when the qr expired or is inactive', function () {
    $context = mobileQrBoardingContext();
    $driverToken = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;
    $expiredMessage = 'QR has expired. Ask the Student to show their current QR.';
    $inactiveMessage = 'QR is inactive. Ask the Student to show their current QR.';
    $expiredQr = mobileQrBoardingToken($context['barangay']->id, $context['student']->id);
    $expiredQr->update(['expires_at' => now()->subMinute()]);
    $inactiveQr = mobileQrBoardingToken($context['barangay']->id, $context['student']->id);
    $inactiveQr->update(['is_active' => false]);

    $this->withToken($driverToken)
        ->postJson(route('api.mobile.driver.qr-validation.preview'), [
            'qr_token' => $expiredQr->token,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', $expiredMessage);

    $this->withToken($driverToken)
        ->postJson(route('api.mobile.driver.qr-validation.preview'), [
            'qr_token' => $inactiveQr->token,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', $inactiveMessage);

    $this->withToken($driverToken)
        ->postJson(route('api.mobile.driver.qr-validation.store'), [
            'qr_token' => $expiredQr->token,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', $expiredMessage);

    $this->withToken($driverToken)
        ->postJson(route('api.mobile.driver.qr-validation.store'), [
            'qr_token' => $inactiveQr->token,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', $inactiveMessage);
});

it('requires a bearer token for the mobile student qr token endpoint', function () {
    $this->getJson('/api/mobile/student/qr-token')
        ->assertUnauthorized();
});

it('rejects non-student users from the mobile student qr token endpoint', function () {
    $context = mobileQrBoardingContext();
    $driverToken = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($driverToken)
        ->getJson('/api/mobile/student/qr-token')
        ->assertForbidden();
});

it('returns a limited qr response for a pending student', function () {
    $barangay = mobileQrBoardingBarangay();
    $studentUser = mobileQrBoardingUser('student', $barangay->id);
    Student::create([
        'user_id' => $studentUser->id,
        'barangay_id' => $barangay->id,
        'student_id_number' => 'MQB' . fake()->unique()->numerify('######'),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Pending Mobile QR Student',
        'email' => 'pending-mobile-qr-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09171111111',
        'status' => 'pending',
        'is_approved' => false,
    ]);
    $token = $studentUser->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/mobile/student/qr-token')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('can_generate', false)
        ->assertJsonPath('active_qr_token', null);
});

it('lets an approved student refresh and view a mobile qr token', function () {
    $context = mobileQrBoardingContext();
    $oldToken = StudentQrToken::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'token' => str_repeat('a', 64),
        'expires_at' => now()->addMinute(),
        'used_at' => null,
        'is_active' => true,
    ]);
    $studentToken = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($studentToken)
        ->postJson('/api/mobile/student/qr-token/refresh')
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonStructure([
            'active_qr_token' => [
                'id',
                'token',
                'expires_at',
                'expires_in_seconds',
                'is_active',
            ],
        ]);

    expect($oldToken->fresh()->is_active)->toBeFalse();

    $activeToken = StudentQrToken::where('student_id', $context['student']->id)
        ->where('is_active', true)
        ->firstOrFail();

    $this->withToken($studentToken)
        ->getJson('/api/mobile/student/qr-token')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('can_generate', true)
        ->assertJsonPath('active_qr_token.id', $activeToken->id)
        ->assertJsonPath('active_qr_token.token', $activeToken->token);
});

it('lets an approved student generate view and replace one reusable qr credential', function () {
    $context = mobileQrBoardingContext();
    $studentToken = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $generated = $this->withToken($studentToken)
        ->postJson(route('api.mobile.student.qr-token.reusable.generate'))
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('reusable_qr_credential.is_active', true)
        ->json('reusable_qr_credential.token');

    expect($generated)->toBeString()->toHaveLength(64);

    $this->withToken($studentToken)
        ->getJson(route('api.mobile.student.qr-token.show'))
        ->assertOk()
        ->assertJsonPath('reusable_qr_credential.token', $generated);

    $sameCredential = $this->withToken($studentToken)
        ->postJson(route('api.mobile.student.qr-token.reusable.generate'))
        ->assertOk()
        ->json('reusable_qr_credential.token');

    expect($sameCredential)->toBe($generated)
        ->and(StudentReusableQrCredential::where('student_id', $context['student']->id)->count())->toBe(1);

    $replacement = $this->withToken($studentToken)
        ->postJson(route('api.mobile.student.qr-token.reusable.replace'))
        ->assertCreated()
        ->json('reusable_qr_credential.token');

    expect($replacement)->not->toBe($generated)
        ->and(StudentReusableQrCredential::where('student_id', $context['student']->id)->count())->toBe(1);
});

it('shows the reusable qr inside the existing web my qr page', function () {
    $context = mobileQrBoardingContext();

    $this->actingAs($context['studentUser'])
        ->post(route('student.qr.reusable.generate'))
        ->assertRedirect(route('student.qr.index'));

    $credential = StudentReusableQrCredential::where('student_id', $context['student']->id)
        ->firstOrFail();

    $response = $this->actingAs($context['studentUser'])
        ->get(route('student.qr.index'));

    $response
        ->assertOk()
        ->assertSee('Dynamic QR')
        ->assertSee('data-bs-target="#reusableQrPanel"', false)
        ->assertSee('action="'.route('student.qr.reusable.replace').'"', false)
        ->assertSee('Replace Reusable QR?')
        ->assertSee('Dynamic QR tokens are separate and remain unchanged.')
        ->assertSee('data-confirm-label="Replace Reusable QR"', false)
        ->assertSee('student-reusable-replace-action', false)
        ->assertDontSee('onsubmit="return confirm(', false)
        ->assertSee($credential->token(), false);

    $modalMarkup = str($response->getContent())
        ->between('<!-- destructive-confirmation:start -->', '<!-- destructive-confirmation:end -->')
        ->toString();

    expect($modalMarkup)
        ->not->toContain($credential->token())
        ->not->toContain('encrypted_token')
        ->not->toContain('token_hash');

    $previousToken = $credential->token();

    $this->actingAs($context['studentUser'])
        ->post(route('student.qr.reusable.replace'))
        ->assertRedirect(route('student.qr.index'))
        ->assertSessionHas('success', 'Reusable QR replaced. The previous QR is no longer valid.');

    $replacement = StudentReusableQrCredential::where('student_id', $context['student']->id)->firstOrFail();

    expect($replacement->token())->not->toBe($previousToken)
        ->and(AuditLog::where('student_id', $context['student']->id)
            ->where('action_type', 'student_reusable_qr_replaced')
            ->exists())->toBeTrue();
});

it('keeps the web qr page available when a reusable credential cannot be decrypted', function () {
    $context = mobileQrBoardingContext();
    $credential = StudentReusableQrCredential::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'token_hash' => StudentReusableQrCredential::hashToken(str_repeat('a', 64)),
        'encrypted_token' => 'invalid-encrypted-token',
        'revoked_at' => null,
    ]);

    $this->actingAs($context['studentUser'])
        ->get(route('student.qr.index'))
        ->assertOk()
        ->assertSee('Your saved reusable QR could not be displayed.')
        ->assertSee('The saved reusable QR cannot be displayed.')
        ->assertSee('action="'.route('student.qr.reusable.replace').'"', false)
        ->assertDontSee('DecryptException');

    expect($credential->fresh()->encrypted_token)->toBe('invalid-encrypted-token')
        ->and($credential->fresh()->revoked_at)->toBeNull();

    $this->actingAs($context['studentUser'])
        ->post(route('student.qr.reusable.replace'))
        ->assertRedirect(route('student.qr.index'))
        ->assertSessionHas('success', 'Reusable QR replaced. The previous QR is no longer valid.');

    $replacement = $credential->fresh();

    expect($replacement->encrypted_token)
        ->not->toBe('invalid-encrypted-token')
        ->and(strlen($replacement->token()))->toBe(64)
        ->and(AuditLog::where('student_id', $context['student']->id)
            ->where('action_type', 'student_reusable_qr_replaced')
            ->exists())->toBeTrue();
});

it('boards once per active trip with a reusable qr and allows it on a later trip', function () {
    $context = mobileQrBoardingContext();
    $dynamicToken = mobileQrBoardingToken($context['barangay']->id, $context['student']->id);
    $rawToken = bin2hex(random_bytes(32));
    StudentReusableQrCredential::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'token_hash' => StudentReusableQrCredential::hashToken($rawToken),
        'encrypted_token' => Crypt::encryptString($rawToken),
        'revoked_at' => null,
    ]);
    $driverToken = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->mock(FcmService::class, function ($mock) {
        $mock->shouldReceive('sendToUser')->times(4)->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->withToken($driverToken)
        ->postJson(route('api.mobile.driver.qr-validation.preview'), [
            'qr_token' => $rawToken,
            'scan_source' => 'qr',
        ])
        ->assertOk()
        ->assertJsonPath('data.boarding_preview.scan_source', 'REUSABLE QR')
        ->assertJsonPath('data.boarding_preview.qr_type', 'reusable');

    $this->withToken($driverToken)
        ->postJson(route('api.mobile.driver.qr-validation.store'), [
            'qr_token' => $rawToken,
            'scan_source' => 'qr',
        ])
        ->assertOk()
        ->assertJsonPath('data.boarding_log.scan_source', 'qr_reusable')
        ->assertJsonPath('data.boarding_log.scan_source_label', 'Reusable QR');

    $reusableBoardingLog = BoardingLog::where('student_id', $context['student']->id)->firstOrFail();
    expect($reusableBoardingLog->scan_source_label)->toBe('Reusable QR');

    expect($dynamicToken->fresh()->is_active)->toBeFalse()
        ->and($dynamicToken->fresh()->used_at)->toBeNull();

    $this->withToken($driverToken)
        ->postJson(route('api.mobile.driver.qr-validation.store'), [
            'qr_token' => $rawToken,
            'scan_source' => 'qr',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Student already boarded for this trip.');

    $context['trip']->update(['trip_status' => 'ended', 'ended_at' => now()]);
    $laterTrip = Trip::create([
        'barangay_id' => $context['barangay']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_status' => 'active',
        'trip_direction' => 'return',
        'started_at' => now(),
        'ended_at' => null,
    ]);

    $this->withToken($driverToken)
        ->postJson(route('api.mobile.driver.qr-validation.store'), [
            'qr_token' => $rawToken,
            'scan_source' => 'qr',
        ])
        ->assertOk()
        ->assertJsonPath('data.boarding_log.scan_source', 'qr_reusable');

    $this->assertDatabaseHas('boarding_logs', [
        'student_id' => $context['student']->id,
        'trip_id' => $laterTrip->id,
        'scan_source' => 'qr_reusable',
    ]);
});

it('lets an assigned mobile driver validate a student qr token and create a boarding log', function () {
    $context = mobileQrBoardingContext();
    $qrToken = mobileQrBoardingToken($context['barangay']->id, $context['student']->id);
    $driverToken = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->mock(FcmService::class, function ($mock) use ($context) {
        $mock->shouldReceive('sendToUser')
            ->twice()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                in_array($userId, [$context['studentUser']->id, $context['parentUser']->id], true)
                && in_array($title, ['Boarding Confirmed', 'Boarding Confirmation'], true)
                && in_array($data['type'], [
                    NotificationEventService::TYPE_STUDENT_BOARDING_CONFIRMATION,
                    NotificationEventService::TYPE_BOARDING_CONFIRMATION,
                ], true)
                && $data['student_id'] === (string) $context['student']->id
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->withToken($driverToken)
        ->postJson('/api/mobile/driver/qr-validation', [
            'qr_token' => $qrToken->token,
            'scan_source' => 'qr',
        ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.boarding_log.student_name', 'Mobile QR Boarding Student')
        ->assertJsonPath('data.boarding_log.scan_source', 'qr')
        ->assertJsonPath('data.boarding_confirmation.student_name', 'Mobile QR Boarding Student')
        ->assertJsonPath('data.boarding_confirmation.student_id_number', $context['student']->student_id_number)
        ->assertJsonPath('data.boarding_confirmation.pickup_point_name', 'Mobile QR Boarding Pickup')
        ->assertJsonPath('data.boarding_confirmation.bus_name', 'Mobile QR Boarding Bus')
        ->assertJsonPath('data.boarding_confirmation.route_name', 'Mobile QR Boarding Route')
        ->assertJsonPath('data.boarding_confirmation.trip_id', $context['trip']->id)
        ->assertJsonPath('data.boarding_confirmation.trip_direction_label', 'Outbound')
        ->assertJsonPath('data.boarding_confirmation.scan_source', 'Dynamic QR')
        ->assertJsonPath('data.closed_waiting_state_id', $context['waitingState']->id);

    $boardingLog = BoardingLog::where('student_id', $context['student']->id)->firstOrFail();

    $this->assertDatabaseHas('boarding_logs', [
        'id' => $boardingLog->id,
        'student_id' => $context['student']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'trip_id' => $context['trip']->id,
        'boarding_status' => 'boarded',
        'scan_source' => 'qr',
    ]);

    expect($qrToken->fresh()->used_at)->not->toBeNull()
        ->and($qrToken->fresh()->is_active)->toBeFalse()
        ->and($context['waitingState']->fresh()->is_active)->toBeFalse();

    $this->assertDatabaseHas('notification_events', [
        'user_id' => $context['studentUser']->id,
        'type' => NotificationEventService::TYPE_STUDENT_BOARDING_CONFIRMATION,
        'student_id' => $context['student']->id,
    ]);

    $this->assertDatabaseHas('notification_events', [
        'user_id' => $context['parentUser']->id,
        'type' => NotificationEventService::TYPE_BOARDING_CONFIRMATION,
        'student_id' => $context['student']->id,
        'parent_id' => $context['parent']->id,
    ]);
});

it('lets a mobile driver confirm qr boarding against the active trip after bus assignment is removed', function () {
    $context = mobileQrBoardingContext();
    $context['driver']->update(['bus_id' => null]);
    $qrToken = mobileQrBoardingToken($context['barangay']->id, $context['student']->id);
    $driverToken = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->mock(FcmService::class, function ($mock) use ($context) {
        $mock->shouldReceive('sendToUser')
            ->twice()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                in_array($userId, [$context['studentUser']->id, $context['parentUser']->id], true)
                && in_array($title, ['Boarding Confirmed', 'Boarding Confirmation'], true)
                && $data['student_id'] === (string) $context['student']->id
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->withToken($driverToken)
        ->postJson('/api/mobile/driver/qr-validation', [
            'qr_token' => $qrToken->token,
            'scan_source' => 'qr',
        ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.boarding_confirmation.bus_name', 'Mobile QR Boarding Bus')
        ->assertJsonPath('data.boarding_confirmation.route_name', 'Mobile QR Boarding Route')
        ->assertJsonPath('data.boarding_confirmation.trip_id', $context['trip']->id);

    $this->assertDatabaseHas('boarding_logs', [
        'student_id' => $context['student']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'trip_id' => $context['trip']->id,
        'boarding_status' => 'boarded',
    ]);
});

it('lets a mobile driver preview qr details without writing boarding records', function () {
    $context = mobileQrBoardingContext();
    $qrToken = mobileQrBoardingToken($context['barangay']->id, $context['student']->id);
    $driverToken = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($driverToken)
        ->postJson('/api/mobile/driver/qr-validation/preview', [
            'qr_token' => $qrToken->token,
            'scan_source' => 'qr',
        ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.boarding_preview.student_name', 'Mobile QR Boarding Student')
        ->assertJsonPath('data.boarding_preview.student_id_number', $context['student']->student_id_number)
        ->assertJsonPath('data.boarding_preview.pickup_point_name', 'Mobile QR Boarding Pickup')
        ->assertJsonPath('data.boarding_preview.boarding_status', 'Ready to board')
        ->assertJsonPath('data.boarding_preview.bus_name', 'Mobile QR Boarding Bus')
        ->assertJsonPath('data.boarding_preview.route_name', 'Mobile QR Boarding Route')
        ->assertJsonPath('data.boarding_preview.trip_id', $context['trip']->id)
        ->assertJsonPath('data.boarding_preview.trip_direction_label', 'Outbound')
        ->assertJsonPath('data.boarding_preview.boarded_at', 'Pending confirmation')
        ->assertJsonPath('data.boarding_preview.scan_source', 'DYNAMIC QR');

    expect(BoardingLog::count())->toBe(0)
        ->and(AuditLog::where('action_type', 'qr_boarding_validated')->count())->toBe(0)
        ->and($qrToken->fresh()->used_at)->toBeNull()
        ->and($qrToken->fresh()->is_active)->toBeTrue()
        ->and($context['waitingState']->fresh()->is_active)->toBeTrue();

    $this->assertDatabaseMissing('notification_events', [
        'student_id' => $context['student']->id,
        'type' => NotificationEventService::TYPE_STUDENT_BOARDING_CONFIRMATION,
    ]);
});

it('confirms boarding exactly once after a mobile qr preview', function () {
    $context = mobileQrBoardingContext();
    $qrToken = mobileQrBoardingToken($context['barangay']->id, $context['student']->id);
    $driverToken = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->mock(FcmService::class, function ($mock) use ($context) {
        $mock->shouldReceive('sendToUser')
            ->twice()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                in_array($userId, [$context['studentUser']->id, $context['parentUser']->id], true)
                && in_array($title, ['Boarding Confirmed', 'Boarding Confirmation'], true)
                && in_array($data['type'], [
                    NotificationEventService::TYPE_STUDENT_BOARDING_CONFIRMATION,
                    NotificationEventService::TYPE_BOARDING_CONFIRMATION,
                ], true)
                && $data['student_id'] === (string) $context['student']->id
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->withToken($driverToken)
        ->postJson('/api/mobile/driver/qr-validation/preview', [
            'qr_token' => $qrToken->token,
            'scan_source' => 'manual',
        ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.boarding_preview.scan_source', 'DYNAMIC QR');

    expect(BoardingLog::count())->toBe(0)
        ->and(AuditLog::where('action_type', 'qr_boarding_validated')->count())->toBe(0);

    $this->withToken($driverToken)
        ->postJson('/api/mobile/driver/qr-validation', [
            'qr_token' => $qrToken->token,
            'scan_source' => 'manual',
        ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.boarding_log.scan_source', 'qr')
        ->assertJsonPath('data.boarding_log.scan_source_label', 'Dynamic QR')
        ->assertJsonPath('data.boarding_confirmation.student_name', 'Mobile QR Boarding Student')
        ->assertJsonPath('data.boarding_confirmation.scan_source', 'Dynamic QR')
        ->assertJsonPath('data.closed_waiting_state_id', $context['waitingState']->id);

    expect(BoardingLog::where('student_id', $context['student']->id)->count())->toBe(1)
        ->and(BoardingLog::where('student_id', $context['student']->id)->value('scan_source'))->toBe('qr')
        ->and(AuditLog::where('action_type', 'qr_boarding_validated')->count())->toBe(1)
        ->and($qrToken->fresh()->used_at)->not->toBeNull()
        ->and($qrToken->fresh()->is_active)->toBeFalse()
        ->and($context['waitingState']->fresh()->is_active)->toBeFalse();

    $this->withToken($driverToken)
        ->postJson('/api/mobile/driver/qr-validation', [
            'qr_token' => $qrToken->token,
            'scan_source' => 'manual',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'QR token has already been used.');

    expect(BoardingLog::where('student_id', $context['student']->id)->count())->toBe(1)
        ->and(AuditLog::where('action_type', 'qr_boarding_validated')->count())->toBe(1)
        ->and(AuditLog::where('action_type', 'qr_boarding_failed')->count())->toBe(1)
        ->and(AuditLog::where('action_type', 'qr_boarding_failed')->value('description'))->not->toContain($qrToken->token);
});

it('lets a web driver preview qr details before confirming boarding', function () {
    $context = mobileQrBoardingContext();
    $qrToken = mobileQrBoardingToken($context['barangay']->id, $context['student']->id);

    $this->actingAs($context['driverUser'])
        ->postJson(route('driver.qr.validate.preview'), [
            'qr_token' => $qrToken->token,
            'scan_source' => 'qr',
        ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.boarding_preview.student_name', 'Mobile QR Boarding Student')
        ->assertJsonPath('data.boarding_preview.student_id_number', $context['student']->student_id_number)
        ->assertJsonPath('data.boarding_preview.pickup_point_name', 'Mobile QR Boarding Pickup')
        ->assertJsonPath('data.boarding_preview.boarding_status', 'Ready to board')
        ->assertJsonPath('data.boarding_preview.bus_name', 'Mobile QR Boarding Bus')
        ->assertJsonPath('data.boarding_preview.route_name', 'Mobile QR Boarding Route')
        ->assertJsonPath('data.boarding_preview.trip_id', $context['trip']->id)
        ->assertJsonPath('data.boarding_preview.trip_direction_label', 'Outbound')
        ->assertJsonPath('data.boarding_preview.boarded_at', 'Pending confirmation')
        ->assertJsonPath('data.boarding_preview.scan_source', 'DYNAMIC QR');

    $this->assertDatabaseMissing('boarding_logs', [
        'student_id' => $context['student']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'scan_source' => 'qr',
    ]);

    expect($qrToken->fresh()->used_at)->toBeNull()
        ->and($qrToken->fresh()->is_active)->toBeTrue()
        ->and($context['waitingState']->fresh()->is_active)->toBeTrue();
});

it('returns a clear error when a mobile driver without a bus validates qr', function () {
    $context = mobileQrBoardingContext();
    $qrToken = mobileQrBoardingToken($context['barangay']->id, $context['student']->id);
    $driverUser = mobileQrBoardingUser('driver', $context['barangay']->id);
    mobileQrBoardingDriver($context['barangay']->id, $driverUser->id, null);
    $driverToken = $driverUser->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $this->withToken($driverToken)
        ->postJson('/api/mobile/driver/qr-validation', [
            'qr_token' => $qrToken->token,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'No bus is assigned to your account.');
});

it('rejects mobile qr boarding when the driver has no active trip', function () {
    $context = mobileQrBoardingContext();
    $qrToken = mobileQrBoardingToken($context['barangay']->id, $context['student']->id);
    $driverToken = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $context['trip']->update([
        'trip_status' => 'ended',
        'ended_at' => now(),
    ]);

    $this->withToken($driverToken)
        ->postJson('/api/mobile/driver/qr-validation', [
            'qr_token' => $qrToken->token,
            'scan_source' => 'qr',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'No active trip was found. Start a trip before validating QR boarding.');

    $this->assertDatabaseMissing('boarding_logs', [
        'student_id' => $context['student']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'scan_source' => 'qr',
    ]);

    expect($qrToken->fresh()->used_at)->toBeNull()
        ->and($qrToken->fresh()->is_active)->toBeTrue();
});

it('rejects mobile qr preview when the driver has no active trip without writing records', function () {
    $context = mobileQrBoardingContext();
    $qrToken = mobileQrBoardingToken($context['barangay']->id, $context['student']->id);
    $driverToken = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $context['trip']->update([
        'trip_status' => 'ended',
        'ended_at' => now(),
    ]);

    $this->withToken($driverToken)
        ->postJson('/api/mobile/driver/qr-validation/preview', [
            'qr_token' => $qrToken->token,
            'scan_source' => 'qr',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'No active trip was found. Start a trip before validating QR boarding.');

    expect(BoardingLog::count())->toBe(0)
        ->and(AuditLog::where('action_type', 'qr_boarding_validated')->count())->toBe(0)
        ->and($qrToken->fresh()->used_at)->toBeNull()
        ->and($qrToken->fresh()->is_active)->toBeTrue()
        ->and($context['waitingState']->fresh()->is_active)->toBeTrue();
});

it('rejects a reused mobile qr token', function () {
    $context = mobileQrBoardingContext();
    $qrToken = mobileQrBoardingToken($context['barangay']->id, $context['student']->id);
    $driverToken = $context['driverUser']->createToken('driver-phone', ['mobile:driver'])->plainTextToken;

    $qrToken->update([
        'used_at' => now(),
        'is_active' => false,
    ]);

    $this->withToken($driverToken)
        ->postJson('/api/mobile/driver/qr-validation', [
            'qr_token' => $qrToken->token,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'QR token has already been used.');
});

function mobileQrBoardingContext(): array
{
    $barangay = mobileQrBoardingBarangay();
    $route = RouteModel::create([
        'barangay_id' => $barangay->id,
        'route_name' => 'Mobile QR Boarding Route',
    ]);
    $bus = Bus::create([
        'barangay_id' => $barangay->id,
        'route_id' => $route->id,
        'bus_name' => 'Mobile QR Boarding Bus',
        'plate_number' => 'MQB-' . fake()->unique()->numberBetween(10000, 99999),
        'status' => 'available',
    ]);
    $pickupPoint = PickupPoint::create([
        'barangay_id' => $barangay->id,
        'route_model_id' => $route->id,
        'pickup_point_name' => 'Mobile QR Boarding Pickup',
        'latitude' => 14.6000000,
        'longitude' => 121.0000000,
        'radius_meters' => 100,
    ]);
    $driverUser = mobileQrBoardingUser('driver', $barangay->id);
    $driver = mobileQrBoardingDriver($barangay->id, $driverUser->id, $bus->id);
    $studentUser = mobileQrBoardingUser('student', $barangay->id);
    $student = Student::create([
        'user_id' => $studentUser->id,
        'barangay_id' => $barangay->id,
        'student_id_number' => fake()->unique()->numerify('#########'),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Mobile QR Boarding Student',
        'email' => 'mobile-qr-student-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09171111111',
        'status' => 'approved',
        'is_approved' => true,
    ]);
    $parentUser = mobileQrBoardingUser('parent', $barangay->id);
    $parent = ParentModel::create([
        'user_id' => $parentUser->id,
        'barangay_id' => $barangay->id,
        'full_name' => 'Mobile QR Boarding Parent',
        'email' => 'mobile-qr-parent-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09172222222',
        'student_id_number' => $student->student_id_number,
        'relationship' => 'Guardian',
        'status' => 'approved',
        'is_approved' => true,
    ]);
    $trip = Trip::create([
        'barangay_id' => $barangay->id,
        'driver_id' => $driver->id,
        'bus_id' => $bus->id,
        'route_model_id' => $route->id,
        'trip_status' => 'active',
        'trip_direction' => 'outbound',
        'started_at' => now()->subMinutes(10),
        'last_location_at' => now(),
        'ended_at' => null,
    ]);
    $waitingState = StudentWaitingState::create([
        'barangay_id' => $barangay->id,
        'student_id' => $student->id,
        'bus_id' => $bus->id,
        'route_model_id' => $route->id,
        'pickup_point_id' => $pickupPoint->id,
        'action_type' => 'im_here',
        'requested_at' => now()->subMinutes(2),
        'is_active' => true,
    ]);

    return compact('barangay', 'route', 'bus', 'pickupPoint', 'driverUser', 'driver', 'studentUser', 'student', 'parentUser', 'parent', 'trip', 'waitingState');
}

function mobileQrBoardingBarangay(): Barangay
{
    return Barangay::create([
        'name' => 'Mobile QR Boarding Barangay ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'MQB' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);
}

function mobileQrBoardingUser(string $role, ?int $barangayId): User
{
    return User::factory()->create([
        'name' => 'Mobile QR Boarding User',
        'email' => 'mobile-qr-user-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'role' => $role,
        'barangay_id' => $barangayId,
        'contact_number' => '09170000000',
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);
}

function mobileQrBoardingDriver(int $barangayId, int $userId, ?int $busId): Driver
{
    return Driver::create([
        'user_id' => $userId,
        'barangay_id' => $barangayId,
        'bus_id' => $busId,
        'full_name' => 'Mobile QR Boarding Driver',
        'email' => 'mobile-qr-driver-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09173333333',
        'license_number' => 'MQB-DL-' . fake()->unique()->numberBetween(10000, 99999),
        'is_active' => true,
    ]);
}

function mobileQrBoardingToken(int $barangayId, int $studentId): StudentQrToken
{
    return StudentQrToken::create([
        'barangay_id' => $barangayId,
        'student_id' => $studentId,
        'token' => hash('sha256', 'mobile-qr-boarding-' . $studentId . '-' . fake()->unique()->uuid()),
        'expires_at' => now()->addMinutes(2),
        'used_at' => null,
        'is_active' => true,
    ]);
}
