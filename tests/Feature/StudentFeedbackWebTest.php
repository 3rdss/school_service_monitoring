<?php

use App\Models\Barangay;
use App\Models\Student;
use App\Models\StudentFeedback;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows the focused feedback page only to an approved student in the same company', function () {
    $context = studentFeedbackWebContext();
    $other = studentFeedbackWebContext();

    StudentFeedback::create([
        'barangay_id' => $context['company']->id,
        'student_id' => $context['student']->id,
        'category' => 'safety_concern',
        'subject' => 'My visible report',
        'message' => 'This belongs to the signed-in student.',
        'status' => 'in_progress',
        'submitted_at' => now(),
    ]);

    StudentFeedback::create([
        'barangay_id' => $other['company']->id,
        'student_id' => $other['student']->id,
        'category' => 'other',
        'subject' => 'Another student report',
        'message' => 'This must remain private.',
        'status' => 'submitted',
        'submitted_at' => now(),
    ]);

    $this->actingAs($context['user'])
        ->get(route('student.feedback.index'))
        ->assertOk()
        ->assertSee('Feedback / Reports')
        ->assertSee('My visible report')
        ->assertDontSee('Another student report')
        ->assertSee('aria-current="page"', false);
});

it('rejects pending students from the focused feedback page', function () {
    $context = studentFeedbackWebContext([
        'user' => ['approval_status' => 'pending', 'is_approved' => false],
        'student' => ['status' => 'pending', 'is_approved' => false],
    ]);

    $this->actingAs($context['user'])
        ->get(route('student.feedback.index'))
        ->assertForbidden();
});

it('keeps only a concise feedback shortcut and latest status on the student dashboard', function () {
    $context = studentFeedbackWebContext();

    $this->actingAs($context['user'])
        ->get(route('student.dashboard'))
        ->assertOk()
        ->assertSee('Open Feedback / Reports')
        ->assertSee(route('student.feedback.index'), false)
        ->assertDontSee('id="feedback_category"', false);
});

it('prevents a forged web dismissal of another student feedback record', function () {
    $context = studentFeedbackWebContext();
    $other = studentFeedbackWebContext();
    $feedback = StudentFeedback::create([
        'barangay_id' => $other['company']->id,
        'student_id' => $other['student']->id,
        'category' => 'other',
        'subject' => 'Private report',
        'message' => 'Not owned by the signed-in student.',
        'status' => 'submitted',
        'submitted_at' => now(),
    ]);

    $this->actingAs($context['user'])
        ->post(route('student.feedback.dismiss', $feedback))
        ->assertForbidden();

    $this->assertDatabaseMissing('student_feedback_dismissals', [
        'student_id' => $context['student']->id,
        'student_feedback_id' => $feedback->id,
    ]);
});

it('keeps the student shell on dashboard feedback qr profile and notifications pages', function () {
    $context = studentFeedbackWebContext();

    foreach ([
        route('student.dashboard'),
        route('student.feedback.index'),
        route('student.qr.index'),
        route('profile.edit'),
        route('notifications.index'),
        route('privacy.agreement'),
    ] as $url) {
        $this->actingAs($context['user'])
            ->get($url)
            ->assertOk()
            ->assertSee('id="studentDashboardMobileMenu"', false)
            ->assertSee('aria-label="Open notifications"', false)
            ->assertSee('aria-label="Open profile"', false)
            ->assertSee('data-bs-toggle="offcanvas"', false);
    }
});

it('uses close before scroll fragment links on the student dashboard', function () {
    $context = studentFeedbackWebContext();

    $this->actingAs($context['user'])
        ->get(route('student.dashboard'))
        ->assertOk()
        ->assertSee('href="#studentRequestStatusCardWrapper"', false)
        ->assertSee('href="#studentUpdates"', false)
        ->assertSee('Schedules &amp; Announcements', false)
        ->assertSee('href="#studentSchedules"', false)
        ->assertSee('href="#studentAnnouncements"', false)
        ->assertSee('class="student-menu-link d-none d-lg-flex"', false)
        ->assertSee('class="student-menu-link d-flex d-lg-none"', false)
        ->assertDontSee('href="'.route('student.dashboard').'#studentUpdates"', false);
});

function studentFeedbackWebContext(array $overrides = []): array
{
    $company = Barangay::create([
        'name' => 'Feedback Web Company ' . fake()->unique()->numberBetween(1000, 9999),
        'code' => 'FW' . fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);

    $user = User::factory()->create(array_merge([
        'role' => 'student',
        'barangay_id' => $company->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ], $overrides['user'] ?? []));

    $student = Student::create(array_merge([
        'user_id' => $user->id,
        'barangay_id' => $company->id,
        'student_id_number' => 'FW-' . fake()->unique()->numberBetween(10000, 99999),
        'course' => 'BSIT',
        'year_level' => '1st Year',
        'full_name' => 'Feedback Web Student',
        'email' => $user->email,
        'contact_number' => '09171111111',
        'student_id_photo' => 'private/student-id.jpg',
        'status' => 'approved',
        'is_approved' => true,
    ], $overrides['student'] ?? []));

    return compact('company', 'user', 'student');
}
