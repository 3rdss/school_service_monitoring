<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileStudentWaitingStateStatusController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== 'student') {
            return response()->json([
                'message' => 'Only student accounts can access this mobile endpoint.',
            ], 403);
        }

        $student = Student::where('user_id', $user->id)->first();

        if (!$student) {
            return response()->json([
                'message' => 'Student profile not found.',
            ], 404);
        }

        $isApproved = $student->status === 'approved'
            && (bool) $student->is_approved
            && (bool) $user->is_approved;

        $payload = [
            'student' => [
                'id' => $student->id,
                'approval_status' => $student->status,
                'is_approved' => (bool) $student->is_approved,
            ],
            'status' => [
                'can_use_actions' => $isApproved,
                'current_status' => $isApproved ? 'No Active Request' : 'Approval Required',
                'status_message' => $isApproved
                    ? 'Student waiting-state status is available.'
                    : 'Your account is not approved yet. Waiting-state actions are unavailable.',
            ],
            'active_waiting_state' => null,
            'latest_closed_cannot_wait_state' => null,
        ];

        if (!$isApproved) {
            return response()->json($payload);
        }

        $activeWaitingState = StudentWaitingState::with(['bus', 'pickupPoint'])
            ->where('student_id', $student->id)
            ->where('is_active', true)
            ->latest('requested_at')
            ->first();

        $latestClosedCannotWaitState = StudentWaitingState::with(['bus', 'pickupPoint'])
            ->where('student_id', $student->id)
            ->where('driver_response', 'cannot_wait')
            ->where('is_active', false)
            ->latest('driver_responded_at')
            ->first();

        if (!$this->waitingStateBelongsToCurrentActiveTrip($latestClosedCannotWaitState)) {
            $latestClosedCannotWaitState = null;
        }

        $payload['status']['current_status'] = $this->currentStatusLabel($activeWaitingState, $latestClosedCannotWaitState);
        $payload['active_waiting_state'] = $this->activeWaitingStatePayload($activeWaitingState);
        $payload['latest_closed_cannot_wait_state'] = $this->closedCannotWaitPayload($latestClosedCannotWaitState);

        return response()->json($payload);
    }

    private function activeWaitingStatePayload(?StudentWaitingState $waitingState): ?array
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
            'driver_response_label' => $this->driverResponseLabel($waitingState->driver_response),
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

    private function currentStatusLabel(
        ?StudentWaitingState $activeWaitingState,
        ?StudentWaitingState $latestClosedCannotWaitState
    ): string {
        if ($activeWaitingState) {
            return $activeWaitingState->action_type === 'wait_request'
                ? 'Wait Request Active'
                : "I'm Here Active";
        }

        if ($latestClosedCannotWaitState) {
            return 'Driver Cannot Wait';
        }

        return 'No Active Request';
    }

    private function driverResponseLabel(?string $driverResponse): string
    {
        return match ($driverResponse) {
            'wait_5_minutes' => 'Wait 5 minutes',
            'wait_10_minutes' => 'Wait 10 minutes',
            'cannot_wait' => 'Cannot wait',
            default => 'No response yet',
        };
    }

    private function waitingStateBelongsToCurrentActiveTrip(?StudentWaitingState $waitingState): bool
    {
        if (!$waitingState) {
            return false;
        }

        $activeTrip = Trip::where('barangay_id', $waitingState->barangay_id)
            ->where('bus_id', $waitingState->bus_id)
            ->where('route_model_id', $waitingState->route_model_id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->latest('id')
            ->first();

        if (!$activeTrip) {
            return false;
        }

        if ($waitingState->requested_at && $activeTrip->started_at) {
            return $waitingState->requested_at->greaterThanOrEqualTo($activeTrip->started_at);
        }

        return true;
    }
}
