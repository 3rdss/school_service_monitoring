<?php

namespace App\Services;

use App\Models\NotificationEvent;
use Illuminate\Database\QueryException;
use InvalidArgumentException;
use Throwable;

class NotificationEventService
{
    public const TYPE_BUS_ON_THE_WAY = 'bus_on_the_way';
    public const TYPE_BUS_ARRIVED_PICKUP = 'bus_arrived_pickup';
    public const TYPE_BUS_ARRIVED_DESTINATION = 'bus_arrived_destination';
    public const TYPE_BUS_DEPARTED_ROUTE = 'bus_departed_route';
    public const TYPE_BUS_DEPARTED_FOR_SCHOOL = 'bus_departed_for_school';
    public const TYPE_BUS_DELAYED = 'bus_delayed';
    public const TYPE_STUDENT_WAITING_STATE = 'student_waiting_state';
    public const TYPE_DRIVER_RESPONSE = 'driver_response';
    public const TYPE_WAITING_STATE_MESSAGE = 'waiting_state_message';
    public const TYPE_BOARDING_CONFIRMATION = 'boarding_confirmation';
    public const TYPE_OVERSPEED_ALERT = 'overspeed_alert';
    public const TYPE_STUDENT_BOARDING_CONFIRMATION = 'student_boarding_confirmation';
    public const TYPE_STUDENT_FEEDBACK_ALERT = 'student_feedback_alert';
    public const TYPE_STUDENT_FEEDBACK_STATUS_UPDATE = 'student_feedback_status_update';
    public const TYPE_ANNOUNCEMENT_ALERT = 'announcement_alert';
    public const TYPE_SCHEDULE_CHANGE_ALERT = 'schedule_change_alert';
    public const TYPE_BUS_STATUS_ALERT = 'bus_status_alert';
    public const TYPE_STUDENT_REGISTRATION_ALERT = 'student_registration_alert';
    public const TYPE_PARENT_REGISTRATION_ALERT = 'parent_registration_alert';
    public const TYPE_CONTACT_REQUEST_ALERT = 'contact_request_alert';

    public const STATUS_SENT = 'sent';
    public const STATUS_SKIPPED = 'skipped';
    public const STATUS_FAILED = 'failed';

    private const TYPES_REQUIRING_TRIP = [
        self::TYPE_BUS_ON_THE_WAY,
        self::TYPE_BUS_ARRIVED_PICKUP,
        self::TYPE_BUS_ARRIVED_DESTINATION,
        self::TYPE_BUS_DEPARTED_ROUTE,
        self::TYPE_BUS_DEPARTED_FOR_SCHOOL,
        self::TYPE_BUS_DELAYED,
    ];

    public function __construct(
        private FcmService $fcmService
    ) {
    }

    /**
     * Create a notification memory row first, then send through the existing FCM service.
     *
     * @return array{status:string,event:?NotificationEvent,result:?array,reason:?string}
     */
    public function sendOnce(
        int $barangayId,
        int $userId,
        string $type,
        string $title,
        string $body,
        array $data = [],
        ?int $tripId = null,
        ?int $pickupPointId = null,
        ?int $studentId = null,
        ?int $parentId = null,
    ): array {
        $dedupeKey = $this->buildDedupeKey($type, $userId, $tripId, $pickupPointId, $data);

        try {
            $event = NotificationEvent::create([
                'barangay_id' => $barangayId,
                'trip_id' => $tripId,
                'pickup_point_id' => $pickupPointId,
                'student_id' => $studentId,
                'parent_id' => $parentId,
                'user_id' => $userId,
                'type' => $type,
                'dedupe_key' => $dedupeKey,
                'title' => $title,
                'body' => $body,
                'data' => $data ?: null,
            ]);
        } catch (QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception)) {
                return [
                    'status' => self::STATUS_SKIPPED,
                    'event' => NotificationEvent::where('dedupe_key', $dedupeKey)->first(),
                    'result' => null,
                    'reason' => 'duplicate',
                ];
            }

