<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StudentFeedback;
use App\Services\NotificationEventService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class StudentFeedbackManagementController extends Controller
{
    public function __construct(
        private NotificationEventService $notificationEventService
    ) {
    }

    public function index(Request $request): View
    {
        $admin = Auth::user();

        $feedbacks = StudentFeedback::with('student')
            ->where('barangay_id', $admin->barangay_id)
            ->when($request->filled('category'), function ($query) use ($request) {
                $query->where('category', $request->category);
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->search);

                $query->where(function ($innerQuery) use ($search) {
                    $innerQuery->where('subject', 'like', '%' . $search . '%')
                        ->orWhere('message', 'like', '%' . $search . '%');
                });
            })
            ->latest('submitted_at')
            ->latest('id')
            ->get();

        $deletedFeedbacks = StudentFeedback::onlyTrashed()
            ->with('student')
            ->where('barangay_id', $admin->barangay_id)
            ->latest('deleted_at')
            ->latest('id')
            ->get();

        return view('admin.feedback.index', compact('feedbacks', 'deletedFeedbacks'));
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $admin = Auth::user();

        $validated = $request->validate([
            'status' => 'required|in:submitted,in_progress,resolved,dismissed',
        ]);

        $feedback = StudentFeedback::where('barangay_id', $admin->barangay_id)
            ->with('student.user')
            ->findOrFail($id);

        $oldStatus = $feedback->status;

        $feedback->update([
            'status' => $validated['status'],
        ]);

        if ($oldStatus !== $feedback->status) {
            $this->notifyStudentOfStatusUpdate($feedback->fresh('student.user'));
        }

        return redirect()
            ->route('admin.feedback.index')
            ->with('success', 'Feedback status updated successfully.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $admin = Auth::user();

        $feedback = StudentFeedback::where('barangay_id', $admin->barangay_id)
            ->findOrFail($id);

        $feedback->delete();

        return redirect()
            ->route('admin.feedback.index')
            ->with('success', 'Feedback moved to trash successfully.');
    }

    public function restore(int $id): RedirectResponse
    {
        $admin = Auth::user();

        $feedback = StudentFeedback::onlyTrashed()
            ->where('barangay_id', $admin->barangay_id)
            ->findOrFail($id);

        $feedback->restore();

        return redirect()
            ->route('admin.feedback.index')
            ->with('success', 'Feedback restored successfully.');
    }

    public function forceDelete(int $id): RedirectResponse
    {
        $admin = Auth::user();

        $feedback = StudentFeedback::onlyTrashed()
            ->where('barangay_id', $admin->barangay_id)
            ->findOrFail($id);

        $feedback->forceDelete();

        return redirect()
            ->route('admin.feedback.index')
            ->with('success', 'Feedback permanently deleted successfully.');
    }

    private function notifyStudentOfStatusUpdate(StudentFeedback $feedback): void
    {
        $student = $feedback->student;
        $studentUser = $student?->user;

        if (
            $studentUser === null
            || $studentUser->role !== 'student'
            || $studentUser->barangay_id !== $feedback->barangay_id
            || !$studentUser->is_active
        ) {
            return;
        }

        try {
            $this->notificationEventService->sendOnce(
                barangayId: $feedback->barangay_id,
                userId: $studentUser->id,
                type: NotificationEventService::TYPE_STUDENT_FEEDBACK_STATUS_UPDATE,
                title: 'Feedback Status Updated',
                body: $this->buildStatusUpdateNotificationBody($feedback),
                data: [
                    'type' => NotificationEventService::TYPE_STUDENT_FEEDBACK_STATUS_UPDATE,
                    'feedback_id' => (string) $feedback->id,
                    'status' => $feedback->status,
                    'updated_at' => $feedback->updated_at?->toISOString() ?? now()->toISOString(),
                    'click_action' => '/student/dashboard',
                ],
                studentId: $student?->id,
            );
        } catch (Throwable $exception) {
            Log::warning('Student feedback status FCM notification failed without blocking admin update.', [
                'feedback_id' => $feedback->id,
                'barangay_id' => $feedback->barangay_id,
                'status' => $feedback->status,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function buildStatusUpdateNotificationBody(StudentFeedback $feedback): string
    {
        $status = str($feedback->status)
            ->replace('_', ' ')
            ->title()
            ->toString();

        return "Your feedback \"{$feedback->subject}\" is now {$status}. Refresh your dashboard to view the update.";
    }
}
