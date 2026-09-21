<?php

use App\Models\Barangay;
use App\Models\Student;
use App\Models\StudentFeedback;
use App\Models\StudentFeedbackDismissal;
use App\Models\User;
use App\Services\FcmService;
use App\Services\NotificationEventService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('requires a bearer token for mobile student feedback submit', function () {
    $this->postJson('/api/mobile/student/feedback')
        ->assertUnauthorized();
});

it('rejects non-student users for mobile student feedback submit', function () {
    $barangay = mobileStudentFeedbackBarangay();
    $parentUser = mobileStudentFeedbackUser('parent', $barangay->id);
    $token = $parentUser->createToken('parent-phone', ['mobile:parent'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/student/feedback', mobileStudentFeedbackPayload())
        ->assertForbidden()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Only student accounts can access this mobile endpoint.');
});

it('rejects a student user with no student profile for mobile feedback submit', function () {
    $barangay = mobileStudentFeedbackBarangay();
    $studentUser = mobileStudentFeedbackUser('student', $barangay->id);
    $token = $studentUser->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/student/feedback', mobileStudentFeedbackPayload())
        ->assertNotFound()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Student profile not found.');
});

it('rejects pending or rejected students for mobile feedback submit', function () {
    $barangay = mobileStudentFeedbackBarangay();
    $pendingUser = mobileStudentFeedbackUser('student', $barangay->id, [
        'approval_status' => 'pending',
        'is_approved' => false,
    ]);
    mobileStudentFeedbackStudent($barangay->id, $pendingUser->id, [
        'status' => 'pending',
        'is_approved' => false,
    ]);
    $rejectedUser = mobileStudentFeedbackUser('student', $barangay->id, [
        'approval_status' => 'rejected',
        'is_approved' => false,
    ]);
    mobileStudentFeedbackStudent($barangay->id, $rejectedUser->id, [
        'status' => 'rejected',
        'is_approved' => false,
    ]);

    $this->withToken($pendingUser->createToken('student-phone', ['mobile:student'])->plainTextToken)
        ->postJson('/api/mobile/student/feedback', mobileStudentFeedbackPayload())
        ->assertForbidden()
        ->assertJsonPath('message', 'Only approved students can submit feedback.');

    $this->withToken($rejectedUser->createToken('student-phone', ['mobile:student'])->plainTextToken)
        ->postJson('/api/mobile/student/feedback', mobileStudentFeedbackPayload())
        ->assertForbidden()
        ->assertJsonPath('message', 'Only approved students can submit feedback.');
});

it('validates required feedback fields for mobile feedback submit', function () {
    $context = mobileStudentFeedbackContext();
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/student/feedback', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['category', 'subject', 'message']);

    $this->withToken($token)
        ->postJson('/api/mobile/student/feedback', [
            'category' => 'invalid_category',
            'subject' => str_repeat('x', 256),
            'message' => str_repeat('x', 3001),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['category', 'subject', 'message']);
});

it('creates feedback for an approved same-barangay student via mobile feedback submit', function () {
    $context = mobileStudentFeedbackContext();
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/student/feedback', mobileStudentFeedbackPayload([
            'category' => 'safety_concern',
            'subject' => 'Loose handrail',
            'message' => 'The bus handrail near the rear door feels loose.',
        ]))
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('message', 'Your feedback has been submitted successfully.')
        ->assertJsonPath('data.feedback.category', 'safety_concern')
        ->assertJsonPath('data.feedback.subject', 'Loose handrail')
        ->assertJsonPath('data.feedback.status', 'submitted');

    $this->assertDatabaseHas('student_feedback', [
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'category' => 'safety_concern',
        'subject' => 'Loose handrail',
        'message' => 'The bus handrail near the rear door feels loose.',
        'status' => 'submitted',
    ]);
});

