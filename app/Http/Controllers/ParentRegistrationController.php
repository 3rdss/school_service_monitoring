<?php

namespace App\Http\Controllers;

use App\Models\Barangay;
use App\Models\ParentModel;
use App\Models\Student;
use App\Models\User;
use App\Mail\AccountVerificationMail;
use App\Support\AccountEmailVerification;
use App\Support\PersonalName;
use App\Support\PhilippineMobileNumber;
use App\Support\StudentIdNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class ParentRegistrationController extends Controller
{
    public function create(): View
    {
        $barangays = Barangay::publiclyRegistrable()
            ->orderBy('name')
            ->get();

        return view('parent-registration.create', compact('barangays'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizePersonalNameInput($request);

        $validated = $request->validate([
            'barangay_id' => [
                'required',
                Rule::exists('barangays', 'id')->where(fn ($query) => $query
                    ->where('is_active', true)
                    ->where('is_test', false)
                    ->whereNull('deleted_at')),
            ],
            ...PersonalName::validationRules(),
            'email' => 'required|email|regex:/^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/|max:255|unique:users,email|unique:parents,email',
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            'contact_number' => ['required', 'regex:/^09\d{9}$/'],
            'student_id_number' => ['required', StudentIdNumber::RULE],
            'relationship' => 'required|string|max:255',
            'proof_document' => 'required|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'privacy_terms_agreed' => 'accepted',
        ], [
            'email.unique' => 'An account with this email address already exists.',
            'email.regex' => 'Enter a valid email address, such as name@example.com.',
            'contact_number.required' => 'Contact number is required.',
            'contact_number.regex' => 'Contact number must be a valid Philippine mobile number starting with 09 and exactly 11 digits.',
            'student_id_number.regex' => StudentIdNumber::MESSAGE,
            'relationship.required' => 'Relationship is required.',
            'proof_document.required' => "The child's Student ID or cropped COR is required.",
            'proof_document.mimes' => 'The student school proof must be a JPG, JPEG, PNG, or PDF file.',
            'proof_document.max' => 'The student school proof must not exceed 10MB.',
            'privacy_terms_agreed.accepted' => 'You must agree to the Privacy Notice & User Agreement before submitting registration.',
        ]);

        $student = Student::where('student_id_number', $validated['student_id_number'])
            ->where('barangay_id', $validated['barangay_id'])
            ->first();

        if (!$student) {
            return back()
                ->withErrors([
                    'student_id_number' => 'No student record was found with that Student ID Number in the selected Company.',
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
                    'student_id_number' => 'A parent registration already exists for this student in the selected Company.',
                ])
                ->withInput();
        }

        $personalName = PersonalName::from(
            $validated['first_name'],
            $validated['middle_name'] ?? null,
            $validated['last_name'],
            $validated['suffix'] ?? null,
        );
        $fullName = $personalName->normal();

        $proofDocumentPath = null;

        if ($request->hasFile('proof_document')) {
            $proofDocumentPath = $request->file('proof_document')->store('parent_proof_documents', 'local');
        }

        try {
            $parent = DB::transaction(function () use ($validated, $proofDocumentPath, $fullName, $personalName): ParentModel {
                $user = User::create([
                    'name' => $fullName,
                    'first_name' => $personalName->firstName,
                    'middle_name' => $personalName->middleName,
                    'last_name' => $personalName->lastName,
                    'suffix' => $personalName->suffix,
                    'email' => $validated['email'],
                    'password' => Hash::make($validated['password']),
                    'role' => 'parent',
                    'barangay_id' => $validated['barangay_id'],
                    'contact_number' => $validated['contact_number'] ?? null,
                    'is_active' => true,
                    'privacy_terms_accepted_at' => now(),
                    'privacy_terms_version' => config('privacy.terms_version'),
                ]);

                return ParentModel::create([
                    'user_id' => $user->id,
                    'barangay_id' => $validated['barangay_id'],
                    'full_name' => $fullName,
                    'email' => $validated['email'],
                    'contact_number' => $validated['contact_number'] ?? null,
                    'student_id_number' => $validated['student_id_number'],
                    'relationship' => $validated['relationship'] ?? null,
                    'proof_document' => $proofDocumentPath,
                    'status' => 'pending',
                    'is_approved' => false,
                    'rejection_reason' => null,
                ]);
            });
        } catch (Throwable $exception) {
            if ($proofDocumentPath && Storage::disk('local')->exists($proofDocumentPath)) {
                Storage::disk('local')->delete($proofDocumentPath);
            }

            throw $exception;
        }

        // The Company Admin is alerted only after the email is confirmed (AccountEmailVerificationController).
        $confirmationSent = AccountEmailVerification::send($parent->user, AccountVerificationMail::PURPOSE_REGISTRATION);

        return redirect()
            ->route('login')
            ->withInput(['email' => $parent->email])
            ->with('status', $confirmationSent
                ? 'Parent registration submitted. We sent a confirmation email to ' . $parent->email . '. Open it (check Spam too) and click Confirm Email. Your Company will review your registration after you confirm.'
                : 'Parent registration submitted, but the confirmation email could not be sent right now. Use Resend confirmation email below.')
            ->with('email_unconfirmed', true);
    }

    public function edit(): View
    {
        $user = Auth::user();

        $parent = ParentModel::where('user_id', $user->id)->firstOrFail();

        if (!in_array($parent->status, ['pending', 'rejected'])) {
            abort(403, 'You can only edit your registration while pending or rejected.');
        }

        $barangays = Barangay::publiclyRegistrable()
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
            ? 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240'
            : 'required|file|mimes:jpg,jpeg,png,pdf|max:10240';

        $this->normalizePersonalNameInput($request);

        $validated = $request->validate([
            'barangay_id' => [
                'required',
                Rule::exists('barangays', 'id')->where(fn ($query) => $query
                    ->where('is_active', true)
                    ->where('is_test', false)
                    ->whereNull('deleted_at')),
            ],
            ...PersonalName::validationRules(),
            'email' => 'required|email|regex:/^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/|max:255|unique:users,email,' . $user->id . '|unique:parents,email,' . $parent->id,
            'contact_number' => ['required', 'regex:/^09\d{9}$/'],
            'student_id_number' => ['required', StudentIdNumber::RULE],
            'relationship' => 'required|string|max:255',
            'proof_document' => $proofDocumentRule,
        ], [
            'email.unique' => 'An account with this email address already exists.',
            'email.regex' => 'Enter a valid email address, such as name@example.com.',
            'contact_number.required' => 'Contact number is required.',
            'contact_number.regex' => 'Contact number must be a valid Philippine mobile number starting with 09 and exactly 11 digits.',
            'student_id_number.regex' => StudentIdNumber::MESSAGE,
            'relationship.required' => 'Relationship is required.',
            'proof_document.required' => "The child's Student ID or cropped COR is required because no current file exists.",
            'proof_document.mimes' => 'The student school proof must be a JPG, JPEG, PNG, or PDF file.',
            'proof_document.max' => 'The student school proof must not exceed 10MB.',
        ]);

        $student = Student::where('student_id_number', $validated['student_id_number'])
            ->where('barangay_id', $validated['barangay_id'])
            ->first();

        if (!$student) {
            return back()
                ->withErrors([
                    'student_id_number' => 'No student record was found with that Student ID Number in the selected Company.',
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
                    'student_id_number' => 'A parent registration already exists for this student in the selected Company.',
                ])
                ->withInput();
        }

        $personalName = PersonalName::from(
            $validated['first_name'],
            $validated['middle_name'] ?? null,
            $validated['last_name'],
            $validated['suffix'] ?? null,
        );
        $fullName = $personalName->normal();

        $previousProofDocumentPath = $parent->proof_document;
        $proofDocumentPath = $previousProofDocumentPath;
        $newProofDocumentPath = null;

        if ($request->hasFile('proof_document')) {
            $newProofDocumentPath = $request->file('proof_document')->store('parent_proof_documents', 'local');
            $proofDocumentPath = $newProofDocumentPath;
        }

        $emailChanged = $validated['email'] !== mb_strtolower((string) $user->email);

        try {
            DB::transaction(function () use ($user, $parent, $validated, $proofDocumentPath, $fullName, $personalName): void {
                $user->update([
                    'name' => $fullName,
                    'first_name' => $personalName->firstName,
                    'middle_name' => $personalName->middleName,
                    'last_name' => $personalName->lastName,
                    'suffix' => $personalName->suffix,
                    'email' => $validated['email'],
                    'barangay_id' => $validated['barangay_id'],
                    'contact_number' => $validated['contact_number'] ?? null,
                ]);

                $parent->update([
                    'barangay_id' => $validated['barangay_id'],
                    'full_name' => $fullName,
                    'email' => $validated['email'],
                    'contact_number' => $validated['contact_number'] ?? null,
                    'student_id_number' => $validated['student_id_number'],
                    'relationship' => $validated['relationship'] ?? null,
                    'proof_document' => $proofDocumentPath,
                    'status' => 'pending',
                    'is_approved' => false,
                    'rejection_reason' => null,
                ]);
            });
        } catch (Throwable $exception) {
            if ($newProofDocumentPath && Storage::disk('local')->exists($newProofDocumentPath)) {
                Storage::disk('local')->delete($newProofDocumentPath);
            }

            throw $exception;
        }

        if ($newProofDocumentPath
            && $previousProofDocumentPath
            && Storage::disk('local')->exists($previousProofDocumentPath)) {
            Storage::disk('local')->delete($previousProofDocumentPath);
        }

        if ($emailChanged) {
            return AccountEmailVerification::reconfirmAndSignOut($request, $user->fresh());
        }

        return redirect()
            ->route('parent.dashboard')
            ->with('success', 'Parent registration updated successfully. Your status is now pending review.');
    }

    private function normalizePersonalNameInput(Request $request): void
    {
        $request->merge([
            'first_name' => PersonalName::normalizeInput($request->input('first_name')),
            'middle_name' => PersonalName::normalizeInput($request->input('middle_name')),
            'last_name' => PersonalName::normalizeInput($request->input('last_name')),
            'suffix' => PersonalName::normalizeInput($request->input('suffix')),
            'email' => mb_strtolower(trim((string) $request->input('email'))),
            'contact_number' => PhilippineMobileNumber::normalize($request->input('contact_number')),
            'student_id_number' => StudentIdNumber::normalize($request->input('student_id_number')),
        ]);
    }
}
