<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Driver;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use App\Services\NotificationEventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        if ($studentWaitingState->bus_id !== $operationalBusId || !$studentWaitingState->is_active) {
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

        $updateData = [
            'driver_response' => $validated['driver_response'],
            'driver_responded_at' => now(),
        ];

        if ($validated['driver_response'] === 'cannot_wait') {
            $updateData['is_active'] = false;
            $updateData['completed_at'] = now();
        }

        $studentWaitingState->update($updateData);
        $studentWaitingState->loadMissing(['student', 'bus']);

        $studentLabel = $studentWaitingState->student?->full_name
            ? 'Student ' . $studentWaitingState->student->full_name
            : 'the student';
        $busLabel = $studentWaitingState->bus?->bus_name ?: 'the assigned bus';
        $responseLabel = match ($validated['driver_response']) {
            'wait_5_minutes' => 'wait 5 minutes',
            'wait_10_minutes' => 'wait 10 minutes',
            'cannot_wait' => 'cannot wait',
        };

        AuditLog::create([
            'barangay_id' => $studentWaitingState->barangay_id,
            'student_id' => $studentWaitingState->student_id,
            'driver_id' => $driver->id,
            'bus_id' => $studentWaitingState->bus_id,
            'route_model_id' => $studentWaitingState->route_model_id,
            'pickup_point_id' => $studentWaitingState->pickup_point_id,
            'action_type' => 'driver_wait_response',
            'description' => 'Driver ' . $driver->full_name . ' responded to '
                . $studentLabel . '\'s wait request for ' . $busLabel . ': '
                . $responseLabel . '.',
            'logged_at' => now(),
        ]);

        if ($validated['driver_response'] === 'cannot_wait') {
            AuditLog::create([
                'barangay_id' => $studentWaitingState->barangay_id,
                'student_id' => $studentWaitingState->student_id,
                'driver_id' => $driver->id,
                'bus_id' => $studentWaitingState->bus_id,
                'route_model_id' => $studentWaitingState->route_model_id,
                'pickup_point_id' => $studentWaitingState->pickup_point_id,
                'action_type' => 'waiting_state_auto_closed_cannot_wait',
                'description' => $studentLabel . '\'s wait request for ' . $busLabel
                    . ' was closed because Driver ' . $driver->full_name . ' cannot wait.',
                'logged_at' => now(),
            ]);
        }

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

        if ($studentUserId) {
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

        if ($studentWaitingState->bus_id !== $operationalBusId || !$studentWaitingState->is_active) {
            abort(403, 'Unauthorized action.');
        }

        $studentWaitingState->update([
            'is_active' => false,
            'completed_at' => now(),
        ]);
        $studentWaitingState->loadMissing(['student', 'bus']);

        $studentLabel = $studentWaitingState->student?->full_name
            ? 'Student ' . $studentWaitingState->student->full_name
            : 'the student';
        $busLabel = $studentWaitingState->bus?->bus_name ?: 'the assigned bus';

        AuditLog::create([
            'barangay_id' => $studentWaitingState->barangay_id,
            'student_id' => $studentWaitingState->student_id,
            'driver_id' => $driver->id,
            'bus_id' => $studentWaitingState->bus_id,
            'route_model_id' => $studentWaitingState->route_model_id,
            'pickup_point_id' => $studentWaitingState->pickup_point_id,
            'action_type' => 'waiting_state_done',
            'description' => 'Driver ' . $driver->full_name . ' marked '
                . $studentLabel . '\'s waiting state done for ' . $busLabel . '.',
            'logged_at' => now(),
        ]);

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
