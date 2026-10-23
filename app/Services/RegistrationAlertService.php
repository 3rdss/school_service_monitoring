<?php

namespace App\Services;

use App\Models\ParentModel;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Tells the Company Admins about a new Student or Parent registration. It runs when the
 * registrant confirms their email, because unconfirmed registrations are not shown to admins.
 * NotificationEventService::sendOnce() de-duplicates, so a repeat confirmation does not alert twice.
 */
class RegistrationAlertService
{
    public function __construct(private readonly NotificationEventService $notifications)
    {
    }

    public function notifyStudentRegistration(Student $student): void
    {
        try {
            foreach ($this->companyAdmins((int) $student->barangay_id) as $admin) {
                $this->notifications->sendOnce(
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

    public function notifyParentRegistration(ParentModel $parent): void
    {
        try {
            foreach ($this->companyAdmins((int) $parent->barangay_id) as $admin) {
                $this->notifications->sendOnce(
                    barangayId: (int) $parent->barangay_id,
                    userId: (int) $admin->id,
                    type: NotificationEventService::TYPE_PARENT_REGISTRATION_ALERT,
                    title: 'New Parent Registration',
                    body: "New Parent Registration: {$parent->full_name} - Pending Approval",
                    data: [
                        'type' => NotificationEventService::TYPE_PARENT_REGISTRATION_ALERT,
                        'parent_id' => (string) $parent->id,
                        'click_action' => route('admin.parents.index', absolute: false),
                    ],
                    parentId: $parent->id,
                );
            }
        } catch (Throwable $exception) {
            Log::warning('Parent registration admin notification failed without blocking registration.', [
                'parent_id' => $parent->id,
                'barangay_id' => $parent->barangay_id,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function companyAdmins(int $barangayId)
    {
        return User::query()
            ->where('role', 'admin')
            ->where('barangay_id', $barangayId)
            ->where('is_active', true)
            ->where('is_approved', true)
            ->get(['id']);
    }
}
