<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Bus;
use App\Models\PickupPoint;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\StudentWaitingState;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StudentDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();

        $student = Student::where('user_id', $user->id)->first();

        $availableBuses = collect();
        $selectedBus = null;
        $pickupPoints = collect();
        $pickupPointsForMap = [];
        $activeWaitingState = null;
        $latestClosedCannotWaitState = null;
        $announcements = collect();
        $visibleSchedules = collect();

        if ($student && $student->status === 'approved') {
            $availableBuses = Bus::with('route')
                ->where('barangay_id', $user->barangay_id)
                ->where('status', 'available')
                ->orderBy('bus_name')
                ->get();

            $selectedBusId = $request->query('bus_id');

            if ($selectedBusId) {
                $selectedBus = Bus::with('route')
                    ->where('barangay_id', $user->barangay_id)
                    ->where('status', 'available')
                    ->where('id', $selectedBusId)
                    ->first();

                if ($selectedBus && $selectedBus->route_id) {
                    $pickupPoints = PickupPoint::where('barangay_id', $user->barangay_id)
                        ->where('route_model_id', $selectedBus->route_id)
                        ->orderBy('pickup_point_name')
                        ->get();

                    $pickupPointsForMap = $pickupPoints->map(function ($pickupPoint) {
                        return [
                            'id' => $pickupPoint->id,
                            'name' => $pickupPoint->pickup_point_name,
                            'latitude' => $pickupPoint->latitude,
                            'longitude' => $pickupPoint->longitude,
                            'radius_meters' => $pickupPoint->radius_meters,
                        ];
                    })->values()->toArray();
                }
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

            $announcements = Announcement::where('barangay_id', $user->barangay_id)
                ->where('is_active', true)
                ->latest('published_at')
                ->latest('id')
                ->get();

            $visibleSchedules = Schedule::with('route')
                ->where('barangay_id', $user->barangay_id)
                ->orderBy('departure_time')
                ->get();
        }

        return view('student.dashboard', compact(
            'student',
            'availableBuses',
            'selectedBus',
            'pickupPoints',
            'pickupPointsForMap',
            'activeWaitingState',
            'latestClosedCannotWaitState',
            'announcements',
            'visibleSchedules'
        ));
    }
}