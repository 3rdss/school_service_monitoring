<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PickupPoint;
use App\Models\RouteModel;
use App\Services\Maps\GoogleRoutesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class RouteManagementController extends Controller
{
    public function index(): View
    {
        $admin = Auth::user();

        $routes = RouteModel::where('barangay_id', $admin->barangay_id)
            ->orderByDesc('id')
            ->get();

        $deletedRoutes = RouteModel::onlyTrashed()
            ->where('barangay_id', $admin->barangay_id)
            ->orderByDesc('id')
            ->get();

        return view('admin.routes.index', compact('routes', 'deletedRoutes'));
    }

    public function create(): View
    {
        return view('admin.routes.create');
    }

    public function store(Request $request, GoogleRoutesService $googleRoutesService): RedirectResponse
    {
        $admin = Auth::user();

        $validated = $request->validate([
            'route_name' => 'required|string|max:255',
            'route_description' => 'nullable|string|max:2000',
            'start_latitude' => 'nullable|numeric|between:-90,90',
            'start_longitude' => 'nullable|numeric|between:-180,180',
            'end_latitude' => 'nullable|numeric|between:-90,90',
            'end_longitude' => 'nullable|numeric|between:-180,180',
        ]);

        $route = RouteModel::create([
            'barangay_id' => $admin->barangay_id,
            'route_name' => $validated['route_name'],
            'route_description' => $validated['route_description'] ?? null,
            'start_latitude' => $validated['start_latitude'] ?? null,
            'start_longitude' => $validated['start_longitude'] ?? null,
            'end_latitude' => $validated['end_latitude'] ?? null,
            'end_longitude' => $validated['end_longitude'] ?? null,
        ]);

        $this->refreshRouteData($route, $googleRoutesService);

        return redirect()
            ->route('admin.routes.index')
            ->with('success', 'Route created successfully.');
    }

    public function edit(RouteModel $route): View
    {
        $admin = Auth::user();

        if ($route->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        // Load pickup points to show as markers and radius rings on the map
        $pickupPoints = PickupPoint::where('route_model_id', $route->id)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderBy('stop_order')
            ->get(['latitude', 'longitude', 'pickup_point_name', 'radius_meters']);

        return view('admin.routes.edit', compact('route', 'pickupPoints'));
    }

    public function update(Request $request, RouteModel $route, GoogleRoutesService $googleRoutesService): RedirectResponse
    {
        $admin = Auth::user();

        if ($route->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'route_name' => 'required|string|max:255',
            'route_description' => 'nullable|string|max:2000',
            'start_latitude' => 'nullable|numeric|between:-90,90',
            'start_longitude' => 'nullable|numeric|between:-180,180',
            'end_latitude' => 'nullable|numeric|between:-90,90',
            'end_longitude' => 'nullable|numeric|between:-180,180',
        ]);

        $route->update([
            'route_name' => $validated['route_name'],
            'route_description' => $validated['route_description'] ?? null,
            'start_latitude' => $validated['start_latitude'] ?? null,
            'start_longitude' => $validated['start_longitude'] ?? null,
            'end_latitude' => $validated['end_latitude'] ?? null,
            'end_longitude' => $validated['end_longitude'] ?? null,
        ]);

        $this->refreshRouteData($route, $googleRoutesService);

        return redirect()
            ->route('admin.routes.index')
            ->with('success', 'Route updated successfully.');
    }

    public function destroy(RouteModel $route): RedirectResponse
    {
        $admin = Auth::user();

        if ($route->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $route->delete();

        return redirect()
            ->route('admin.routes.index')
            ->with('success', 'Route archived successfully.');
    }

    public function restore(int $routeId): RedirectResponse
    {
        $admin = Auth::user();

        $route = RouteModel::onlyTrashed()->findOrFail($routeId);

        if ($route->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $route->restore();

        return redirect()
            ->route('admin.routes.index')
            ->with('success', 'Route restored successfully.');
    }

    public function forceDelete(int $routeId): RedirectResponse
    {
        $admin = Auth::user();

        $route = RouteModel::onlyTrashed()->findOrFail($routeId);

        if ($route->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $route->forceDelete();

        return redirect()
            ->route('admin.routes.index')
            ->with('success', 'Route permanently deleted successfully.');
    }

    private function refreshRouteData(RouteModel $route, GoogleRoutesService $googleRoutesService): void
    {
        if (!$route->hasCompleteCoordinates()) {
            $route->update(['route_polyline' => null]);
            PickupPoint::where('route_model_id', $route->id)->update([
                'distance_from_previous_meters' => null,
                'duration_from_previous_seconds' => null,
            ]);
            return;
        }

        try {
            $pickupPoints = PickupPoint::where('route_model_id', $route->id)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->orderBy('stop_order')
                ->orderBy('pickup_point_name')
                ->get();

            $intermediateWaypoints = $pickupPoints->map(function (PickupPoint $pickupPoint) {
                return [
                    'latitude' => (float) $pickupPoint->latitude,
                    'longitude' => (float) $pickupPoint->longitude,
                ];
            })->values()->toArray();

            $routeData = $googleRoutesService->computeRouteData(
                (float) $route->start_latitude,
                (float) $route->start_longitude,
                (float) $route->end_latitude,
                (float) $route->end_longitude,
                $intermediateWaypoints
            );

            $route->update([
                'route_polyline' => $routeData['polyline'],
            ]);

            // Save legs to pickup points
            $legs = $routeData['legs'];
            foreach ($pickupPoints as $index => $pickupPoint) {
                if (isset($legs[$index])) {
                    $pickupPoint->update([
                        'distance_from_previous_meters' => data_get($legs[$index], 'distanceMeters'),
                        'duration_from_previous_seconds' => (int) filter_var(data_get($legs[$index], 'duration'), FILTER_SANITIZE_NUMBER_INT),
                    ]);
                }
            }
        } catch (\Throwable $exception) {
            Log::warning('Unable to refresh route data from Google Routes API.', [
                'route_id' => $route->id,
                'message' => $exception->getMessage(),
            ]);

            $route->update(['route_polyline' => null]);
        }
    }
}
