<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Bus;
use App\Models\PickupPoint;
use App\Models\RouteModel;
use App\Models\Student;
use App\Models\StudentWaitingState;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentWaitingStateController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user->role !== 'student') {
            abort(403, 'Unauthorized action.');
        }

        $student = Student::where('user_id', $user->id)->firstOrFail();

        if (!$student->is_approved || $student->status !== 'approved') {
            return redirect()
                ->route('student.dashboard')
                ->with('error', 'Only approved students can use wait request and I’m here actions.');
        }

        $validated = $request->validate([
            'bus_id' => 'required|exists:buses,id',
            'pickup_point_id' => 'required|exists:pickup_points,id',
            'action_type' => 'required|in:wait_request,im_here',
            'current_latitude' => 'required|numeric|between:-90,90',
            'current_longitude' => 'required|numeric|between:-180,180',
        ]);

        $bus = Bus::where('id', $validated['bus_id'])
            ->where('barangay_id', $user->barangay_id)
            ->where('status', 'available')
            ->firstOrFail();

        if (!$bus->route_id) {
            return redirect()
                ->route('student.dashboard', ['bus_id' => $bus->id])
                ->with('error', 'The selected bus does not yet have an assigned route.');
        }

        $route = RouteModel::where('id', $bus->route_id)
            ->where('barangay_id', $user->barangay_id)
            ->firstOrFail();

        $pickupPoint = PickupPoint::where('id', $validated['pickup_point_id'])
            ->where('barangay_id', $user->barangay_id)
            ->where('route_model_id', $route->id)
            ->firstOrFail();

        if (
            $pickupPoint->latitude === null ||
            $pickupPoint->longitude === null ||
            $pickupPoint->radius_meters === null
        ) {
            return redirect()
                ->route('student.dashboard', ['bus_id' => $bus->id])
                ->with('error', 'This pickup point does not yet have complete location settings.');
        }

        $distanceMeters = $this->calculateDistanceMeters(
            (float) $validated['current_latitude'],
            (float) $validated['current_longitude'],
            (float) $pickupPoint->latitude,
            (float) $pickupPoint->longitude
        );

        if ($distanceMeters > $pickupPoint->radius_meters) {
            return redirect()
                ->route('student.dashboard', ['bus_id' => $bus->id])
                ->with('error', 'You are outside the allowed pickup point radius for this action.');
        }

        $existingState = StudentWaitingState::where('student_id', $student->id)->first();

        if ($existingState) {
            $existingState->update([
                'barangay_id' => $user->barangay_id,
                'bus_id' => $bus->id,
                'route_model_id' => $route->id,
                'pickup_point_id' => $pickupPoint->id,
                'action_type' => $validated['action_type'],
                'driver_response' => null,
                'requested_at' => now(),
                'driver_responded_at' => null,
                'completed_at' => null,
                'is_active' => true,
            ]);
        } else {
            $existingState = StudentWaitingState::create([
                'barangay_id' => $user->barangay_id,
                'student_id' => $student->id,
                'bus_id' => $bus->id,
                'route_model_id' => $route->id,
                'pickup_point_id' => $pickupPoint->id,
                'action_type' => $validated['action_type'],
                'driver_response' => null,
                'requested_at' => now(),
                'driver_responded_at' => null,
                'completed_at' => null,
                'is_active' => true,
            ]);
        }

        AuditLog::create([
            'barangay_id' => $user->barangay_id,
            'student_id' => $student->id,
            'bus_id' => $bus->id,
            'route_model_id' => $route->id,
            'pickup_point_id' => $pickupPoint->id,
            'action_type' => $validated['action_type'],
            'description' => $validated['action_type'] === 'wait_request'
                ? 'Student submitted a wait request within pickup radius.'
                : 'Student marked presence at pickup point within pickup radius.',
            'logged_at' => now(),
        ]);

        $successMessage = $validated['action_type'] === 'wait_request'
            ? 'Wait request submitted successfully.'
            : 'Your “I’m here at a pickup point” status was submitted successfully.';

        return redirect()
            ->route('student.dashboard', ['bus_id' => $bus->id])
            ->with('success', $successMessage);
    }

    public function clear(): RedirectResponse
    {
        $user = Auth::user();

        if ($user->role !== 'student') {
            abort(403, 'Unauthorized action.');
        }

        $student = Student::where('user_id', $user->id)->firstOrFail();

        $waitingState = StudentWaitingState::where('student_id', $student->id)->first();
        $busId = $waitingState?->bus_id;

        if ($waitingState) {
            $waitingState->update([
                'is_active' => false,
                'completed_at' => now(),
            ]);

            AuditLog::create([
                'barangay_id' => $waitingState->barangay_id,
                'student_id' => $student->id,
                'bus_id' => $waitingState->bus_id,
                'route_model_id' => $waitingState->route_model_id,
                'pickup_point_id' => $waitingState->pickup_point_id,
                'action_type' => 'waiting_state_cleared',
                'description' => 'Student cleared the active waiting state.',
                'logged_at' => now(),
            ]);
        }

        if ($busId) {
            return redirect()
                ->route('student.dashboard', ['bus_id' => $busId])
                ->with('success', 'Your active waiting state was cleared successfully.');
        }

        return redirect()
            ->route('student.dashboard')
            ->with('success', 'Your active waiting state was cleared successfully.');
    }

    private function calculateDistanceMeters(
        float $lat1,
        float $lon1,
        float $lat2,
        float $lon2
    ): float {
        $earthRadius = 6371000;

        $latFrom = deg2rad($lat1);
        $lonFrom = deg2rad($lon1);
        $latTo = deg2rad($lat2);
        $lonTo = deg2rad($lon2);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(
            pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)
        ));

        return $earthRadius * $angle;
    }
}