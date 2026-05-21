<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use App\Models\PickupPoint;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileStudentRouteDetailController extends Controller
{
    public function show(Request $request, Bus $bus): JsonResponse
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

        if (!$isApproved) {
            return response()->json([
                'message' => 'Your account is not approved yet. Route details are unavailable.',
            ], 403);
        }

        if ((int) $bus->barangay_id !== (int) $user->barangay_id) {
            return response()->json([
                'message' => 'Selected bus was not found.',
            ], 404);
        }

        if ($bus->status !== 'available') {
            return response()->json([
                'message' => 'Selected bus is not available for student selection.',
            ], 422);
        }

        $bus->load('route');

        if (!$bus->route) {
            return response()->json([
                'message' => 'Selected bus does not have an assigned route yet.',
            ], 422);
        }

        $pickupPoints = PickupPoint::where('barangay_id', $user->barangay_id)
            ->where('route_model_id', $bus->route->id)
            ->orderBy('stop_order')
            ->orderBy('pickup_point_name')
            ->get();

        return response()->json([
            'bus' => $this->busPayload($bus),
            'route' => $this->routePayload($bus->route),
            'pickup_points' => $pickupPoints
                ->map(fn (PickupPoint $pickupPoint): array => $this->pickupPointPayload($pickupPoint))
                ->values()
                ->all(),
        ]);
    }

    private function busPayload(Bus $bus): array
    {
        return [
            'id' => $bus->id,
            'bus_name' => $bus->bus_name,
            'plate_number' => $bus->plate_number,
            'status' => $bus->status,
            'capacity' => $bus->capacity,
        ];
    }

    private function routePayload($route): array
    {
        return [
            'id' => $route->id,
            'route_name' => $route->route_name,
            'route_description' => $route->route_description,
            'start_latitude' => $route->start_latitude !== null ? (float) $route->start_latitude : null,
            'start_longitude' => $route->start_longitude !== null ? (float) $route->start_longitude : null,
            'end_latitude' => $route->end_latitude !== null ? (float) $route->end_latitude : null,
            'end_longitude' => $route->end_longitude !== null ? (float) $route->end_longitude : null,
            'route_polyline' => $route->route_polyline,
            'route_path_status' => $route->routePathStatus(),
            'has_complete_coordinates' => $route->hasCompleteCoordinates(),
            'has_saved_route_polyline' => $route->hasSavedRoutePolyline(),
        ];
    }

    private function pickupPointPayload(PickupPoint $pickupPoint): array
    {
        return [
            'id' => $pickupPoint->id,
            'stop_order' => $pickupPoint->stop_order,
            'pickup_point_name' => $pickupPoint->pickup_point_name,
            'pickup_point_description' => $pickupPoint->pickup_point_description,
            'latitude' => $pickupPoint->latitude !== null ? (float) $pickupPoint->latitude : null,
            'longitude' => $pickupPoint->longitude !== null ? (float) $pickupPoint->longitude : null,
            'radius_meters' => $pickupPoint->radius_meters !== null ? (int) $pickupPoint->radius_meters : null,
            'distance_from_previous_meters' => $pickupPoint->distance_from_previous_meters !== null
                ? (int) $pickupPoint->distance_from_previous_meters
                : null,
            'duration_from_previous_seconds' => $pickupPoint->duration_from_previous_seconds !== null
                ? (int) $pickupPoint->duration_from_previous_seconds
                : null,
        ];
    }
}
