<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\StudentFeedback;
use App\Models\StudentFeedbackDismissal;
use App\Models\User;
use App\Services\NotificationEventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class StudentFeedbackController extends Controller
{
    public function __construct(
        private NotificationEventService $notificationEventService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user() ?? Auth::user();

        if ($user->role !== 'student') {
            return response()->json([
                'success' => false,
                'message' => 'Only student accounts can access this mobile endpoint.',
            ], 403);
        }

        $student = Student::where('user_id', $user->id)
            ->where('barangay_id', $user->barangay_id)
            ->first();

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Student profile not found.',
            ], 404);
        }

        if ($student->status !== 'approved' || !(bool) $student->is_approved || !(bool) $user->is_approved) {
            return response()->json([
                'success' => false,
                'message' => 'Only approved students can view feedback updates.',
            ], 403);
        }

        $feedbackItems = StudentFeedback::where('student_id', $student->id)
            ->where('barangay_id', $user->barangay_id)
            ->whereDoesntHave('dismissals', function ($query) use ($student) {
                $query->where('student_id', $student->id)
                    ->whereColumn('student_feedback_dismissals.dismissed_status', 'student_feedback.status')
                    ->whereColumn('student_feedback_dismissals.dismissed_feedback_updated_at', 'student_feedback.updated_at');
            })
            ->latest('submitted_at')
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (StudentFeedback $feedback): array => $this->feedbackResource($feedback))
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'feedback' => $feedbackItems,
            ],
        ]);
    }

    public function show(Request $request): View
    {
        $user = $request->user() ?? Auth::user();

        abort_unless($user?->role === 'student', 403, 'Unauthorized action.');

        $student = Student::where('user_id', $user->id)
            ->where('barangay_id', $user->barangay_id)
            ->firstOrFail();

        abort_unless(
            $student->status === 'approved' && (bool) $student->is_approved && (bool) $user->is_approved,
            403,
            'Only approved students can view feedback updates.'
        );

        $feedbackItems = StudentFeedback::where('student_id', $student->id)
            ->where('barangay_id', $user->barangay_id)
            ->whereDoesntHave('dismissals', function ($query) use ($student) {
                $query->where('student_id', $student->id)
                    ->whereColumn('student_feedback_dismissals.dismissed_status', 'student_feedback.status')
                    ->whereColumn('student_feedback_dismissals.dismissed_feedback_updated_at', 'student_feedback.updated_at');
            })
            ->latest('submitted_at')
            ->latest('id')
            ->paginate(10);

        return view('student.feedback.index', compact('student', 'feedbackItems'));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user() ?? Auth::user();

        if ($user->role !== 'student') {
            if ($this->shouldReturnJson($request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Only student accounts can access this mobile endpoint.',
                ], 403);
            }

            abort(403, 'Unauthorized action.');
        }

        $student = Student::where('user_id', $user->id)->first();

        if (!$student) {
            if ($this->shouldReturnJson($request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Student profile not found.',
                ], 404);
            }

            abort(404, 'Student profile not found.');
        }

        if ($student->status !== 'approved' || !(bool) $student->is_approved || !(bool) $user->is_approved) {
            if ($this->shouldReturnJson($request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Only approved students can submit feedback.',
                ], 403);
            }

            return redirect()
                ->route('student.feedback.index')
                ->with('error', 'Only approved students can submit feedback.');
        }

        $todaySubmissionCount = StudentFeedback::where('student_id', $student->id)
            ->whereDate('submitted_at', now()->toDateString())
            ->count();

        if ($todaySubmissionCount >= 2) {
            if ($this->shouldReturnJson($request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You can submit a maximum of 2 feedback reports per day. Please try again tomorrow.',
                ], 429);
            }

            return redirect()
                ->route('student.feedback.index')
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

        if ($this->shouldReturnJson($request)) {
            return response()->json([
                'success' => true,
                'message' => 'Your feedback has been submitted successfully.',
                'data' => [
                    'feedback' => [
                        'id' => $feedback->id,
                        'category' => $feedback->category,
                        'subject' => $feedback->subject,
                        'message' => $feedback->message,
                        'status' => $feedback->status,
                        'submitted_at' => optional($feedback->submitted_at)?->toIso8601String(),
                    ],
                ],
            ], 201);
        }

        return redirect()
            ->route('student.feedback.index')
            ->with('success', 'Your feedback has been submitted successfully.');
    }

    public function dismiss(Request $request, StudentFeedback $feedback): JsonResponse
    {
        $user = $request->user() ?? Auth::user();

        if ($user->role !== 'student') {
            return response()->json([
                'success' => false,
                'message' => 'Only student accounts can access this mobile endpoint.',
            ], 403);
        }

        $student = Student::where('user_id', $user->id)
            ->where('barangay_id', $user->barangay_id)
            ->first();

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Student profile not found.',
            ], 404);
        }

        if (
            (int) $feedback->student_id !== (int) $student->id
            || (int) $feedback->barangay_id !== (int) $user->barangay_id
        ) {
            return response()->json([
                'success' => false,
                'message' => 'You can only dismiss your own feedback updates.',
            ], 403);
        }

        StudentFeedbackDismissal::updateOrCreate(
            [
                'student_id' => $student->id,
                'student_feedback_id' => $feedback->id,
            ],
            [
                'dismissed_status' => $feedback->status,
                'dismissed_feedback_updated_at' => $feedback->updated_at,
                'dismissed_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Feedback update hidden.',
        ]);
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

    private function feedbackResource(StudentFeedback $feedback): array
    {
        return [
            'id' => $feedback->id,
            'category' => $feedback->category,
            'category_label' => str($feedback->category)->replace('_', ' ')->title()->toString(),
            'subject' => $feedback->subject,
            'message' => $feedback->message,
            'status' => $feedback->status,
            'status_label' => str($feedback->status)->replace('_', ' ')->title()->toString(),
            'submitted_at' => optional($feedback->submitted_at)?->toIso8601String(),
            'submitted_at_label' => optional($feedback->submitted_at)?->format('M d, Y h:i A'),
            'updated_at' => optional($feedback->updated_at)?->toIso8601String(),
            'updated_at_label' => optional($feedback->updated_at)?->format('M d, Y h:i A'),
        ];
    }

    private function shouldReturnJson(Request $request): bool
    {
        return $request->expectsJson() || $request->is('api/*');
    }
}