it('preserves existing same-barangay admin notification behavior for mobile feedback submit', function () {
    $context = mobileStudentFeedbackContext();
    $sameBarangayAdmin = mobileStudentFeedbackUser('admin', $context['barangay']->id);
    $otherBarangay = mobileStudentFeedbackBarangay();
    mobileStudentFeedbackUser('admin', $otherBarangay->id);
    mobileStudentFeedbackUser('admin', $context['barangay']->id, [
        'is_active' => false,
    ]);
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->mock(FcmService::class, function ($mock) use ($sameBarangayAdmin) {
        $mock->shouldReceive('sendToUser')
            ->once()
            ->withArgs(fn ($userId, $title, $body, $data) =>
                $userId === $sameBarangayAdmin->id
                && $title === 'New Student Feedback'
                && $body === 'Safety Concern: Broken seat'
                && $data['type'] === NotificationEventService::TYPE_STUDENT_FEEDBACK_ALERT
                && $data['category'] === 'safety_concern'
                && $data['click_action'] === '/admin/student-feedback'
            )
            ->andReturn(['sent' => 1, 'failed' => 0]);
    });

    $this->withToken($token)
        ->postJson('/api/mobile/student/feedback', mobileStudentFeedbackPayload([
            'category' => 'safety_concern',
            'subject' => 'Broken seat',
            'message' => 'One seat is unstable.',
        ]))
        ->assertCreated();

    $feedback = StudentFeedback::where('student_id', $context['student']->id)->firstOrFail();

    $this->assertDatabaseHas('notification_events', [
        'user_id' => $sameBarangayAdmin->id,
        'type' => NotificationEventService::TYPE_STUDENT_FEEDBACK_ALERT,
        'student_id' => $context['student']->id,
        'dedupe_key' => "feedback:{$feedback->id}:user:{$sameBarangayAdmin->id}:type:student_feedback_alert",
    ]);
});

it('keeps web feedback submission behavior on the focused student page', function () {
    $context = mobileStudentFeedbackContext();

    $this->actingAs($context['studentUser'])
        ->post(route('student.feedback.store'), mobileStudentFeedbackPayload([
            'category' => 'service_suggestion',
            'subject' => 'Add signage',
            'message' => 'Please add clearer pickup point signage.',
        ]))
        ->assertRedirect(route('student.feedback.index'))
        ->assertSessionHas('success', 'Your feedback has been submitted successfully.');

    $this->assertDatabaseHas('student_feedback', [
        'student_id' => $context['student']->id,
        'category' => 'service_suggestion',
        'subject' => 'Add signage',
    ]);
});

it('does not expose sensitive student fields in the mobile feedback response', function () {
    $context = mobileStudentFeedbackContext([
        'student_overrides' => [
            'email' => 'mobile-feedback-sensitive@example.test',
            'contact_number' => '09999999999',
            'student_id_photo' => 'private/feedback-sensitive-id.jpg',
        ],
    ]);
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/mobile/student/feedback', mobileStudentFeedbackPayload())
        ->assertCreated()
        ->assertJsonMissing(['email' => 'mobile-feedback-sensitive@example.test'])
        ->assertJsonMissing(['contact_number' => '09999999999'])
        ->assertJsonMissing(['student_id_photo' => 'private/feedback-sensitive-id.jpg']);
});

it('lists only visible own feedback updates for an approved mobile student', function () {
    $context = mobileStudentFeedbackContext();
    $otherContext = mobileStudentFeedbackContext();
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $visibleFeedback = StudentFeedback::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'category' => 'safety_concern',
        'subject' => 'Loose handrail',
        'message' => 'The bus handrail near the rear door feels loose.',
        'status' => 'in_progress',
        'submitted_at' => now(),
    ]);

    $hiddenFeedback = StudentFeedback::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'category' => 'bus_delay',
        'subject' => 'Late bus',
        'message' => 'The bus arrived late.',
        'status' => 'submitted',
        'submitted_at' => now()->subMinute(),
    ]);

    StudentFeedbackDismissal::create([
        'student_id' => $context['student']->id,
        'student_feedback_id' => $hiddenFeedback->id,
        'dismissed_status' => $hiddenFeedback->status,
        'dismissed_feedback_updated_at' => $hiddenFeedback->updated_at,
        'dismissed_at' => now(),
    ]);

    StudentFeedback::create([
        'barangay_id' => $otherContext['barangay']->id,
        'student_id' => $otherContext['student']->id,
        'category' => 'other',
        'subject' => 'Other student feedback',
        'message' => 'This should not leak.',
        'status' => 'resolved',
        'submitted_at' => now(),
    ]);

    $this->withToken($token)
        ->getJson('/api/mobile/student/feedback')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.feedback.0.id', $visibleFeedback->id)
        ->assertJsonPath('data.feedback.0.category_label', 'Safety Concern')
        ->assertJsonPath('data.feedback.0.status_label', 'In Progress')
        ->assertJsonMissing(['subject' => 'Late bus'])
        ->assertJsonMissing(['subject' => 'Other student feedback']);
});

