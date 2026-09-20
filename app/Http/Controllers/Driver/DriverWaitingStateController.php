<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Driver;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use App\Services\NotificationEventService;
use App\Services\StudentWaitingStateLifecycleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DriverWaitingStateController extends Controller
{
    public function respond(Request $request, StudentWaitingState $studentWaitingState): JsonResponse|RedirectResponse
    {
        $user = Auth::user();

        if ($user->role !== 'driver') {
            abort(403, 'Unauthorized action.');
        }

        $driver = Driver::where('user_id', $user->id)->firstOrFail();
        $activeTrip = $this->activeTripForDriver($driver);
        $operationalBusId = $activeTrip?->bus_id ?? $driver->bus_id;

        if (!$operationalBusId) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No bus is assigned to your account.',
                ], 422);
            }

            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'No bus is assigned to your account.');
        }

        if ($studentWaitingState->bus_id !== $operationalBusId
            || $studentWaitingState->barangay_id !== $driver->barangay_id
            || ($studentWaitingState->trip_id !== null && $studentWaitingState->trip_id !== $activeTrip?->id)
            || ($studentWaitingState->driver_id !== null && $studentWaitingState->driver_id !== $driver->id)) {
            abort(403, 'Unauthorized action.');
        }

        if ($studentWaitingState->action_type !== 'wait_request') {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Driver responses are only allowed for wait requests.',
                ], 422);
            }

            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'Driver responses are only allowed for wait requests.');
        }

        $validated = $request->validate([
            'driver_response' => 'required|in:wait_5_minutes,wait_10_minutes,cannot_wait',
        ]);

        $isSameCompletedResponse = !$studentWaitingState->is_active
            && $studentWaitingState->driver_response === $validated['driver_response']
            && $studentWaitingState->completed_at !== null;

        if (!$studentWaitingState->is_active && !$isSameCompletedResponse) {
            abort(403, 'Unauthorized action.');
        }

        $responseResult = DB::transaction(function () use (
            $studentWaitingState,
            $operationalBusId,
            $validated,
            $driver,
            $activeTrip
        ): string {
            $lockedState = StudentWaitingState::with(['student', 'bus'])
                ->whereKey($studentWaitingState->id)
                ->lockForUpdate()
                ->firstOrFail();

            app(StudentWaitingStateLifecycleService::class)->reconcileExpiry($lockedState);

            $sameCompletedResponse = !$lockedState->is_active
                && $lockedState->action_type === 'wait_request'
                && $lockedState->driver_response === $validated['driver_response'];

            if ($sameCompletedResponse) {
                return 'unchanged';
            }

            if ($lockedState->bus_id !== $operationalBusId
                || $lockedState->barangay_id !== $driver->barangay_id
                || ($lockedState->trip_id !== null && $lockedState->trip_id !== $activeTrip?->id)
                || ($lockedState->driver_id !== null && $lockedState->driver_id !== $driver->id)
                || !$lockedState->is_active) {
                return 'unauthorized';
            }

            if ($lockedState->action_type !== 'wait_request') {
                return 'invalid_action';
            }

            $responseAlreadyRecordedForCurrentRequest = $lockedState->driver_responded_at !== null
                && ($lockedState->requested_at === null
                    || $lockedState->driver_responded_at->greaterThanOrEqualTo($lockedState->requested_at));

            if ($lockedState->driver_response === $validated['driver_response']
                && $responseAlreadyRecordedForCurrentRequest) {
                return 'unchanged';
            }

            app(StudentWaitingStateLifecycleService::class)->applyTimedResponse(
                $lockedState,
                $validated['driver_response'],
                now()
            );

            $studentLabel = $lockedState->student?->full_name
                ? 'Student ' . $lockedState->student->full_name
                : 'the student';
            $busLabel = $lockedState->bus?->bus_name ?: 'the assigned bus';
            $responseLabel = match ($validated['driver_response']) {
                'wait_5_minutes' => 'wait 5 minutes',
                'wait_10_minutes' => 'wait 10 minutes',
                'cannot_wait' => 'cannot wait',
            };

            AuditLog::create([
                'barangay_id' => $lockedState->barangay_id,
                'student_id' => $lockedState->student_id,
                'driver_id' => $driver->id,
                'bus_id' => $lockedState->bus_id,
                'route_model_id' => $lockedState->route_model_id,
                'pickup_point_id' => $lockedState->pickup_point_id,
                'action_type' => 'driver_wait_response',
                'description' => 'Driver ' . $driver->full_name . ' responded to '
                    . $studentLabel . '\'s wait request for ' . $busLabel . ': '
                    . $responseLabel . '.',
                'logged_at' => now(),
            ]);

            if ($validated['driver_response'] === 'cannot_wait') {
                AuditLog::create([
                    'barangay_id' => $lockedState->barangay_id,
                    'student_id' => $lockedState->student_id,
                    'driver_id' => $driver->id,
                    'bus_id' => $lockedState->bus_id,
                    'route_model_id' => $lockedState->route_model_id,
                    'pickup_point_id' => $lockedState->pickup_point_id,
                    'action_type' => 'waiting_state_auto_closed_cannot_wait',
                    'description' => $studentLabel . '\'s wait request for ' . $busLabel
                        . ' was closed because Driver ' . $driver->full_name . ' cannot wait.',
                    'logged_at' => now(),
                ]);
            }

            return 'changed';
        }, 3);

        if ($responseResult === 'unauthorized') {
            abort(403, 'Unauthorized action.');
        }

        if ($responseResult === 'invalid_action') {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Driver responses are only allowed for wait requests.',
                ], 422);
            }

            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'Driver responses are only allowed for wait requests.');
        }

        $studentWaitingState->refresh()->loadMissing(['student', 'bus']);

        // Trigger 2: Notify the student about driver response.
        $studentWaitingState->loadMissing('student');
        $studentUserId = $studentWaitingState->student->user_id ?? null;

        $title = match ($validated['driver_response']) {
            'wait_5_minutes' => 'Driver will wait 5 minutes',
            'wait_10_minutes' => 'Driver will wait 10 minutes',
            'cannot_wait' => 'Driver cannot wait',
        };
        $studentBody = "Driver {$driver->full_name} responded: " .
            str_replace('_', ' ', $validated['driver_response']) . ".";

        if ($studentUserId && $responseResult === 'changed') {
            $this->sendDriverResponseNotification(
                userId: (int) $studentUserId,
                title: $title,
                body: $studentBody,
                studentWaitingState: $studentWaitingState,
                driverResponse: $validated['driver_response'],
                clickAction: '/student/dashboard',
                recipientRole: 'student',
            );
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $validated['driver_response'] === 'cannot_wait'
                    ? 'Driver response submitted. The wait request was automatically closed because you selected Cannot wait.'
                    : 'Driver response submitted successfully.',
                'data' => [
                    'waiting_state_id' => $studentWaitingState->id,
                    'driver_response' => $studentWaitingState->driver_response,
                    'is_active' => (bool) $studentWaitingState->is_active,
                    'action_type' => $studentWaitingState->action_type,
                    ...app(StudentWaitingStateLifecycleService::class)->payload($studentWaitingState),
                ],
            ]);
        }

        if ($validated['driver_response'] === 'cannot_wait') {
            return redirect()
                ->route('driver.dashboard')
                ->with('success', 'Driver response submitted. The wait request was automatically closed because you selected Cannot wait.');
        }

        return redirect()
            ->route('driver.dashboard')
            ->with('success', 'Driver response submitted successfully.');
    }

    public function markDone(Request $request, StudentWaitingState $studentWaitingState): JsonResponse|RedirectResponse
    {
        $user = Auth::user();

        if ($user->role !== 'driver') {
            abort(403, 'Unauthorized action.');
        }

        $driver = Driver::where('user_id', $user->id)->firstOrFail();
        $activeTrip = $this->activeTripForDriver($driver);
        $operationalBusId = $activeTrip?->bus_id ?? $driver->bus_id;

        if (!$operationalBusId) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No bus is assigned to your account.',
                ], 422);
            }

            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'No bus is assigned to your account.');
        }

        if ($studentWaitingState->bus_id !== $operationalBusId
            || $studentWaitingState->barangay_id !== $driver->barangay_id
            || ($studentWaitingState->trip_id !== null && $studentWaitingState->trip_id !== $activeTrip?->id)
            || ($studentWaitingState->driver_id !== null && $studentWaitingState->driver_id !== $driver->id)) {
            abort(403, 'Unauthorized action.');
        }

        $doneResult = DB::transaction(function () use ($studentWaitingState, $operationalBusId, $driver, $activeTrip): string {
            $lockedState = StudentWaitingState::with(['student', 'bus'])
                ->whereKey($studentWaitingState->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$lockedState->is_active && $lockedState->completed_at !== null) {
                return 'unchanged';
            }

            if ($lockedState->bus_id !== $operationalBusId
                || $lockedState->barangay_id !== $driver->barangay_id
                || ($lockedState->trip_id !== null && $lockedState->trip_id !== $activeTrip?->id)
                || ($lockedState->driver_id !== null && $lockedState->driver_id !== $driver->id)
                || !$lockedState->is_active) {
                return 'unauthorized';
            }

            app(StudentWaitingStateLifecycleService::class)->close(
                $lockedState,
                StudentWaitingStateLifecycleService::STATUS_COMPLETED
            );

            $studentLabel = $lockedState->student?->full_name
                ? 'Student ' . $lockedState->student->full_name
                : 'the student';
            $busLabel = $lockedState->bus?->bus_name ?: 'the assigned bus';

            AuditLog::create([
                'barangay_id' => $lockedState->barangay_id,
                'student_id' => $lockedState->student_id,
                'driver_id' => $driver->id,
                'bus_id' => $lockedState->bus_id,
                'route_model_id' => $lockedState->route_model_id,
                'pickup_point_id' => $lockedState->pickup_point_id,
                'action_type' => 'waiting_state_done',
                'description' => 'Driver ' . $driver->full_name . ' marked '
                    . $studentLabel . '\'s waiting state done for ' . $busLabel . '.',
                'logged_at' => now(),
            ]);

            return 'changed';
        }, 3);

        if ($doneResult === 'unauthorized') {
            abort(403, 'Unauthorized action.');
        }

        $studentWaitingState->refresh()->loadMissing(['student', 'bus']);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Waiting state marked as done successfully.',
                'data' => [
                    'waiting_state_id' => $studentWaitingState->id,
                    'is_active' => false,
                ],
            ]);
        }

        return redirect()
            ->route('driver.dashboard')
            ->with('success', 'Waiting state marked as done successfully.');
    }

    private function sendDriverResponseNotification(
        int $userId,
        string $title,
        string $body,
        StudentWaitingState $studentWaitingState,
        string $driverResponse,
        string $clickAction,
        string $recipientRole,
    ): void {
        try {
            app(NotificationEventService::class)->sendOnce(
                barangayId: (int) $studentWaitingState->barangay_id,
                userId: $userId,
                type: NotificationEventService::TYPE_DRIVER_RESPONSE,
                title: $title,
                body: $body,
                data: [
                    'type' => NotificationEventService::TYPE_DRIVER_RESPONSE,
                    'waiting_state_id' => (string) $studentWaitingState->id,
                    'student_id' => (string) $studentWaitingState->student_id,
                    'driver_response' => $driverResponse,
                    'responded_at' => $studentWaitingState->driver_responded_at?->toIso8601String() ?? now()->toIso8601String(),
                    'click_action' => $clickAction,
                ],
                pickupPointId: $studentWaitingState->pickup_point_id,
                studentId: $studentWaitingState->student_id,
            );
        } catch (\Exception $e) {
            Log::error("[FCM Trigger] Failed to notify {$recipientRole} about driver response: " . $e->getMessage(), [
                'waiting_state_id' => $studentWaitingState->id,
                'user_id' => $userId,
            ]);
        }
    }

    private function activeTripForDriver(Driver $driver): ?Trip
    {
        return Trip::where('driver_id', $driver->id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->latest('id')
            ->first();
    }
}
