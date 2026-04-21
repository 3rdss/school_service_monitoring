<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\StudentFeedback;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentFeedbackController extends Controller
{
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
                ->with('error', 'You can only submit up to 2 feedback reports per day.');
        }

        $validated = $request->validate([
            'category' => 'required|string|in:bus_delay,driver_behavior,safety_concern,service_suggestion,other',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:3000',
        ]);

        StudentFeedback::create([
            'barangay_id' => $user->barangay_id,
            'student_id' => $student->id,
            'category' => $validated['category'],
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        return redirect()
            ->route('student.dashboard')
            ->with('success', 'Your feedback has been submitted successfully.');
    }
}