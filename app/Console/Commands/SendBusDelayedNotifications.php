<?php

namespace App\Console\Commands;

use App\Models\ParentModel;
use App\Models\Student;
use App\Models\Trip;
use App\Services\NotificationEventService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendBusDelayedNotifications extends Command
{
    protected $signature = 'notifications:send-bus-delayed {--threshold=10 : Stale location threshold in minutes}';

    protected $description = 'Send dedupe-protected FCM notifications for active trips with stale MySQL location updates.';

    public function __construct(
        private NotificationEventService $notificationEventService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $thresholdMinutes = max(1, (int) $this->option('threshold'));
        $cutoff = now()->subMinutes($thresholdMinutes);
        $processedTrips = 0;
        $attemptedRecipients = 0;

        $this->staleActiveTrips($cutoff)->each(function (Trip $trip) use (&$processedTrips, &$attemptedRecipients): void {
            $processedTrips++;
            $attemptedRecipients += $this->notifyBusDelayed($trip);
        });

        $this->info("Bus delayed scan complete. Trips: {$processedTrips}. Recipient attempts: {$attemptedRecipients}.");

        return self::SUCCESS;
    }

    private function staleActiveTrips($cutoff)
    {
        return Trip::query()
            ->where('trip_status', 'active')
            ->whereNotNull('started_at')
            ->whereNull('ended_at')
            ->where(function ($query) use ($cutoff) {
                $query->where(function ($query) use ($cutoff) {
                    $query->whereNotNull('last_location_at')
                        ->where('last_location_at', '<=', $cutoff);
                })->orWhere(function ($query) use ($cutoff) {
                    $query->whereNull('last_location_at')
                        ->where('started_at', '<=', $cutoff);
                });
            })
            ->orderBy('id')
            ->get();
    }

    private function notifyBusDelayed(Trip $trip): int
    {
        $recipientAttempts = 0;
        $notifiedParentUserIds = [];

        foreach ($this->approvedTripAudienceStudents($trip) as $student) {
            $recipientAttempts++;

            $this->sendBusDelayedNotification(
                trip: $trip,
                userId: (int) $student->user_id,
                body: 'Your school service may be delayed. The bus has not updated recently.',
                clickAction: '/student/dashboard',
                studentId: $student->id,
            );

            foreach ($this->approvedLinkedParentsForStudent($trip, $student) as $parent) {
                if (in_array((int) $parent->user_id, $notifiedParentUserIds, true)) {
                    continue;
                }

                $notifiedParentUserIds[] = (int) $parent->user_id;
                $recipientAttempts++;

                $this->sendBusDelayedNotification(
                    trip: $trip,
                    userId: (int) $parent->user_id,
                    body: 'The school service for your linked student may be delayed.',
                    clickAction: '/parent/dashboard',
                    studentId: $student->id,
                    parentId: $parent->id,
                );
            }
        }

        return $recipientAttempts;
    }

    private function approvedTripAudienceStudents(Trip $trip)
    {
        return Student::where('barangay_id', $trip->barangay_id)
            ->where('status', 'approved')
            ->where('is_approved', true)
            ->whereNotNull('user_id')
            ->whereHas('user')
            ->get();
    }

    private function approvedLinkedParentsForStudent(Trip $trip, Student $student)
    {
        return ParentModel::where('barangay_id', $trip->barangay_id)
            ->where('student_id_number', $student->student_id_number)
            ->where('status', 'approved')
            ->where('is_approved', true)
            ->whereNotNull('user_id')
            ->whereHas('user')
            ->get();
    }

    private function sendBusDelayedNotification(
        Trip $trip,
        int $userId,
        string $body,
        string $clickAction,
        ?int $studentId = null,
        ?int $parentId = null,
    ): void {
        try {
            $this->notificationEventService->sendOnce(
                barangayId: $trip->barangay_id,
                userId: $userId,
                type: NotificationEventService::TYPE_BUS_DELAYED,
                title: 'Bus delay notice',
                body: $body,
                data: [
                    'type' => NotificationEventService::TYPE_BUS_DELAYED,
                    'trip_id' => (string) $trip->id,
                    'bus_id' => (string) $trip->bus_id,
                    'route_model_id' => (string) $trip->route_model_id,
                    'click_action' => $clickAction,
                ],
                tripId: $trip->id,
                studentId: $studentId,
                parentId: $parentId,
            );
        } catch (Throwable $exception) {
            Log::error('Bus delayed notification failed unexpectedly.', [
                'trip_id' => $trip->id,
                'user_id' => $userId,
                'student_id' => $studentId,
                'parent_id' => $parentId,
                'message' => $exception->getMessage(),
            ]);
        }
    }
}