it('dismisses own mobile feedback updates and shows them again after status changes', function () {
    $context = mobileStudentFeedbackContext();
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $feedback = StudentFeedback::create([
        'barangay_id' => $context['barangay']->id,
        'student_id' => $context['student']->id,
        'category' => 'service_suggestion',
        'subject' => 'Add signage',
        'message' => 'Please add clearer pickup point signage.',
        'status' => 'submitted',
        'submitted_at' => now(),
    ]);

    $this->withToken($token)
        ->postJson("/api/mobile/student/feedback/{$feedback->id}/dismiss")
        ->assertOk()
        ->assertJsonPath('message', 'Feedback update hidden.');

    $this->assertDatabaseHas('student_feedback_dismissals', [
        'student_id' => $context['student']->id,
        'student_feedback_id' => $feedback->id,
        'dismissed_status' => 'submitted',
    ]);

    $this->withToken($token)
        ->getJson('/api/mobile/student/feedback')
        ->assertOk()
        ->assertJsonMissing(['subject' => 'Add signage']);

    $feedback->forceFill([
        'status' => 'resolved',
        'updated_at' => now()->addMinute(),
    ])->save();

    $this->withToken($token)
        ->getJson('/api/mobile/student/feedback')
        ->assertOk()
        ->assertJsonPath('data.feedback.0.subject', 'Add signage')
        ->assertJsonPath('data.feedback.0.status', 'resolved');
});

it('prevents mobile students from dismissing feedback owned by another student', function () {
    $context = mobileStudentFeedbackContext();
    $otherContext = mobileStudentFeedbackContext();
    $token = $context['studentUser']->createToken('student-phone', ['mobile:student'])->plainTextToken;

    $feedback = StudentFeedback::create([
        'barangay_id' => $otherContext['barangay']->id,
        'student_id' => $otherContext['student']->id,
        'category' => 'other',
        'subject' => 'Other student feedback',
        'message' => 'This belongs to someone else.',
        'status' => 'submitted',
        'submitted_at' => now(),
    ]);

    $this->withToken($token)
        ->postJson("/api/mobile/student/feedback/{$feedback->id}/dismiss")
        ->assertForbidden()
        ->assertJsonPath('message', 'You can only dismiss your own feedback updates.');
});

function mobileStudentFeedbackContext(array $options = []): array
{
    $barangay = mobileStudentFeedbackBarangay();
    $studentUser = mobileStudentFeedbackUser('student', $barangay->id);
    $student = mobileStudentFeedbackStudent($barangay->id, $studentUser->id, $options['student_overrides'] ?? []);

    return compact('barangay', 'studentUser', 'student');
}

function mobileStudentFeedbackPayload(array $overrides = []): array
{
    return array_merge([
        'category' => 'safety_concern',
        'subject' => 'Unsafe stop',
        'message' => 'The pickup area is crowded and needs attention.',
    ], $overrides);
}

function mobileStudentFeedbackBarangay(): Barangay
{
    return Barangay::create([
        'name' => 'Mobile Student Feedback Barangay ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'MSF' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);
}

function mobileStudentFeedbackUser(string $role, ?int $barangayId, array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'name' => 'Mobile Student Feedback User',
        'email' => 'mobile-student-feedback-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'role' => $role,
        'barangay_id' => $barangayId,
        'contact_number' => '09170000000',
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ], $overrides));
}

function mobileStudentFeedbackStudent(int $barangayId, int $userId, array $overrides = []): Student
{
    return Student::create(array_merge([
        'user_id' => $userId,
        'barangay_id' => $barangayId,
        'student_id_number' => 'MSF-' . fake()->unique()->numberBetween(10000, 99999),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Mobile Student Feedback Student',
        'email' => 'mobile-feedback-student-' . fake()->unique()->numberBetween(10000, 99999) . '@example.test',
        'contact_number' => '09171111111',
        'student_id_photo' => 'private/student-id.jpg',
        'status' => 'approved',
        'is_approved' => true,
    ], $overrides));
}
