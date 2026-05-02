<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\BoardingLog;
use App\Models\Bus;
use App\Models\ParentModel;
use App\Models\PickupPoint;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ParentDashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $parent = ParentModel::where('user_id', $user->id)->first();
        $announcements = collect();

        $linkedStudent = null;
        $assignedBus = null;
        $pickupPoints = collect();
        $pickupPointsForMap = [];
        $canUseParentTracking = false;
        $parentTrackingMessage = null;
        $routeStartLat = null;
        $routeStartLng = null;
        $routeEndLat = null;
        $routeEndLng = null;

        $activeWaitingState = null;
        $lastBoardingStop = null;
        $trackedTrip = null;

        if ($parent && $parent->status === 'approved') {
            $announcements = Announcement::where('barangay_id', $user->barangay_id)
                ->where('is_active', true)
                ->latest('published_at')
                ->latest('id')
                ->get();

            $studentRecord = Student::where('student_id_number', $parent->student_id_number)
                ->where('barangay_id', $user->barangay_id)
                ->first();

            if (!$studentRecord) {
                $parentTrackingMessage = 'No linked student record was found for this parent account.';
            } elseif ($studentRecord->status !== 'approved' || !$studentRecord->is_approved) {
                $linkedStudent = $studentRecord;
                $parentTrackingMessage = 'Linked student found, but student approval is still required before live tracking becomes available.';
            } else {
                $linkedStudent = $studentRecord;

                $assignedBus = $this->resolveParentTrackedBus($studentRecord->id, $user->barangay_id);

                $assignedBus?->loadMissing(['route', 'driver']);

                // Fetch context for ETA
                $activeWaitingState = StudentWaitingState::with('pickupPoint')
                    ->where('student_id', $linkedStudent->id)
                    ->where('is_active', true)
                    ->latest('requested_at')
                    ->first();

                $latestBoardLog = BoardingLog::with('pickupPoint')
                    ->where('student_id', $linkedStudent->id)
                    ->where('barangay_id', $user->barangay_id)
                    ->latest('boarded_at')
                    ->first();

                $lastBoardingStop = $latestBoardLog?->pickupPoint ? [
                    'id' => $latestBoardLog->pickupPoint->id,
                    'name' => $latestBoardLog->pickupPoint->pickup_point_name,
                    'latitude' => $latestBoardLog->pickupPoint->latitude,
                    'longitude' => $latestBoardLog->pickupPoint->longitude,
                    'boarded_at' => $latestBoardLog->boarded_at,
                    'trip_id' => $latestBoardLog->trip_id,
                ] : null;

                if ($assignedBus) {
                    $trackedTrip = Trip::with('driver')
                        ->where('barangay_id', $user->barangay_id)
                        ->where('bus_id', $assignedBus->id)
                        ->latest('id')
                        ->first();
                }

                if (!$assignedBus) {
                    $parentTrackingMessage = 'No readable bus context is available yet for this linked student.';
                } elseif ($assignedBus->status !== 'available') {
                    $parentTrackingMessage = 'Live tracking is unavailable because the tracked bus is currently not available for service.';
                } elseif (!$assignedBus->route_id || !$assignedBus->route) {
                    $parentTrackingMessage = 'Live tracking is unavailable because no route is assigned to the tracked bus yet.';
                } else {
                    $canUseParentTracking = true;

                    $routeStartLat = $assignedBus->route->start_latitude;
                    $routeStartLng = $assignedBus->route->start_longitude;
                    $routeEndLat = $assignedBus->route->end_latitude;
                    $routeEndLng = $assignedBus->route->end_longitude;

                    $pickupPoints = PickupPoint::where('barangay_id', $user->barangay_id)
                        ->where('route_model_id', $assignedBus->route_id)
                        ->orderBy('pickup_point_name')
                        ->get();

                    $pickupPointsForMap = $pickupPoints->map(function ($pickupPoint) {
                        return [
                            'id' => $pickupPoint->id,
                            'name' => $pickupPoint->pickup_point_name,
                            'latitude' => $pickupPoint->latitude,
                            'longitude' => $pickupPoint->longitude,
                            'radius_meters' => $pickupPoint->radius_meters,
                            'distance_from_previous_meters' => $pickupPoint->distance_from_previous_meters,
                            'duration_from_previous_seconds' => $pickupPoint->duration_from_previous_seconds,
                        ];
                    })->values()->toArray();
                }
            }
        }

        return view('parent.dashboard', compact(
            'parent',
            'announcements',
            'linkedStudent',
            'assignedBus',
            'pickupPoints',
            'pickupPointsForMap',
            'canUseParentTracking',
            'routeStartLat',
            'routeStartLng',
            'routeEndLat',
            'routeEndLng',
            'parentTrackingMessage',
            'activeWaitingState',
            'lastBoardingStop',
            'trackedTrip'
        ));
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

        $latestBoardingLog = BoardingLog::with('bus.route')
            ->where('student_id', $studentId)
            ->where('barangay_id', $barangayId)
            ->latest('boarded_at')
            ->first();

        if ($latestBoardingLog?->bus) {
            return $latestBoardingLog->bus;
        }

        return Bus::with('route')
            ->where('barangay_id', $barangayId)
            ->where('status', 'available')
            ->orderBy('bus_name')
            ->first();
    }
}
