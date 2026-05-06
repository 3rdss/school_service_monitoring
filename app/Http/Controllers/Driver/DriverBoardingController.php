<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BoardingLog;
use App\Models\Driver;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DriverBoardingController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user->role !== 'driver') {
            abort(403, 'Unauthorized action.');
        }

        $driver = Driver::with('bus')
            ->where('user_id', $user->id)
            ->firstOrFail();

        if (!$driver->bus_id || !$driver->bus) {
            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'No bus is assigned to your account.');
        }

        $validated = $request->validate([
            'student_id_number' => ['required', 'digits:9'],
        ], [
            'student_id_number.digits' => 'Student ID number must be exactly 9 digits.',
        ]);

        $student = Student::where('student_id_number', $validated['student_id_number'])
            ->where('barangay_id', $driver->barangay_id)
            ->where('status', 'approved')
            ->where('is_approved', true)
            ->first();

        if (!$student) {
            return redirect()
                ->route('driver.dashboard')
                ->with('error', 'No approved student was found with that Student ID Number in your barangay.');
        }

        $existingWaitingState = StudentWaitingState::where('student_id', $student->id)
            ->where('bus_id', $driver->bus_id)
            ->where('is_active', true)
            ->first();

        $pickupPointId = $existingWaitingState?->pickup_point_id;
        $routeModelId = $driver->bus->route_id;

        $activeTrip = Trip::where('driver_id', $driver->id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->first();

        if ($activeTrip) {
            $alreadyBoarded = BoardingLog::where('student_id', $student->id)
                ->where('trip_id', $activeTrip->id)
                ->where('boarding_status', 'boarded')
                ->exists();

            if ($alreadyBoarded) {
                return redirect()
                    ->route('driver.dashboard')
                    ->with('error', 'Student already boarded for this trip.');
            }
        }

        $boardingLog = BoardingLog::create([
            'barangay_id' => $driver->barangay_id,
            'student_id' => $student->id,
            'driver_id' => $driver->id,
            'bus_id' => $driver->bus_id,
            'trip_id' => $activeTrip?->id,
            'route_model_id' => $routeModelId,
            'pickup_point_id' => $pickupPointId,
            'boarded_at' => now(),
            'boarding_status' => 'boarded',
            'scan_source' => 'manual',
        ]);

        AuditLog::create([
            'barangay_id' => $driver->barangay_id,
            'student_id' => $student->id,
            'driver_id' => $driver->id,
            'bus_id' => $driver->bus_id,
            'route_model_id' => $routeModelId,
            'pickup_point_id' => $pickupPointId,
            'trip_id' => $activeTrip?->id,
            'boarding_log_id' => $boardingLog->id,
            'action_type' => 'manual_boarding_logged',
            'description' => 'Student ' . $student->full_name . ' boarded '
                . $driver->bus->bus_name . ' after manual validation by Driver '
                . $driver->full_name . '.',
            'logged_at' => now(),
        ]);

        // Trigger 3: Notify parent about boarding confirmation
        $parents = \App\Models\ParentModel::where('student_id_number', $student->student_id_number)
            ->where('barangay_id', $student->barangay_id)
            ->where('is_approved', true)
            ->where('status', 'approved')
            ->get();

        $busName = $driver->bus?->bus_name ?? 'the bus';

        foreach ($parents as $parentModel) {
            if ($parentModel->user_id) {
                try {
                    app(\App\Services\FcmService::class)->sendToUser(
                        $parentModel->user_id,
                        'Boarding Confirmation',
                        "Your child, {$student->full_name}, has boarded {$busName}.",
                        [
                            'type' => 'boarding_confirmation',
                            'boarding_log_id' => (string) $boardingLog->id,
                            'student_id' => (string) $student->id,
                            'click_action' => '/parent/dashboard'
                        ]
                    );
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error("[FCM Trigger] Failed to notify parent: " . $e->getMessage());
                }
            }
        }

        if ($existingWaitingState) {
            $existingWaitingState->update([
                'is_active' => false,
                'completed_at' => now(),
            ]);
        }

        return redirect()
            ->route('driver.dashboard')
            ->with('success', 'Boarding logged successfully.');
    }
}
