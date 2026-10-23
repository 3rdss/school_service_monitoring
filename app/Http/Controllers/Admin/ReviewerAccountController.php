<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ParentModel;
use App\Models\Student;
use App\Models\User;
use App\Support\PersonalName;
use App\Support\PhilippineMobileNumber;
use App\Support\StudentIdNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ReviewerAccountController extends Controller
{
    public function create(Request $request): View
    {
        $admin = $this->authorizedTestAdmin($request);

        $students = Student::query()
            ->where('barangay_id', $admin->barangay_id)
            ->where('status', 'approved')
            ->where('is_approved', true)
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'student_id_number']);

        return view('admin.reviewer-accounts.create', compact('students'));
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = $this->authorizedTestAdmin($request);
        $this->normalizePersonalNameInput($request);

        $validated = $request->validate([
            'account_type' => ['required', Rule::in(['student', 'parent'])],
            ...PersonalName::validationRules(),
            'email' => [
                'required',
                'email',
                'regex:/^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/',
                'max:255',
                Rule::unique('users', 'email'),
                Rule::unique('students', 'email'),
                Rule::unique('parents', 'email'),
            ],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            'contact_number' => ['required', 'regex:/^09\d{9}$/'],
            'student_id_number' => [
                'required',
                StudentIdNumber::RULE,
                Rule::when(
                    $request->input('account_type') === 'student',
                    Rule::unique('students', 'student_id_number')
                ),
            ],
            'course' => [Rule::requiredIf($request->input('account_type') === 'student'), 'nullable', 'string', 'max:255'],
            'year_level' => [Rule::requiredIf($request->input('account_type') === 'student'), 'nullable', 'string', 'max:50'],
            'relationship' => [Rule::requiredIf($request->input('account_type') === 'parent'), 'nullable', 'string', 'max:255'],
        ], [
            'email.unique' => 'An account with this email address already exists.',
            'email.regex' => 'Enter a valid email address, such as name@example.com.',
            'contact_number.regex' => 'Contact number must start with 09 and be exactly 11 digits.',
            'student_id_number.regex' => StudentIdNumber::MESSAGE,
        ]);

        $personalName = PersonalName::from(
            $validated['first_name'],
            $validated['middle_name'] ?? null,
            $validated['last_name'],
            $validated['suffix'] ?? null,
        );
        $fullName = $personalName->normal();

        $student = null;
        if ($validated['account_type'] === 'parent') {
            $student = Student::query()
                ->where('barangay_id', $admin->barangay_id)
                ->where('student_id_number', $validated['student_id_number'])
                ->where('status', 'approved')
                ->where('is_approved', true)
                ->first();

            if (! $student) {
                return back()
                    ->withErrors(['student_id_number' => 'Select an approved reviewer student from this test barangay.'])
                    ->withInput();
            }

            $parentExists = ParentModel::query()
                ->where('barangay_id', $admin->barangay_id)
                ->where('student_id_number', $validated['student_id_number'])
                ->whereNull('deleted_at')
                ->exists();

            if ($parentExists) {
                return back()
                    ->withErrors(['student_id_number' => 'A parent account already exists for this reviewer student.'])
                    ->withInput();
            }
        }

        DB::transaction(function () use ($admin, $validated, $student, $personalName, $fullName): void {
            $user = User::create([
                'name' => $fullName,
                'first_name' => $personalName->firstName,
                'middle_name' => $personalName->middleName,
                'last_name' => $personalName->lastName,
                'suffix' => $personalName->suffix,
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $validated['account_type'],
                'barangay_id' => $admin->barangay_id,
                'contact_number' => $validated['contact_number'],
                'approval_status' => 'approved',
                'is_approved' => true,
                'is_active' => true,
                'privacy_terms_accepted_at' => null,
                'privacy_terms_version' => null,
            ]);
            // App-store reviewer test accounts use placeholder inboxes, so they are confirmed on creation.
            $user->markEmailAsVerified();

            if ($validated['account_type'] === 'student') {
                $createdStudent = Student::create([
                    'user_id' => $user->id,
                    'barangay_id' => $admin->barangay_id,
                    'student_id_number' => $validated['student_id_number'],
                    'course' => $validated['course'],
                    'year_level' => $validated['year_level'],
                    'full_name' => $fullName,
                    'email' => $validated['email'],
                    'contact_number' => $validated['contact_number'],
                    'student_id_photo' => null,
                    'status' => 'approved',
                    'is_approved' => true,
                    'rejection_reason' => null,
                ]);

                AuditLog::create([
                    'barangay_id' => $admin->barangay_id,
                    'student_id' => $createdStudent->id,
                    'action_type' => 'reviewer_student_account_created',
                    'description' => $admin->name.' created an approved reviewer Student account for '.$createdStudent->full_name.'.',
                    'logged_at' => now(),
                ]);

                return;
            }

            $parent = ParentModel::create([
                'user_id' => $user->id,
                'barangay_id' => $admin->barangay_id,
                'full_name' => $fullName,
                'email' => $validated['email'],
                'contact_number' => $validated['contact_number'],
                'student_id_number' => $student->student_id_number,
                'relationship' => $validated['relationship'],
                'proof_document' => null,
                'status' => 'approved',
                'is_approved' => true,
                'rejection_reason' => null,
            ]);

            AuditLog::create([
                'barangay_id' => $admin->barangay_id,
                'student_id' => $student->id,
                'action_type' => 'reviewer_parent_account_created',
                'description' => $admin->name.' created an approved reviewer Parent account for '.$parent->full_name.'.',
                'logged_at' => now(),
            ]);
        });

        return redirect()
            ->route('admin.reviewer-accounts.create')
            ->with('success', ucfirst($validated['account_type']).' reviewer account created successfully. Privacy acceptance is still required on first sign-in.');
    }

    private function authorizedTestAdmin(Request $request): User
    {
        /** @var User $admin */
        $admin = $request->user();
        $admin->loadMissing('barangay');

        abort_unless($admin->barangay?->is_test === true, 403, 'Reviewer accounts can only be provisioned inside a Reviewer Test Company.');

        return $admin;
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
