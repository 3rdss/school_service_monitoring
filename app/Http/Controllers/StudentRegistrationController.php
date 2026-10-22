<?php

namespace App\Http\Controllers;

use App\Models\Barangay;
use App\Models\Student;
use App\Models\User;
use App\Services\NotificationEventService;
use App\Support\PersonalName;
use App\Support\PhilippineMobileNumber;
use App\Support\StudentIdNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class StudentRegistrationController extends Controller
{
    public function create(): View
    {
        $barangays = Barangay::publiclyRegistrable()
            ->orderBy('name')
            ->get();

        return view('student-registration.create', compact('barangays'));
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
            'email' => 'required|email|regex:/^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/|max:255|unique:users,email|unique:students,email',
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            'contact_number' => ['required', 'regex:/^09\d{9}$/'],
            'student_id_number' => ['required', StudentIdNumber::RULE, 'unique:students,student_id_number'],
            ...$this->academicRules($request),
            'student_id_photo' => 'required|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'privacy_terms_agreed' => 'accepted',
        ], [
            'email.unique' => 'An account with this email address already exists.',
            'email.regex' => 'Enter a valid email address, such as name@example.com.',
            'contact_number.required' => 'Contact number is required.',
            'contact_number.regex' => 'Contact number must be a valid Philippine mobile number starting with 09 and exactly 11 digits.',
            'student_id_number.regex' => StudentIdNumber::MESSAGE,
            'student_id_number.unique' => 'This Student ID Number is already registered.',
            ...$this->academicMessages(),
            'student_id_photo.required' => 'A Student ID or cropped COR school proof is required.',
            'student_id_photo.mimes' => 'The school proof must be a JPG, JPEG, PNG, or PDF file.',
            'student_id_photo.max' => 'The school proof must not exceed 10MB.',
            'privacy_terms_agreed.accepted' => 'You must agree to the Privacy Notice & User Agreement before submitting registration.',
        ]);

        $personalName = PersonalName::from(
            $validated['first_name'],
            $validated['middle_name'] ?? null,
            $validated['last_name'],
            $validated['suffix'] ?? null,
        );
        $fullName = $personalName->normal();

        $studentIdPhotoPath = null;

        if ($request->hasFile('student_id_photo')) {
            $studentIdPhotoPath = $request->file('student_id_photo')->store('student_id_photos', 'local');
        }

        try {
            $student = DB::transaction(function () use ($validated, $studentIdPhotoPath, $fullName, $personalName): Student {
                $user = User::create([
                    'name' => $fullName,
                    'first_name' => $personalName->firstName,
                    'middle_name' => $personalName->middleName,
                    'last_name' => $personalName->lastName,
                    'suffix' => $personalName->suffix,
                    'email' => $validated['email'],
                    'password' => Hash::make($validated['password']),
                    'role' => 'student',
                    'barangay_id' => $validated['barangay_id'],
                    'contact_number' => $validated['contact_number'] ?? null,
                    'is_active' => true,
                    'privacy_terms_accepted_at' => now(),
                    'privacy_terms_version' => config('privacy.terms_version'),
                ]);

                return Student::create([
                    'user_id' => $user->id,
                    'barangay_id' => $validated['barangay_id'],
                    'student_id_number' => $validated['student_id_number'],
                    ...$this->academicValues($validated),
                    'full_name' => $fullName,
                    'email' => $validated['email'],
                    'contact_number' => $validated['contact_number'] ?? null,
                    'student_id_photo' => $studentIdPhotoPath,
                    'status' => 'pending',
                    'is_approved' => false,
                    'rejection_reason' => null,
                ]);
            });
        } catch (Throwable $exception) {
            if ($studentIdPhotoPath && Storage::disk('local')->exists($studentIdPhotoPath)) {
                Storage::disk('local')->delete($studentIdPhotoPath);
            }

            throw $exception;
        }

        $this->notifyBarangayAdminsOfNewStudentRegistration($student);

        return redirect()
            ->route('login')
            ->with('status', 'Student registration submitted successfully. You may now log in and wait for admin approval.');
    }

    public function edit(): View
    {
        $user = Auth::user();

        $student = Student::where('user_id', $user->id)->firstOrFail();

        if (!in_array($student->status, ['pending', 'rejected'])) {
            abort(403, 'You can only edit your registration while pending or rejected.');
        }

        $barangays = Barangay::publiclyRegistrable()
            ->orderBy('name')
            ->get();

        return view('student-registration.edit', compact('student', 'barangays'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $student = Student::where('user_id', $user->id)->firstOrFail();

        if (!in_array($student->status, ['pending', 'rejected'])) {
            abort(403, 'You can only edit your registration while pending or rejected.');
        }

        $studentIdPhotoRule = $student->student_id_photo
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
            'email' => 'required|email|regex:/^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/|max:255|unique:users,email,' . $user->id . '|unique:students,email,' . $student->id,
            'contact_number' => ['required', 'regex:/^09\d{9}$/'],
            'student_id_number' => ['required', StudentIdNumber::RULE, 'unique:students,student_id_number,' . $student->id],
            ...$this->academicRules($request),
            'student_id_photo' => $studentIdPhotoRule,
        ], [
            'email.unique' => 'An account with this email address already exists.',
            'email.regex' => 'Enter a valid email address, such as name@example.com.',
            'contact_number.required' => 'Contact number is required.',
            'contact_number.regex' => 'Contact number must be a valid Philippine mobile number starting with 09 and exactly 11 digits.',
            'student_id_number.regex' => StudentIdNumber::MESSAGE,
            'student_id_number.unique' => 'This Student ID Number is already registered.',
            ...$this->academicMessages(),
            'student_id_photo.required' => 'A Student ID or cropped COR school proof is required because no current file exists.',
            'student_id_photo.mimes' => 'The school proof must be a JPG, JPEG, PNG, or PDF file.',
            'student_id_photo.max' => 'The school proof must not exceed 10MB.',
        ]);

        $personalName = PersonalName::from(
            $validated['first_name'],
            $validated['middle_name'] ?? null,
            $validated['last_name'],
            $validated['suffix'] ?? null,
        );
        $fullName = $personalName->normal();

        $previousStudentIdPhotoPath = $student->student_id_photo;
        $studentIdPhotoPath = $previousStudentIdPhotoPath;
        $newStudentIdPhotoPath = null;

        if ($request->hasFile('student_id_photo')) {
            $newStudentIdPhotoPath = $request->file('student_id_photo')->store('student_id_photos', 'local');
            $studentIdPhotoPath = $newStudentIdPhotoPath;
        }

        try {
            DB::transaction(function () use ($user, $student, $validated, $studentIdPhotoPath, $fullName, $personalName): void {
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

                $student->update([
                    'barangay_id' => $validated['barangay_id'],
                    'student_id_number' => $validated['student_id_number'],
                    ...$this->academicValues($validated),
                    'full_name' => $fullName,
                    'email' => $validated['email'],
                    'contact_number' => $validated['contact_number'] ?? null,
                    'student_id_photo' => $studentIdPhotoPath,
                    'status' => 'pending',
                    'is_approved' => false,
                    'rejection_reason' => null,
                ]);
            });
        } catch (Throwable $exception) {
            if ($newStudentIdPhotoPath && Storage::disk('local')->exists($newStudentIdPhotoPath)) {
                Storage::disk('local')->delete($newStudentIdPhotoPath);
            }

            throw $exception;
        }

        if ($newStudentIdPhotoPath
            && $previousStudentIdPhotoPath
            && Storage::disk('local')->exists($previousStudentIdPhotoPath)) {
            Storage::disk('local')->delete($previousStudentIdPhotoPath);
        }

        return redirect()
            ->route('student.dashboard')
            ->with('success', 'Student registration updated successfully. Your status is now pending review.');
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
            // Older forms only offered College, so a missing level keeps that meaning.
            'education_level' => $request->input('education_level') ?: 'college',
        ]);
    }

    private function academicRules(Request $request): array
    {
        $isSeniorHigh = in_array($request->input('grade_level'), Student::SENIOR_HIGH_GRADE_LEVELS, true);

        return [
            'education_level' => ['required', Rule::in(array_keys(Student::EDUCATION_LEVELS))],
            'course' => ['exclude_unless:education_level,college', 'required', 'string', 'max:255'],
            'year_level' => ['exclude_unless:education_level,college', 'required', 'string', 'max:50'],
            'grade_level' => ['exclude_unless:education_level,high_school', 'required', Rule::in(Student::GRADE_LEVELS)],
            'shs_strand' => ['exclude_unless:education_level,high_school', Rule::requiredIf($isSeniorHigh), 'nullable', Rule::in(Student::SHS_STRANDS)],
        ];
    }

    private function academicMessages(): array
    {
        return [
            'education_level.required' => 'Select College or High School.',
            'education_level.in' => 'Select College or High School.',
            'course.required' => 'Course is required for College students.',
            'year_level.required' => 'Year Level is required for College students.',
            'grade_level.required' => 'Grade Level is required for High School students.',
            'grade_level.in' => 'Select a Grade Level from Grade 7 to Grade 12.',
            'shs_strand.required' => 'Strand is required for Grade 11 and Grade 12 students.',
            'shs_strand.in' => 'Select a Strand from the list.',
        ];
    }

    private function academicValues(array $validated): array
    {
        if ($validated['education_level'] === 'high_school') {
            return [
                'education_level' => 'high_school',
                'course' => null,
                'year_level' => null,
                'grade_level' => Student::composeGradeLevel($validated['grade_level'], $validated['shs_strand'] ?? null),
            ];
        }

        return [
            'education_level' => 'college',
            'course' => $validated['course'],
            'year_level' => $validated['year_level'],
            'grade_level' => null,
        ];
    }

    private function notifyBarangayAdminsOfNewStudentRegistration(Student $student): void
    {
        try {
            $admins = User::query()
                ->where('role', 'admin')
                ->where('barangay_id', $student->barangay_id)
                ->where('is_active', true)
                ->where('is_approved', true)
                ->get(['id']);

            foreach ($admins as $admin) {
                app(NotificationEventService::class)->sendOnce(
                    barangayId: (int) $student->barangay_id,
                    userId: (int) $admin->id,
                    type: NotificationEventService::TYPE_STUDENT_REGISTRATION_ALERT,
                    title: 'New Student Registration',
                    body: "New Student Registration: {$student->full_name} - Pending Approval",
                    data: [
                        'type' => NotificationEventService::TYPE_STUDENT_REGISTRATION_ALERT,
                        'student_id' => (string) $student->id,
                        'click_action' => route('admin.students.index', absolute: false),
                    ],
                    studentId: $student->id,
                );
            }
        } catch (Throwable $exception) {
            Log::warning('Student registration admin notification failed without blocking registration.', [
                'student_id' => $student->id,
                'barangay_id' => $student->barangay_id,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
