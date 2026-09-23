<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BoardingLog;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use App\Services\StudentWaitingStateLifecycleService;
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
                'can_submit_waiting_actions' => $isApproved,
                'selected_bus_has_active_trip' => false,
                'waiting_actions_message' => null,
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

        $waitingLifecycle = app(StudentWaitingStateLifecycleService::class);
        $waitingLifecycle->reconcileDueForStudent($student->id);

        $activeWaitingState = StudentWaitingState::with(['bus', 'pickupPoint'])
            ->withCount(['messages as unread_message_count' => fn ($query) => $query->where('sender_user_id', '!=', $user->id)->whereNull('read_at')])
            ->where('student_id', $student->id)
            ->where('is_active', true)
            ->latest('requested_at')
            ->first();

        $latestClosedCannotWaitState = StudentWaitingState::with(['bus', 'pickupPoint'])
            ->where('student_id', $student->id)
            ->where('is_active', false)
            ->latest('requested_at')
            ->latest('id')
            ->first();

        if ($latestClosedCannotWaitState?->driver_response !== 'cannot_wait') {
            $latestClosedCannotWaitState = null;
        }

        if ($activeWaitingState) {
            $latestClosedCannotWaitState = null;
        }

        $hasBoardedActiveTrip = BoardingLog::where('student_id', $student->id)
            ->where('boarding_status', 'boarded')
            ->whereHas('trip', function ($query) {
                $query->where('trip_status', 'active')
                    ->whereNull('ended_at');
            })
            ->exists();

        $selectedBusHasActiveTrip = $student->selected_bus_id !== null
            && Trip::where('barangay_id', $user->barangay_id)
                ->where('bus_id', $student->selected_bus_id)
                ->where('trip_status', 'active')
                ->whereNull('ended_at')
                ->exists();

        $payload['status']['current_status'] = $this->currentStatusLabel($activeWaitingState, $latestClosedCannotWaitState);
        $payload['status']['can_submit_waiting_actions'] = $selectedBusHasActiveTrip && !$hasBoardedActiveTrip;
        $payload['status']['selected_bus_has_active_trip'] = $selectedBusHasActiveTrip;
        $payload['status']['waiting_actions_message'] = !$selectedBusHasActiveTrip
            ? 'Wait Request and I\'m Here are available only while the selected Bus has an active trip.'
            : ($hasBoardedActiveTrip
                ? 'You have already boarded the active trip. Wait Request and I\'m Here will be available again after the trip ends.'
                : null);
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
            'driver_response_label' => $waitingState->action_type === 'im_here'
                ? 'At pickup point'
                : $this->driverResponseLabel($waitingState->driver_response),
            'requested_at' => optional($waitingState->requested_at)?->toIso8601String(),
            ...app(StudentWaitingStateLifecycleService::class)->payload($waitingState),
            'unread_message_count' => (int) ($waitingState->unread_message_count ?? 0),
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

}