            throw $exception;
        }

        try {
            $result = $this->fcmService->sendToUser($userId, $title, $body, $data);
        } catch (Throwable $exception) {
            $event->update([
                'failed_at' => now(),
                'failure_reason' => $exception->getMessage(),
            ]);

            return [
                'status' => self::STATUS_FAILED,
                'event' => $event->fresh(),
                'result' => null,
                'reason' => $exception->getMessage(),
            ];
        }

        $sent = (int) ($result['sent'] ?? 0);
        $failed = (int) ($result['failed'] ?? 0);
        $skippedReason = $result['skipped_reason'] ?? null;

        if ($sent > 0) {
            $updates = ['sent_at' => now()];

            if ($failed > 0) {
                $updates['failed_at'] = now();
                $updates['failure_reason'] = "Partial FCM failure. Sent {$sent}, failed {$failed}.";
            }

            $event->update($updates);

            return [
                'status' => self::STATUS_SENT,
                'event' => $event->fresh(),
                'result' => $result,
                'reason' => null,
            ];
        }

        $reason = $skippedReason
            ? "FCM skipped: {$skippedReason}"
            : "FCM failed. Sent {$sent}, failed {$failed}.";

        $event->update([
            'failed_at' => now(),
            'failure_reason' => $reason,
        ]);

        return [
            'status' => self::STATUS_FAILED,
            'event' => $event->fresh(),
            'result' => $result,
            'reason' => $reason,
        ];
    }

    public function buildDedupeKey(
        string $type,
        int $userId,
        ?int $tripId = null,
        ?int $pickupPointId = null,
        array $data = []
    ): string {
        $this->assertApprovedType($type);

        if (in_array($type, self::TYPES_REQUIRING_TRIP, true) && $tripId === null) {
            throw new InvalidArgumentException("Notification type [{$type}] requires a trip_id.");
        }

        return match ($type) {
            self::TYPE_BUS_ON_THE_WAY => "trip:{$tripId}:user:{$userId}:type:" . self::TYPE_BUS_ON_THE_WAY,
            self::TYPE_BUS_ARRIVED_PICKUP => $this->buildBusArrivedPickupDedupeKey($tripId, $pickupPointId, $userId),
            self::TYPE_BUS_ARRIVED_DESTINATION => "trip:{$tripId}:user:{$userId}:type:" . self::TYPE_BUS_ARRIVED_DESTINATION,
            self::TYPE_BUS_DEPARTED_ROUTE => "trip:{$tripId}:user:{$userId}:type:" . self::TYPE_BUS_DEPARTED_ROUTE,
            self::TYPE_BUS_DEPARTED_FOR_SCHOOL => "trip:{$tripId}:user:{$userId}:type:" . self::TYPE_BUS_DEPARTED_FOR_SCHOOL,
            self::TYPE_BUS_DELAYED => "trip:{$tripId}:user:{$userId}:type:" . self::TYPE_BUS_DELAYED,
            self::TYPE_STUDENT_WAITING_STATE => $this->buildStudentWaitingStateDedupeKey($data, $userId),
            self::TYPE_DRIVER_RESPONSE => $this->buildDriverResponseDedupeKey($data, $userId),
            self::TYPE_WAITING_STATE_MESSAGE => $this->buildWaitingStateMessageDedupeKey($data, $userId),
            self::TYPE_BOARDING_CONFIRMATION => $this->buildBoardingConfirmationDedupeKey($data, $userId),
            self::TYPE_OVERSPEED_ALERT => $this->buildOverspeedAlertDedupeKey($data, $userId),
            self::TYPE_STUDENT_BOARDING_CONFIRMATION => $this->buildStudentBoardingConfirmationDedupeKey($data, $userId),
            self::TYPE_STUDENT_FEEDBACK_ALERT => $this->buildStudentFeedbackAlertDedupeKey($data, $userId),
            self::TYPE_STUDENT_FEEDBACK_STATUS_UPDATE => $this->buildStudentFeedbackStatusUpdateDedupeKey($data, $userId),
            self::TYPE_ANNOUNCEMENT_ALERT => $this->buildAnnouncementAlertDedupeKey($data, $userId),
            self::TYPE_SCHEDULE_CHANGE_ALERT => $this->buildScheduleChangeAlertDedupeKey($data, $userId),
            self::TYPE_BUS_STATUS_ALERT => $this->buildBusStatusAlertDedupeKey($data, $userId),
            self::TYPE_STUDENT_REGISTRATION_ALERT => $this->buildStudentRegistrationAlertDedupeKey($data, $userId),
            self::TYPE_PARENT_REGISTRATION_ALERT => $this->buildParentRegistrationAlertDedupeKey($data, $userId),
            self::TYPE_CONTACT_REQUEST_ALERT => $this->buildContactRequestAlertDedupeKey($data, $userId),
        };
    }

    /**
     * @return list<string>
     */
    public function approvedTypes(): array
    {
        return [
            self::TYPE_BUS_ON_THE_WAY,
            self::TYPE_BUS_ARRIVED_PICKUP,
            self::TYPE_BUS_ARRIVED_DESTINATION,
            self::TYPE_BUS_DEPARTED_ROUTE,
            self::TYPE_BUS_DEPARTED_FOR_SCHOOL,
            self::TYPE_BUS_DELAYED,
            self::TYPE_STUDENT_WAITING_STATE,
            self::TYPE_DRIVER_RESPONSE,
            self::TYPE_WAITING_STATE_MESSAGE,
            self::TYPE_BOARDING_CONFIRMATION,
            self::TYPE_OVERSPEED_ALERT,
            self::TYPE_STUDENT_BOARDING_CONFIRMATION,
            self::TYPE_STUDENT_FEEDBACK_ALERT,
            self::TYPE_STUDENT_FEEDBACK_STATUS_UPDATE,
            self::TYPE_ANNOUNCEMENT_ALERT,
            self::TYPE_SCHEDULE_CHANGE_ALERT,
            self::TYPE_BUS_STATUS_ALERT,
            self::TYPE_STUDENT_REGISTRATION_ALERT,
            self::TYPE_PARENT_REGISTRATION_ALERT,
            self::TYPE_CONTACT_REQUEST_ALERT,
        ];
    }

    private function buildBusArrivedPickupDedupeKey(?int $tripId, ?int $pickupPointId, int $userId): string
    {
        if ($pickupPointId === null) {
            throw new InvalidArgumentException('Notification type [bus_arrived_pickup] requires a pickup_point_id.');
        }

        return "trip:{$tripId}:pickup:{$pickupPointId}:user:{$userId}:type:" . self::TYPE_BUS_ARRIVED_PICKUP;
    }

    private function buildStudentWaitingStateDedupeKey(array $data, int $userId): string
    {
        $stateId = $this->requiredDataValue($data, 'state_id', self::TYPE_STUDENT_WAITING_STATE);
        $actionType = $this->requiredDataValue($data, 'action_type', self::TYPE_STUDENT_WAITING_STATE);
        $submittedAt = $this->requiredDataValue($data, 'submitted_at', self::TYPE_STUDENT_WAITING_STATE);

        return "state:{$stateId}:action:{$actionType}:submitted:{$submittedAt}:user:{$userId}:type:" . self::TYPE_STUDENT_WAITING_STATE;
    }

    private function buildDriverResponseDedupeKey(array $data, int $userId): string
    {
        $waitingStateId = $this->requiredDataValue($data, 'waiting_state_id', self::TYPE_DRIVER_RESPONSE);
        $driverResponse = $this->requiredDataValue($data, 'driver_response', self::TYPE_DRIVER_RESPONSE);
        $respondedAt = $this->requiredDataValue($data, 'responded_at', self::TYPE_DRIVER_RESPONSE);

        return "state:{$waitingStateId}:response:{$driverResponse}:responded:{$respondedAt}:user:{$userId}:type:" . self::TYPE_DRIVER_RESPONSE;
    }

    private function buildWaitingStateMessageDedupeKey(array $data, int $userId): string
    {
        $waitingStateId = $this->requiredDataValue($data, 'waiting_state_id', self::TYPE_WAITING_STATE_MESSAGE);
        $messageId = $this->requiredDataValue($data, 'message_id', self::TYPE_WAITING_STATE_MESSAGE);

        return "state:{$waitingStateId}:message:{$messageId}:user:{$userId}:type:" . self::TYPE_WAITING_STATE_MESSAGE;
    }

    private function buildBoardingConfirmationDedupeKey(array $data, int $userId): string
    {
        $boardingLogId = $this->requiredDataValue($data, 'boarding_log_id', self::TYPE_BOARDING_CONFIRMATION);

        return "boarding:{$boardingLogId}:user:{$userId}:type:" . self::TYPE_BOARDING_CONFIRMATION;
    }

    private function buildOverspeedAlertDedupeKey(array $data, int $userId): string
    {
        $overspeedEventId = $this->requiredDataValue($data, 'overspeed_event_id', self::TYPE_OVERSPEED_ALERT);

        return "overspeed:{$overspeedEventId}:user:{$userId}:type:" . self::TYPE_OVERSPEED_ALERT;
    }

    private function buildStudentBoardingConfirmationDedupeKey(array $data, int $userId): string
    {
        $boardingLogId = $this->requiredDataValue($data, 'boarding_log_id', self::TYPE_STUDENT_BOARDING_CONFIRMATION);

        return "boarding:{$boardingLogId}:user:{$userId}:type:" . self::TYPE_STUDENT_BOARDING_CONFIRMATION;
    }

    private function buildStudentFeedbackAlertDedupeKey(array $data, int $userId): string
    {
        $feedbackId = $this->requiredDataValue($data, 'feedback_id', self::TYPE_STUDENT_FEEDBACK_ALERT);

        return "feedback:{$feedbackId}:user:{$userId}:type:" . self::TYPE_STUDENT_FEEDBACK_ALERT;
    }

    private function buildStudentFeedbackStatusUpdateDedupeKey(array $data, int $userId): string
    {
        $feedbackId = $this->requiredDataValue($data, 'feedback_id', self::TYPE_STUDENT_FEEDBACK_STATUS_UPDATE);
        $status = $this->requiredDataValue($data, 'status', self::TYPE_STUDENT_FEEDBACK_STATUS_UPDATE);
        $updatedAt = $this->requiredDataValue($data, 'updated_at', self::TYPE_STUDENT_FEEDBACK_STATUS_UPDATE);

        return "feedback:{$feedbackId}:status:{$status}:updated:{$updatedAt}:user:{$userId}:type:" . self::TYPE_STUDENT_FEEDBACK_STATUS_UPDATE;
    }

    private function buildAnnouncementAlertDedupeKey(array $data, int $userId): string
    {
        $announcementId = $this->requiredDataValue($data, 'announcement_id', self::TYPE_ANNOUNCEMENT_ALERT);

        return "announcement:{$announcementId}:user:{$userId}:type:" . self::TYPE_ANNOUNCEMENT_ALERT;
    }

    private function buildScheduleChangeAlertDedupeKey(array $data, int $userId): string
    {
        $scheduleId = $this->requiredDataValue($data, 'schedule_id', self::TYPE_SCHEDULE_CHANGE_ALERT);
        $action = $this->requiredDataValue($data, 'action', self::TYPE_SCHEDULE_CHANGE_ALERT);
        $changedAt = $this->requiredDataValue($data, 'changed_at', self::TYPE_SCHEDULE_CHANGE_ALERT);

        return "schedule:{$scheduleId}:action:{$action}:changed:{$changedAt}:user:{$userId}:type:" . self::TYPE_SCHEDULE_CHANGE_ALERT;
    }

    private function buildBusStatusAlertDedupeKey(array $data, int $userId): string
    {
        $busId = $this->requiredDataValue($data, 'bus_id', self::TYPE_BUS_STATUS_ALERT);
        $status = $this->requiredDataValue($data, 'bus_status', self::TYPE_BUS_STATUS_ALERT);
        $changedAt = $this->requiredDataValue($data, 'status_changed_at', self::TYPE_BUS_STATUS_ALERT);

        return "bus:{$busId}:status:{$status}:changed:{$changedAt}:user:{$userId}:type:" . self::TYPE_BUS_STATUS_ALERT;
    }

    private function buildStudentRegistrationAlertDedupeKey(array $data, int $userId): string
    {
        $studentId = $this->requiredDataValue($data, 'student_id', self::TYPE_STUDENT_REGISTRATION_ALERT);

        return "student_registration:{$studentId}:user:{$userId}:type:" . self::TYPE_STUDENT_REGISTRATION_ALERT;
    }

    private function buildParentRegistrationAlertDedupeKey(array $data, int $userId): string
    {
        $parentId = $this->requiredDataValue($data, 'parent_id', self::TYPE_PARENT_REGISTRATION_ALERT);

        return "parent_registration:{$parentId}:user:{$userId}:type:" . self::TYPE_PARENT_REGISTRATION_ALERT;
    }

    private function buildContactRequestAlertDedupeKey(array $data, int $userId): string
    {
        $contactRequestId = $this->requiredDataValue($data, 'contact_request_id', self::TYPE_CONTACT_REQUEST_ALERT);

        return "contact_request:{$contactRequestId}:user:{$userId}:type:" . self::TYPE_CONTACT_REQUEST_ALERT;
    }

    private function requiredDataValue(array $data, string $key, string $type): string
    {
        $value = $data[$key] ?? null;

        if ($value === null || $value === '') {
            throw new InvalidArgumentException("Notification type [{$type}] requires data.{$key}.");
        }

        return (string) $value;
    }

    private function assertApprovedType(string $type): void
    {
        if (!in_array($type, $this->approvedTypes(), true)) {
            throw new InvalidArgumentException("Unsupported notification type [{$type}].");
        }
    }

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $driverCode = (string) ($exception->errorInfo[1] ?? '');
        $message = $exception->getMessage();

        return $sqlState === '23000'
            || $sqlState === '23505'
            || in_array($driverCode, ['1062', '1555', '2067'], true)
            || str_contains($message, 'notification_events_dedupe_key_unique');
    }
}
