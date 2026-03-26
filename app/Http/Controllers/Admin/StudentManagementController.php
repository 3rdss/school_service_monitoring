<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StudentManagementController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $students = Student::where('barangay_id', $user->barangay_id)
            ->orderByRaw("FIELD(status, 'pending', 'approved', 'rejected')")
            ->orderBy('full_name')
            ->get();

        return view('admin.students.index', compact('students'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'student_id_number' => 'required|string|max:255|unique:students,student_id_number',
            'full_name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'contact_number' => 'nullable|string|max:255',
            'status' => 'required|in:pending,approved,rejected',
        ]);

        Student::create([
            'barangay_id' => $user->barangay_id,
            'student_id_number' => $validated['student_id_number'],
            'full_name' => $validated['full_name'],
            'email' => $validated['email'] ?? null,
            'contact_number' => $validated['contact_number'] ?? null,
            'status' => $validated['status'],
            'is_approved' => $validated['status'] === 'approved',
        ]);

        return redirect()
            ->route('admin.students.index')
            ->with('success', 'Student created successfully.');
    }

    public function approve(Student $student): RedirectResponse
    {
        $user = Auth::user();

        if ($student->barangay_id !== $user->barangay_id) {
            abort(403, 'Unauthorized access to this student.');
        }

        $student->update([
            'status' => 'approved',
            'is_approved' => true,
        ]);

        return redirect()
            ->route('admin.students.index')
            ->with('success', 'Student approved successfully.');
    }

    public function reject(Student $student): RedirectResponse
    {
        $user = Auth::user();

        if ($student->barangay_id !== $user->barangay_id) {
            abort(403, 'Unauthorized access to this student.');
        }

        $student->update([
            'status' => 'rejected',
            'is_approved' => false,
        ]);

        return redirect()
            ->route('admin.students.index')
            ->with('success', 'Student rejected successfully.');
    }

    public function updateStatus(Request $request, Student $student): RedirectResponse
    {
        $user = Auth::user();

        if ($student->barangay_id !== $user->barangay_id) {
            abort(403, 'Unauthorized access to this student.');
        }

        $validated = $request->validate([
            'status' => 'required|in:pending,approved,rejected',
        ]);

        $student->update([
            'status' => $validated['status'],
            'is_approved' => $validated['status'] === 'approved',
        ]);

        return redirect()
            ->route('admin.students.index')
            ->with('success', 'Student status updated successfully.');
    }
}