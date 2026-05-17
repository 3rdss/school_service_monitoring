<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\StudentFeedback;
use App\Models\User;
use App\Services\NotificationEventService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class StudentFeedbackController extends Controller
{
    public function __construct(
        private NotificationEventService $notificationEventService
    ) {
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user->role !== 'student') {
            abort(403, 'Unauthorized action.');
        }

        $student = Student::where('user_id', $user->id)->firstOrFail();

        if ($student->status !== 'approved') {
            return redirect()
                ->route('student.dashboard')
                ->with('error', 'Only approved students can submit feedback.');
        }

        $todaySubmissionCount = StudentFeedback::where('student_id', $student->id)
            ->whereDate('submitted_at', now()->toDateString())
            ->count();

        if ($todaySubmissionCount >= 2) {
            return redirect()
                ->route('student.dashboard')
                ->with('error', 'You can submit a maximum of 2 feedback reports per day. Please try again tomorrow.');
        }

        $validated = $request->validate([
            'category' => 'required|string|in:bus_delay,driver_behavior,safety_concern,service_suggestion,other',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:3000',
        ]);

        $feedback = StudentFeedback::create([
            'barangay_id' => $user->barangay_id,
            'student_id' => $student->id,
            'category' => $validated['category'],
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $this->notifyAdminsOfNewFeedback($feedback, $student);

        return redirect()
            ->route('student.dashboard')
            ->with('success', 'Your feedback has been submitted successfully.');
    }

    private function notifyAdminsOfNewFeedback(StudentFeedback $feedback, Student $student): void
    {
        try {
            $admins = User::query()
                ->where('role', 'admin')
                ->where('barangay_id', $feedback->barangay_id)
                ->where('is_active', true)
                ->where('is_approved', true)
                ->get();

            foreach ($admins as $admin) {
                $this->notificationEventService->sendOnce(
                    barangayId: $feedback->barangay_id,
                    userId: $admin->id,
                    type: NotificationEventService::TYPE_STUDENT_FEEDBACK_ALERT,
                    title: 'New Student Feedback',
                    body: $this->buildFeedbackNotificationBody($feedback),
                    data: [
                        'type' => NotificationEventService::TYPE_STUDENT_FEEDBACK_ALERT,
                        'feedback_id' => (string) $feedback->id,
                        'category' => $feedback->category,
                        'click_action' => '/admin/student-feedback',
                    ],
                    studentId: $student->id,
                );
            }
        } catch (Throwable $exception) {
            Log::warning('Student feedback FCM notification failed without blocking submission.', [
                'feedback_id' => $feedback->id,
                'barangay_id' => $feedback->barangay_id,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function buildFeedbackNotificationBody(StudentFeedback $feedback): string
    {
        $category = str($feedback->category)
            ->replace('_', ' ')
            ->title()
            ->toString();

        return "{$category}: {$feedback->subject}";
    }
}
