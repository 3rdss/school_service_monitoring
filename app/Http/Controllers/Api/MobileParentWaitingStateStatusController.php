<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BoardingLog;
use App\Models\Bus;
use App\Models\ParentModel;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileParentWaitingStateStatusController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== 'parent') {
            return response()->json([
                'message' => 'Only parent accounts can access this mobile endpoint.',
            ], 403);
        }

        $parent = ParentModel::where('user_id', $user->id)->first();

        if (!$parent) {
            return response()->json([
                'message' => 'Parent profile not found.',
            ], 404);
        }

        $isApproved = $parent->status === 'approved'
            && (bool) $parent->is_approved
            && (bool) $user->is_approved;

        $payload = [
            'parent' => [
                'id' => $parent->id,
                'approval_status' => $parent->status,
                'is_approved' => (bool) $parent->is_approved,
            ],
            'linked_student' => null,
            'status' => [
                'can_monitor' => false,
                'current_status' => $isApproved ? 'No Linked Student' : 'Approval Required',
                'status_message' => $isApproved
                    ? 'No linked student record was found for this parent account.'
                    : 'Your parent account is not approved yet. Child status monitoring is unavailable.',
                'driver_response_label' => 'No response yet',
                'wait_pickup_point' => null,
            ],
            'active_waiting_state' => null,
            'latest_closed_cannot_wait_state' => null,
            'latest_boarding' => null,
        ];

        if (!$isApproved) {
            return response()->json($payload);
        }

        $linkedStudent = Student::where('student_id_number', $parent->student_id_number)
            ->where('barangay_id', $user->barangay_id)
            ->first();

        if (!$linkedStudent) {
            return response()->json($payload);
        }

        $payload['linked_student'] = $this->studentPayload($linkedStudent);

        if ($linkedStudent->status !== 'approved' || !(bool) $linkedStudent->is_approved) {
            $payload['status'] = [
                'can_monitor' => false,
                'current_status' => 'Student Approval Required',
                'status_message' => 'Linked student found, but student approval is still required before child status monitoring becomes available.',
                'driver_response_label' => 'No response yet',
                'wait_pickup_point' => null,
            ];

            return response()->json($payload);
        }

        $assignedBus = $this->resolveParentTrackedBus($linkedStudent->id, $user->barangay_id);
        $trackedTrip = null;

        if ($assignedBus) {
            $trackedTrip = Trip::where('barangay_id', $user->barangay_id)
                ->where('bus_id', $assignedBus->id)
                ->latest('id')
                ->first();
        }

        $activeWaitingState = StudentWaitingState::with(['bus', 'pickupPoint'])
            ->where('student_id', $linkedStudent->id)
            ->where('barangay_id', $user->barangay_id)
            ->where('is_active', true)
            ->latest('requested_at')
            ->first();

        $latestClosedCannotWaitState = StudentWaitingState::with(['bus', 'pickupPoint'])
            ->where('student_id', $linkedStudent->id)
            ->where('barangay_id', $user->barangay_id)
            ->where('is_active', false)
            ->latest('requested_at')
            ->latest('id')
            ->first();

        if ($latestClosedCannotWaitState?->driver_response !== 'cannot_wait') {
            $latestClosedCannotWaitState = null;
        }

        $latestBoarding = BoardingLog::with(['bus', 'route', 'pickupPoint'])
            ->where('student_id', $linkedStudent->id)
            ->where('barangay_id', $user->barangay_id)
            ->latest('boarded_at')
            ->latest('id')
            ->first();

        if ($this->isActiveTrackedTrip($trackedTrip)) {
            if (!$this->waitingStateBelongsToActiveTrip($latestClosedCannotWaitState, $trackedTrip)) {
                $latestClosedCannotWaitState = null;
            }
        }

        if ($activeWaitingState) {
            $latestClosedCannotWaitState = null;
        }

        $currentStatus = $this->currentStatusLabel(
            $activeWaitingState,
            $latestClosedCannotWaitState,
            $trackedTrip,
            $latestBoarding
        );

        $payload['status'] = [
            'can_monitor' => true,
            'tracked_bus_id' => $assignedBus?->id,
            'has_active_trip' => $this->isActiveTrackedTrip($trackedTrip),
            'current_status' => $currentStatus,
            'status_message' => $this->statusMessage($assignedBus, $trackedTrip, $activeWaitingState, $latestClosedCannotWaitState),
            'driver_response_label' => $activeWaitingState
                ? ($activeWaitingState->action_type === 'im_here'
                    ? 'At pickup point'
                    : $this->driverResponseLabel($activeWaitingState->driver_response))
                : ($latestClosedCannotWaitState ? 'Driver cannot wait' : 'No response yet'),
            'wait_pickup_point' => $activeWaitingState?->pickupPoint?->pickup_point_name
                ?? $latestClosedCannotWaitState?->pickupPoint?->pickup_point_name,
        ];
        $payload['active_waiting_state'] = $this->waitingStatePayload($activeWaitingState);
        $payload['latest_closed_cannot_wait_state'] = $this->closedCannotWaitPayload($latestClosedCannotWaitState);
        $payload['latest_boarding'] = $this->boardingPayload($latestBoarding);

        return response()->json($payload);
    }

    private function studentPayload(Student $student): array
    {
        return [
            'id' => $student->id,
            'full_name' => $student->full_name,
            'student_id_number' => $student->student_id_number,
            'approval_status' => $student->status,
            'is_approved' => (bool) $student->is_approved,
        ];
    }

    private function waitingStatePayload(?StudentWaitingState $waitingState): ?array
    {
        if (!$waitingState) {
            return null;
        }

        return [
            'id' => $waitingState->id,
            'action_type' => $waitingState->action_type,
            'action_label' => $waitingState->action_type === 'wait_request'
                ? 'Wait Request'
                : "I'm at the Pick-up Point",
            'bus' => $waitingState->bus ? [
                'id' => $waitingState->bus->id,
                'bus_name' => $waitingState->bus->bus_name,
            ] : null,
            'pickup_point' => $waitingState->pickupPoint ? [
                'id' => $waitingState->pickupPoint->id,
                'pickup_point_name' => $waitingState->pickupPoint->pickup_point_name,
                'latitude' => $waitingState->pickupPoint->latitude !== null ? (float) $waitingState->pickupPoint->latitude : null,
                'longitude' => $waitingState->pickupPoint->longitude !== null ? (float) $waitingState->pickupPoint->longitude : null,
            ] : null,
            'driver_response' => $waitingState->driver_response,
            'driver_response_label' => $waitingState->action_type === 'im_here'
                ? 'At pickup point'
                : $this->driverResponseLabel($waitingState->driver_response),
            'requested_at' => optional($waitingState->requested_at)?->toIso8601String(),
        ];
    }

    private function closedCannotWaitPayload(?StudentWaitingState $waitingState): ?array
    {
        if (!$waitingState) {
            return null;
        }

        return [
            'id' => $waitingState->id,
            'bus_name' => $waitingState->bus?->bus_name,
            'pickup_point_name' => $waitingState->pickupPoint?->pickup_point_name,
            'driver_responded_at' => optional($waitingState->driver_responded_at)?->toIso8601String(),
            'driver_responded_at_timestamp' => optional($waitingState->driver_responded_at)?->timestamp,
        ];
    }

    private function boardingPayload(?BoardingLog $boardingLog): ?array
    {
        if (!$boardingLog) {
            return null;
        }

        return [
            'id' => $boardingLog->id,
            'trip_id' => $boardingLog->trip_id,
            'boarding_status' => $boardingLog->boarding_status,
            'scan_source' => $boardingLog->scan_source,
            'boarded_at' => optional($boardingLog->boarded_at)?->toIso8601String(),
            'bus_name' => $boardingLog->bus?->bus_name,
            'route_name' => $boardingLog->route?->route_name,
            'pickup_point_name' => $boardingLog->pickupPoint?->pickup_point_name,
        ];
    }

    private function currentStatusLabel(
        ?StudentWaitingState $activeWaitingState,
        ?StudentWaitingState $latestClosedCannotWaitState,
        ?Trip $trackedTrip,
        ?BoardingLog $latestBoarding
    ): string {
        if ($activeWaitingState) {
            if ($activeWaitingState->action_type === 'im_here') {
                return 'At Pickup Point';
            }

            return $activeWaitingState->driver_response
                ? $this->driverResponseLabel($activeWaitingState->driver_response)
                : 'Waiting';
        }

        if ($latestClosedCannotWaitState) {
            return 'Driver cannot wait';
        }

        if ($this->isActiveTrackedTrip($trackedTrip)) {
            if ($latestBoarding && (int) $latestBoarding->trip_id === (int) $trackedTrip->id) {
                return 'Boarded';
            }

            return 'Bus Active';
        }

        if (
            $trackedTrip?->trip_status === 'ended'
            && $latestBoarding
            && (int) $latestBoarding->trip_id === (int) $trackedTrip->id
        ) {
            return 'Last Trip Boarded';
        }

        return 'No Active Trip';
    }

    private function statusMessage(
        ?Bus $assignedBus,
        ?Trip $trackedTrip,
        ?StudentWaitingState $activeWaitingState = null,
        ?StudentWaitingState $latestClosedCannotWaitState = null
    ): ?string {
        if ($activeWaitingState) {
            return $activeWaitingState->driver_response
                ? 'Your child has an active request with a driver response.'
                : 'Your child has an active request. Waiting for driver response.';
        }

        if ($latestClosedCannotWaitState) {
            return 'The latest child request was closed by the driver.';
        }

        if (!$assignedBus) {
            return 'No readable bus context is available yet for this linked student.';
        }

        if ($assignedBus->status !== 'available') {
            return 'Live tracking is unavailable because the tracked bus is currently not available for service.';
        }

        if (!$assignedBus->route_id) {
            return 'Live tracking is unavailable because no route is assigned to the tracked bus yet.';
        }

        return $this->isActiveTrackedTrip($trackedTrip)
            ? 'Child status is based on the current active trip.'
            : 'There is no active tracked trip right now.';
    }

    private function resolveParentTrackedBus(int $studentId, int $barangayId): ?Bus
    {
        $activeWaitingState = StudentWaitingState::with('bus.route')
            ->where('student_id', $studentId)
            ->where('barangay_id', $barangayId)
            ->where('is_active', true)
            ->latest('requested_at')
            ->first();

        if ($activeWaitingState?->bus) {
            return $activeWaitingState->bus;
        }

        $selectedBusId = Student::whereKey($studentId)->value('selected_bus_id');
        if ($selectedBusId) {
            return Bus::with('route')
                ->whereKey($selectedBusId)
                ->where('barangay_id', $barangayId)
                ->where('status', 'available')
                ->first();
        }

        $latestBoardingLog = BoardingLog::with('bus.route')
            ->where('student_id', $studentId)
            ->where('barangay_id', $barangayId)
            ->latest('boarded_at')
            ->first();

        if ($latestBoardingLog?->bus) {
            return $latestBoardingLog->bus;
        }

        return null;
    }

    private function driverResponseLabel(?string $driverResponse): string
    {
        return match ($driverResponse) {
            'wait_5_minutes' => 'Driver will wait 5 minutes',
            'wait_10_minutes' => 'Driver will wait 10 minutes',
            'cannot_wait' => 'Driver cannot wait',
            default => 'Waiting for driver response',
        };
    }

    private function isActiveTrackedTrip(?Trip $trip): bool
    {
        return $trip !== null
            && $trip->trip_status === 'active'
            && $trip->ended_at === null;
    }

    private function waitingStateBelongsToActiveTrip(?StudentWaitingState $waitingState, ?Trip $trip): bool
    {
        if (!$waitingState || !$this->isActiveTrackedTrip($trip)) {
            return false;
        }

        if (
            (int) $waitingState->barangay_id !== (int) $trip->barangay_id ||
            (int) $waitingState->bus_id !== (int) $trip->bus_id ||
            (int) $waitingState->route_model_id !== (int) $trip->route_model_id
        ) {
            return false;
        }

        if ($waitingState->requested_at && $trip->started_at) {
            return $waitingState->requested_at->greaterThanOrEqualTo($trip->started_at);
        }

        return true;
    }
}
