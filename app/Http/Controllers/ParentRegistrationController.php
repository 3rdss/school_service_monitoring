<?php

namespace App\Http\Controllers;

use App\Models\Barangay;
use App\Models\ParentModel;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ParentRegistrationController extends Controller
{
    public function create(): View
    {
        $barangays = Barangay::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('parent-registration.create', compact('barangays'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'barangay_id' => 'required|exists:barangays,id',
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email|unique:parents,email',
            'password' => 'required|string|min:8|confirmed',
            'contact_number' => ['required', 'regex:/^09\d{9}$/'],
            'student_id_number' => ['required', 'regex:/^20\d{7}$/'],
            'relationship' => 'required|string|max:255',
            'proof_document' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'privacy_terms_agreed' => 'accepted',
        ], [
            'contact_number.required' => 'Contact number is required.',
            'contact_number.regex' => 'Contact number must be a valid Philippine mobile number starting with 09 and exactly 11 digits.',
            'student_id_number.regex' => 'Student ID number must start with 20 and be exactly 9 digits.',
            'relationship.required' => 'Relationship is required.',
            'proof_document.required' => 'Proof document is required.',
            'proof_document.mimes' => 'Proof document must be a JPG, JPEG, PNG, or PDF file.',
            'proof_document.max' => 'Proof document must not exceed 5MB.',
            'privacy_terms_agreed.accepted' => 'You must agree to the Privacy Notice & User Agreement before submitting registration.',
        ]);

        $student = Student::where('student_id_number', $validated['student_id_number'])
            ->where('barangay_id', $validated['barangay_id'])
            ->first();

        if (!$student) {
            return back()
                ->withErrors([
                    'student_id_number' => 'No student record was found with that Student ID Number in the selected barangay.',
                ])
                ->withInput();
        }

        $existingParent = ParentModel::where('student_id_number', $validated['student_id_number'])
            ->where('barangay_id', $validated['barangay_id'])
            ->whereNull('deleted_at')
            ->exists();

        if ($existingParent) {
            return back()
                ->withErrors([
                    'student_id_number' => 'A parent registration already exists for this student in the selected barangay.',
                ])
                ->withInput();
        }

        $proofDocumentPath = null;

        if ($request->hasFile('proof_document')) {
            $proofDocumentPath = $request->file('proof_document')->store('parent_proof_documents', 'local');
        }

        $user = User::create([
            'name' => $validated['full_name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'parent',
            'barangay_id' => $validated['barangay_id'],
            'contact_number' => $validated['contact_number'] ?? null,
            'is_active' => true,
            'privacy_terms_accepted_at' => now(),
            'privacy_terms_version' => config('privacy.terms_version'),
        ]);

        ParentModel::create([
            'user_id' => $user->id,
            'barangay_id' => $validated['barangay_id'],
            'full_name' => $validated['full_name'],
            'email' => $validated['email'],
            'contact_number' => $validated['contact_number'] ?? null,
            'student_id_number' => $validated['student_id_number'],
            'relationship' => $validated['relationship'] ?? null,
            'proof_document' => $proofDocumentPath,
            'status' => 'pending',
            'is_approved' => false,
            'rejection_reason' => null,
        ]);

        return redirect()
            ->route('login')
            ->with('status', 'Parent registration submitted successfully. You may now log in and wait for admin approval.');
    }

    public function edit(): View
    {
        $user = Auth::user();

        $parent = ParentModel::where('user_id', $user->id)->firstOrFail();

        if (!in_array($parent->status, ['pending', 'rejected'])) {
            abort(403, 'You can only edit your registration while pending or rejected.');
        }

        $barangays = Barangay::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('parent-registration.edit', compact('parent', 'barangays'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $parent = ParentModel::where('user_id', $user->id)->firstOrFail();

        if (!in_array($parent->status, ['pending', 'rejected'])) {
            abort(403, 'You can only edit your registration while pending or rejected.');
        }

        $proofDocumentRule = $parent->proof_document
            ? 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120'
            : 'required|file|mimes:jpg,jpeg,png,pdf|max:5120';

        $validated = $request->validate([
            'barangay_id' => 'required|exists:barangays,id',
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id . '|unique:parents,email,' . $parent->id,
            'contact_number' => ['required', 'regex:/^09\d{9}$/'],
            'student_id_number' => ['required', 'regex:/^20\d{7}$/'],
            'relationship' => 'required|string|max:255',
            'proof_document' => $proofDocumentRule,
        ], [
            'contact_number.required' => 'Contact number is required.',
            'contact_number.regex' => 'Contact number must be a valid Philippine mobile number starting with 09 and exactly 11 digits.',
            'student_id_number.regex' => 'Student ID number must start with 20 and be exactly 9 digits.',
            'relationship.required' => 'Relationship is required.',
            'proof_document.required' => 'Proof document is required because no current file exists.',
            'proof_document.mimes' => 'Proof document must be a JPG, JPEG, PNG, or PDF file.',
            'proof_document.max' => 'Proof document must not exceed 5MB.',
        ]);

        $student = Student::where('student_id_number', $validated['student_id_number'])
            ->where('barangay_id', $validated['barangay_id'])
            ->first();

        if (!$student) {
            return back()
                ->withErrors([
                    'student_id_number' => 'No student record was found with that Student ID Number in the selected barangay.',
                ])
                ->withInput();
        }

        $existingParent = ParentModel::where('student_id_number', $validated['student_id_number'])
            ->where('barangay_id', $validated['barangay_id'])
            ->where('id', '!=', $parent->id)
            ->whereNull('deleted_at')
            ->exists();

        if ($existingParent) {
            return back()
                ->withErrors([
                    'student_id_number' => 'A parent registration already exists for this student in the selected barangay.',
                ])
                ->withInput();
        }

        $proofDocumentPath = $parent->proof_document;

        if ($request->hasFile('proof_document')) {
            if ($parent->proof_document && Storage::disk('local')->exists($parent->proof_document)) {
                Storage::disk('local')->delete($parent->proof_document);
            }

            $proofDocumentPath = $request->file('proof_document')->store('parent_proof_documents', 'local');
        }

        $user->update([
            'name' => $validated['full_name'],
            'email' => $validated['email'],
            'barangay_id' => $validated['barangay_id'],
            'contact_number' => $validated['contact_number'] ?? null,
        ]);

        $parent->update([
            'barangay_id' => $validated['barangay_id'],
            'full_name' => $validated['full_name'],
            'email' => $validated['email'],
            'contact_number' => $validated['contact_number'] ?? null,
            'student_id_number' => $validated['student_id_number'],
            'relationship' => $validated['relationship'] ?? null,
            'proof_document' => $proofDocumentPath,
            'status' => 'pending',
            'is_approved' => false,
            'rejection_reason' => null,
        ]);

        return redirect()
            ->route('parent.dashboard')
            ->with('success', 'Parent registration updated successfully. Your status is now pending review.');
    }
}
