<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $fillable = [
        'barangay_id',
        'student_id',
        'driver_id',
        'bus_id',
        'route_model_id',
        'pickup_point_id',
        'trip_id',
        'boarding_log_id',
        'action_type',
        'description',
        'logged_at',
    ];

    protected $casts = [
        'logged_at' => 'datetime',
    ];

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class)->withTrashed();
    }

    public function bus(): BelongsTo
    {
        return $this->belongsTo(Bus::class)->withTrashed();
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(RouteModel::class, 'route_model_id')->withTrashed();
    }

    public function pickupPoint(): BelongsTo
    {
        return $this->belongsTo(PickupPoint::class)->withTrashed();
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function boardingLog(): BelongsTo
    {
        return $this->belongsTo(BoardingLog::class);
    }

    public function getActionTypeLabelAttribute(): string
    {
        return self::labelForActionType($this->action_type);
    }

    public function getHumanReadableDescriptionAttribute(): string
    {
        return match ($this->action_type) {
            'trip_started' => $this->driverName() . ' started ' . $this->tripDirectionPrefix()
                . 'trip on ' . $this->busName() . '.',
            'trip_ended' => $this->driverName() . ' ended ' . $this->tripDirectionPrefix()
                . 'trip on ' . $this->busName() . '.',
            'trip_direction_corrected' => $this->description ?: $this->driverName()
                . ' corrected the active trip direction on ' . $this->busName() . '.',
            'trip_departed_barangay_route' => $this->description ?: $this->driverName()
                . ' marked ' . $this->busName() . ' departed for the barangay route.',
            'trip_departed_for_school' => $this->description ?: $this->driverName()
                . ' marked ' . $this->busName() . ' departed for school.',
            'manual_boarding_logged' => $this->studentName() . ' boarded ' . $this->busName()
                . ' after manual validation by ' . $this->driverName() . '.',
            'qr_boarding_validated' => $this->studentName() . ' boarded ' . $this->busName()
                . ' using QR validation by ' . $this->driverName() . '.',
            'qr_boarding_failed' => $this->description ?: 'A QR boarding attempt was rejected.',
            'wait_request' => $this->studentName() . ' asked the driver to wait at '
                . $this->pickupPointName() . ' for ' . $this->busName() . '.',
            'im_here' => $this->studentName() . ' marked I\'m here at '
                . $this->pickupPointName() . ' for ' . $this->busName() . '.',
            'driver_wait_response' => $this->driverName() . ' responded to '
                . $this->studentPossessiveName() . ' wait request for ' . $this->busName()
                . ': ' . $this->driverResponseLabel() . '.',
            'waiting_state_auto_closed_cannot_wait' => $this->studentPossessiveName()
                . ' wait request for ' . $this->busName()
                . ' was closed because ' . $this->driverName() . ' cannot wait.',
            'waiting_state_done' => $this->driverName() . ' marked '
                . $this->studentPossessiveName() . ' waiting state done for ' . $this->busName() . '.',
            'waiting_state_cleared' => $this->studentName()
                . ' cleared the active waiting state for ' . $this->busName() . '.',
            'overspeed_detected' => $this->description ?: $this->driverName()
                . ' triggered an overspeed alert on ' . $this->busName() . '.',
            default => $this->description ?: $this->action_type_label,
        };
    }

    /**
     * The audit row's student_id identifies the subject, not necessarily the actor.
     * Only infer an actor when the event type and its linked record support it.
     */
    public function getPerformedByLabelAttribute(): string
    {
        if (in_array($this->action_type, [
            'wait_request',
            'im_here',
            'waiting_state_cleared',
            'student_reusable_qr_generated',
            'student_reusable_qr_replaced',
        ], true)) {
            return $this->student?->full_name
                ? 'Student: ' . $this->student->full_name
                : 'Not recorded';
        }

        if (in_array($this->action_type, [
            'trip_started',
            'trip_ended',
            'trip_direction_corrected',
            'trip_departed_barangay_route',
            'trip_departed_for_school',
            'manual_boarding_logged',
            'qr_boarding_validated',
            'qr_boarding_failed',
            'driver_wait_response',
            'waiting_state_auto_closed_cannot_wait',
            'waiting_state_done',
            'overspeed_detected',
        ], true)) {
            return $this->driver?->full_name
                ? 'Driver: ' . $this->driver->full_name
                : 'Not recorded';
        }

        $adminActionMarkers = [
            'student_registration_approved' => ' approved Student ',
            'student_registration_rejected' => ' rejected Student ',
            'student_account_deactivated' => ' deactivated Student ',
            'student_account_reactivated' => ' reactivated Student ',
            'reviewer_student_account_created' => ' created an approved reviewer Student account for ',
        ];
        $marker = $adminActionMarkers[$this->action_type] ?? null;

        if ($marker && is_string($this->description)) {
            $markerPosition = strpos($this->description, $marker);
            $actorName = $markerPosition === false
                ? ''
                : trim(substr($this->description, 0, $markerPosition));

            if ($actorName !== '') {
                return 'Administrator: ' . $actorName;
            }
        }

        return 'Not recorded';
    }

    public function getActionTakenLabelAttribute(): string
    {
        return match ($this->action_type) {
            'student_registration_approved' => 'Approved registration',
            'student_registration_rejected' => 'Rejected registration',
            'student_account_deactivated' => 'Deactivated account',
            'student_account_reactivated' => 'Reactivated account',
            'reviewer_student_account_created' => 'Created reviewer account',
            'student_reusable_qr_generated' => 'Generated reusable QR',
            'student_reusable_qr_replaced' => 'Replaced reusable QR',
            'wait_request' => 'Requested Driver wait',
            'im_here' => 'Reported at pickup point',
            'waiting_state_cleared' => 'Cleared waiting status',
            'manual_boarding_logged' => 'Recorded manual boarding',
            'qr_boarding_validated' => 'Validated QR boarding',
            'qr_boarding_failed' => 'Rejected QR boarding',
            'driver_wait_response' => 'Responded to Wait Request: ' . $this->driverResponseLabel(),
            'waiting_state_auto_closed_cannot_wait' => 'Closed Wait Request: Driver cannot wait',
            'waiting_state_done' => 'Marked waiting status done',
            'trip_started' => 'Started' . $this->tripPeriodActionSuffix(),
            'trip_ended' => 'Ended' . $this->tripPeriodActionSuffix(),
            'trip_direction_corrected' => 'Corrected Trip direction',
            'trip_departed_barangay_route' => 'Departed for Barangay route',
            'trip_departed_for_school' => 'Departed for School',
            'overspeed_detected' => 'Triggered overspeed alert',
            default => self::labelForActionType($this->action_type),
        };
    }

    public static function labelForActionType(?string $actionType): string
    {
        return match ($actionType) {
            'trip_started' => 'Trip Started',
            'trip_ended' => 'Trip Ended',
            'trip_direction_corrected' => 'Trip Direction Corrected',
            'trip_departed_barangay_route' => 'Departed for Barangay Route',
            'trip_departed_for_school' => 'Departed for School',
            'manual_boarding_logged' => 'Manual Boarding Logged',
            'qr_boarding_validated' => 'QR Boarding Validated',
            'qr_boarding_failed' => 'QR Boarding Rejected',
            'wait_request' => 'Wait Request',
            'im_here' => 'I\'m Here',
            'driver_wait_response' => 'Driver Wait Response',
            'waiting_state_auto_closed_cannot_wait' => 'Wait Request Auto Closed',
            'waiting_state_done' => 'Waiting State Done',
            'waiting_state_cleared' => 'Waiting State Cleared',
            'overspeed_detected' => 'Overspeed Detected',
            'student_registration_approved' => 'Student Registration Approved',
            'student_registration_rejected' => 'Student Registration Rejected',
            'parent_registration_approved' => 'Parent Registration Approved',
            'parent_registration_rejected' => 'Parent Registration Rejected',
            'student_account_deactivated' => 'Student Account Deactivated',
            'student_account_reactivated' => 'Student Account Reactivated',
            'parent_account_deactivated' => 'Parent Account Deactivated',
            'parent_account_reactivated' => 'Parent Account Reactivated',
            'reviewer_student_account_created' => 'Reviewer Student Account Created',
            'reviewer_parent_account_created' => 'Reviewer Parent Account Created',
            'reviewer_test_barangay_created' => 'Reviewer Test Company Created',
            'reviewer_test_barangay_enabled' => 'Reviewer Test Company Enabled',
            'reviewer_test_barangay_disabled' => 'Reviewer Test Company Disabled',
            'reviewer_test_barangay_activated' => 'Reviewer Test Company Activated',
            'reviewer_test_barangay_deactivated' => 'Reviewer Test Company Deactivated',
            default => $actionType
                ? ucwords(str_replace('_', ' ', $actionType))
                : 'Unknown Action',
        };
    }

    private function studentName(): string
    {
        return $this->student?->full_name
            ? 'Student ' . $this->student->full_name
            : 'A student';
    }

    private function studentPossessiveName(): string
    {
        return $this->student?->full_name
            ? 'Student ' . $this->student->full_name . '\'s'
            : 'a student\'s';
    }

    private function driverName(): string
    {
        return $this->driver?->full_name
            ? 'Driver ' . $this->driver->full_name
            : 'A driver';
    }

    private function busName(): string
    {
        return $this->bus?->bus_name ?: 'the assigned bus';
    }

    private function pickupPointName(): string
    {
        return $this->pickupPoint?->pickup_point_name ?: 'the pickup point';
    }

    private function driverResponseLabel(): string
    {
        $description = strtolower((string) $this->description);

        return match (true) {
            str_contains($description, 'wait_5_minutes'),
            str_contains($description, 'wait 5 minutes') => 'wait 5 minutes',
            str_contains($description, 'wait_10_minutes'),
            str_contains($description, 'wait 10 minutes') => 'wait 10 minutes',
            str_contains($description, 'cannot_wait'),
            str_contains($description, 'cannot wait') => 'cannot wait',
            default => 'response recorded',
        };
    }

    private function tripDirectionPrefix(): string
    {
        return match ($this->trip?->trip_direction) {
            'outbound' => 'outbound ',
            'return' => 'return ',
            default => '',
        };
    }

    private function tripPeriodActionSuffix(): string
    {
        return match ($this->trip?->trip_direction) {
            'outbound' => ' Morning Trip',
            'return' => ' Afternoon Trip',
            default => ' Trip',
        };
    }
}
