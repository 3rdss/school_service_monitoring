<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\StudentStatusMail;
use App\Models\AuditLog;
use App\Models\BoardingLog;
use App\Models\FcmToken;
use App\Models\Student;
use App\Models\StudentQrToken;
use App\Models\StudentReusableQrCredential;
use App\Models\StudentWaitingState;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class StudentManagementController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $students = Student::with('user')
            ->where('barangay_id', $user->barangay_id)
            ->visibleToCompany()
            ->orderByDesc('id')
            ->get();

        return view('admin.students.index', compact('students'));
    }

    public function show(Student $student): View
    {
        $user = Auth::user();

        if ((int) $student->barangay_id !== (int) $user->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        // Not visible to the Company until the registrant confirms their email.
        abort_if($student->isAwaitingEmailConfirmation(), 404);

        $student->load('user');

        $activityLogs = AuditLog::with(['student', 'driver', 'bus', 'pickupPoint', 'trip'])
            ->where('barangay_id', $user->barangay_id)
            ->where('student_id', $student->id)
            ->latest('logged_at')
            ->latest('id')
            ->paginate(10, ['*'], 'activity_page')
            ->withQueryString();

        $waitingHistory = StudentWaitingState::with(['bus', 'pickupPoint', 'trip', 'driver'])
            ->where('barangay_id', $user->barangay_id)
            ->where('student_id', $student->id)
            ->latest('requested_at')
            ->latest('id')
            ->paginate(10, ['*'], 'waiting_page')
            ->withQueryString();

        $studentTrips = BoardingLog::with(['trip', 'bus', 'driver', 'route', 'pickupPoint'])
            ->where('barangay_id', $user->barangay_id)
            ->where('student_id', $student->id)
            ->latest('boarded_at')
            ->latest('id')
            ->paginate(10, ['*'], 'trips_page')
            ->withQueryString();

        return view('admin.students.show', compact(
            'student',
            'activityLogs',
            'waitingHistory',
            'studentTrips'
        ));
    }

    public function approve(Student $student): RedirectResponse
    {
        $user = Auth::user();

        if ($student->barangay_id !== $user->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        // Not visible to the Company until the registrant confirms their email.
        abort_if($student->isAwaitingEmailConfirmation(), 404);

        DB::transaction(function () use ($student, $user): void {
            $student->update([
                'status' => 'approved',
                'is_approved' => true,
                'rejection_reason' => null,
            ]);

            $student->user?->update([
                'approval_status' => 'approved',
                'is_approved' => true,
            ]);

            AuditLog::create([
                'barangay_id' => $student->barangay_id,
                'student_id' => $student->id,
                'action_type' => 'student_registration_approved',
                'description' => $user->name.' approved Student '.$student->full_name.'\'s registration.',
                'logged_at' => now(),
            ]);
        });

        $this->sendStatusEmail($student->fresh(), 'approved');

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

        // Not visible to the Company until the registrant confirms their email.
        abort_if($student->isAwaitingEmailConfirmation(), 404);

        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:1000',
        ], [
            'rejection_reason.required' => 'Rejection reason is required.',
        ]);

        DB::transaction(function () use ($student, $user, $validated): void {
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
            StudentReusableQrCredential::where('student_id', $student->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            AuditLog::create([
                'barangay_id' => $student->barangay_id,
                'student_id' => $student->id,
                'action_type' => 'student_registration_rejected',
                'description' => $user->name.' rejected Student '.$student->full_name.'\'s registration. Reason: '.$validated['rejection_reason'],
                'logged_at' => now(),
            ]);
        });

        $this->sendStatusEmail($student->fresh(), 'rejected');

        return redirect()
            ->route('admin.students.index')
            ->with('success', 'Student rejected successfully.');
    }

    public function deactivate(Student $student): RedirectResponse
    {
        $admin = Auth::user();
        $this->ensureManageableApprovedAccount($student, $admin->barangay_id);

        if (! $student->user->is_active) {
            return redirect()->route('admin.students.index')
                ->with('success', 'Student account is already deactivated.');
        }

        DB::transaction(function () use ($student, $admin): void {
            $student->user->update(['is_active' => false]);
            $student->user->tokens()->delete();
            FcmToken::where('user_id', $student->user_id)->delete();

            StudentQrToken::where('student_id', $student->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            StudentReusableQrCredential::where('student_id', $student->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            $waitingStateClosure = [
                'is_active' => false,
                'completed_at' => now(),
            ];

            $waitingLifecycle = app(\App\Services\StudentWaitingStateLifecycleService::class);
            if ($waitingLifecycle->isAvailable()) {
                $waitingStateClosure['lifecycle_status'] = $waitingLifecycle::STATUS_ACCOUNT_DEACTIVATED;
            }

            StudentWaitingState::where('student_id', $student->id)
                ->where('is_active', true)
                ->update($waitingStateClosure);

            AuditLog::create([
                'barangay_id' => $student->barangay_id,
                'student_id' => $student->id,
                'action_type' => 'student_account_deactivated',
                'description' => $admin->name.' deactivated Student '.$student->full_name.'\'s account. Dynamic and reusable QR credentials and current waiting actions were closed.',
                'logged_at' => now(),
            ]);
        });

        $this->sendStatusEmail($student->fresh(), 'deactivated');

        return redirect()->route('admin.students.index')
            ->with('success', 'Student account deactivated. Registration and historical records were preserved.');
    }

    public function reactivate(Student $student): RedirectResponse
    {
        $admin = Auth::user();
        $this->ensureManageableApprovedAccount($student, $admin->barangay_id);

        if ($student->user->is_active) {
            return redirect()->route('admin.students.index')
                ->with('success', 'Student account is already active.');
        }

        DB::transaction(function () use ($student, $admin): void {
            $student->user->update(['is_active' => true]);

            AuditLog::create([
                'barangay_id' => $student->barangay_id,
                'student_id' => $student->id,
                'action_type' => 'student_account_reactivated',
                'description' => $admin->name.' reactivated Student '.$student->full_name.'\'s account.',
                'logged_at' => now(),
            ]);
        });

        $this->sendStatusEmail($student->fresh(), 'reactivated');

        return redirect()->route('admin.students.index')
            ->with('success', 'Student account reactivated. The student can log in again.');
    }

    private function ensureManageableApprovedAccount(Student $student, int $barangayId): void
    {
        if ($student->barangay_id !== $barangayId) {
            abort(403, 'Unauthorized action.');
        }

        if (
            $student->status !== 'approved'
            || ! $student->is_approved
            || ! $student->user
            || $student->user->role !== 'student'
            || $student->user->barangay_id !== $barangayId
            || $student->user->approval_status !== 'approved'
            || ! $student->user->is_approved
        ) {
            abort(422, 'Only linked and approved student accounts can be managed.');
        }
    }

    private function sendStatusEmail(Student $student, string $status): void
    {
        if (! $student->email) {
            return;
        }

        try {
            Mail::to($student->email)->send(new StudentStatusMail($student, $status));
        } catch (Throwable $exception) {
            Log::warning('Student account status email could not be sent after the account change was saved.', [
                'student_id' => $student->id,
                'status' => $status,
                'exception' => $exception->getMessage(),
            ]);
        }
    }
}
