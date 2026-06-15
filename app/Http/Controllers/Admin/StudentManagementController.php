<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\StudentStatusMail;
use App\Models\FcmToken;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class StudentManagementController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $students = Student::where('barangay_id', $user->barangay_id)
            ->orderByDesc('id')
            ->get();

        return view('admin.students.index', compact('students'));
    }

    public function approve(Student $student): RedirectResponse
    {
        $user = Auth::user();

        if ($student->barangay_id !== $user->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $student->update([
            'status' => 'approved',
            'is_approved' => true,
            'rejection_reason' => null,
        ]);

        $student->user?->update([
            'approval_status' => 'approved',
            'is_approved' => true,
        ]);

        if ($student->email) {
            Mail::to($student->email)->send(new StudentStatusMail($student, 'approved'));
        }

        return redirect()
            ->route('admin.students.index')
            ->with('success', 'Student approved successfully.');
    }

    public function reject(Request $request, Student $student): RedirectResponse
    {
        $user = Auth::user();

        if ($student->barangay_id !== $user->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:1000',
        ], [
            'rejection_reason.required' => 'Rejection reason is required.',
        ]);

        $student->update([
            'status' => 'rejected',
            'is_approved' => false,
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        $student->user?->update([
            'approval_status' => 'rejected',
            'is_approved' => false,
        ]);

        $student->user?->tokens()->delete();
        FcmToken::where('user_id', $student->user_id)->delete();

        if ($student->email) {
            Mail::to($student->email)->send(new StudentStatusMail($student, 'rejected'));
        }

        return redirect()
            ->route('admin.students.index')
            ->with('success', 'Student rejected successfully.');
    }
}
