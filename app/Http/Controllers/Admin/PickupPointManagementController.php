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

class PickupPointManagementController extends Controller
{
    public function index(): View
    {
        $admin = Auth::user();

        $pickupPoints = PickupPoint::with('route')
            ->where('barangay_id', $admin->barangay_id)
            ->orderBy('route_model_id')
            ->orderBy('stop_order')
            ->orderBy('pickup_point_name')
            ->get();

        $deletedPickupPoints = PickupPoint::onlyTrashed()
            ->with('route')
            ->where('barangay_id', $admin->barangay_id)
            ->orderByDesc('id')
            ->get();

        return view('admin.pickup-points.index', compact('pickupPoints', 'deletedPickupPoints'));
    }

    public function create(): View
    {
        $admin = Auth::user();

        $routes = RouteModel::where('barangay_id', $admin->barangay_id)
            ->orderBy('route_name')
            ->get(['id', 'route_name', 'start_latitude', 'start_longitude', 'end_latitude', 'end_longitude', 'route_polyline']);

        // Fetch all pickup points for the barangay to provide context when a route is selected
        $contextPickupPoints = PickupPoint::where('barangay_id', $admin->barangay_id)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get(['route_model_id', 'latitude', 'longitude', 'pickup_point_name', 'radius_meters']);

        return view('admin.pickup-points.create', compact('routes', 'contextPickupPoints'));
    }

    public function store(Request $request, GoogleRoutesService $googleRoutesService): RedirectResponse
    {
        $admin = Auth::user();

        $validated = $request->validate([
            'route_model_id' => 'required|exists:route_models,id',
            'stop_order' => 'required|integer|min:0|max:999',
            'pickup_point_name' => 'required|string|max:255',
            'pickup_point_description' => 'nullable|string|max:2000',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'radius_meters' => 'required|integer|min:1|max:3000', 
        ]);

        $route = RouteModel::where('id', $validated['route_model_id'])
            ->where('barangay_id', $admin->barangay_id)
            ->firstOrFail();

        if ($this->stopOrderExists($route->id, (int) $validated['stop_order'])) {
            return back()
                ->withErrors([
                    'stop_order' => 'This stop order is already used by another active pickup point on the selected route.',
                ])
                ->withInput();
        }

        PickupPoint::create([
            'barangay_id' => $admin->barangay_id,
            'route_model_id' => $route->id,
            'stop_order' => $validated['stop_order'],
            'pickup_point_name' => $validated['pickup_point_name'],
            'pickup_point_description' => $validated['pickup_point_description'] ?? null,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'radius_meters' => $validated['radius_meters'],
        ]);

        $routePathRefreshed = $this->refreshRoutePolyline($route, $googleRoutesService);

        return redirect()
            ->route('admin.pickup-points.index')
            ->with('success', $this->routePathMessage('Pickup point created successfully.', $routePathRefreshed));
    }

    public function edit(PickupPoint $pickupPoint): View
    {
        $admin = Auth::user();

        if ($pickupPoint->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $routes = RouteModel::where('barangay_id', $admin->barangay_id)
            ->orderBy('route_name')
            ->get(['id', 'route_name', 'start_latitude', 'start_longitude', 'end_latitude', 'end_longitude', 'route_polyline']);

        // Fetch all pickup points for the barangay to provide context markers/radii
        $contextPickupPoints = PickupPoint::where('barangay_id', $admin->barangay_id)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get(['id', 'route_model_id', 'latitude', 'longitude', 'pickup_point_name', 'radius_meters']);

        return view('admin.pickup-points.edit', compact('pickupPoint', 'routes', 'contextPickupPoints'));
    }

    public function update(Request $request, PickupPoint $pickupPoint, GoogleRoutesService $googleRoutesService): RedirectResponse
    {
        $admin = Auth::user();

        if ($pickupPoint->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'route_model_id' => 'required|exists:route_models,id',
            'stop_order' => 'required|integer|min:0|max:999',
            'pickup_point_name' => 'required|string|max:255',
            'pickup_point_description' => 'nullable|string|max:2000',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'radius_meters' => 'required|integer|min:1|max:3000',
        ]);

        $route = RouteModel::where('id', $validated['route_model_id'])
            ->where('barangay_id', $admin->barangay_id)
            ->firstOrFail();

        if ($this->stopOrderExists($route->id, (int) $validated['stop_order'], $pickupPoint->id)) {
            return back()
                ->withErrors([
                    'stop_order' => 'This stop order is already used by another active pickup point on the selected route.',
                ])
                ->withInput();
        }

        $oldRouteId = $pickupPoint->route_model_id;

        $pickupPoint->update([
            'route_model_id' => $route->id,
            'stop_order' => $validated['stop_order'],
            'pickup_point_name' => $validated['pickup_point_name'],
            'pickup_point_description' => $validated['pickup_point_description'] ?? null,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'radius_meters' => $validated['radius_meters'],
        ]);

        $routePathRefreshed = $this->refreshRoutePolyline($route, $googleRoutesService);

        if ($oldRouteId !== $route->id) {
            $oldRoute = RouteModel::where('id', $oldRouteId)
                ->where('barangay_id', $admin->barangay_id)
                ->first();

            if ($oldRoute) {
                $this->refreshRoutePolyline($oldRoute, $googleRoutesService);
            }
        }

        return redirect()
            ->route('admin.pickup-points.index')
            ->with('success', $this->routePathMessage('Pickup point updated successfully.', $routePathRefreshed));
    }

    public function destroy(PickupPoint $pickupPoint, GoogleRoutesService $googleRoutesService): RedirectResponse
    {
        $admin = Auth::user();

        if ($pickupPoint->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $route = $pickupPoint->route;

        $pickupPoint->delete();

        $routePathRefreshed = $route
            ? $this->refreshRoutePolyline($route, $googleRoutesService)
            : false;

        return redirect()
            ->route('admin.pickup-points.index')
            ->with('success', $this->routePathMessage('Pickup point archived successfully.', $routePathRefreshed));
    }

    public function restore(int $pickupPointId, GoogleRoutesService $googleRoutesService): RedirectResponse
    {
        $admin = Auth::user();

        $pickupPoint = PickupPoint::onlyTrashed()->findOrFail($pickupPointId);

        if ($pickupPoint->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        if ($this->stopOrderExists($pickupPoint->route_model_id, (int) $pickupPoint->stop_order, $pickupPoint->id)) {
            return redirect()
                ->route('admin.pickup-points.index')
                ->with('error', 'Pickup point cannot be restored because its stop order is already used by another active pickup point on the same route.');
        }

        $pickupPoint->restore();

        $routePathRefreshed = $pickupPoint->route
            ? $this->refreshRoutePolyline($pickupPoint->route, $googleRoutesService)
            : false;

        return redirect()
            ->route('admin.pickup-points.index')
            ->with('success', $this->routePathMessage('Pickup point restored successfully.', $routePathRefreshed));
    }

    public function forceDelete(int $pickupPointId, GoogleRoutesService $googleRoutesService): RedirectResponse
    {
        $admin = Auth::user();

        $pickupPoint = PickupPoint::onlyTrashed()->findOrFail($pickupPointId);

        if ($pickupPoint->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $route = RouteModel::where('id', $pickupPoint->route_model_id)
            ->where('barangay_id', $admin->barangay_id)
            ->first();

        $pickupPoint->forceDelete();

        $routePathRefreshed = $route
            ? $this->refreshRoutePolyline($route, $googleRoutesService)
            : false;

        return redirect()
            ->route('admin.pickup-points.index')
            ->with('success', $this->routePathMessage('Pickup point permanently deleted successfully.', $routePathRefreshed));
    }

    private function refreshRoutePolyline(RouteModel $route, GoogleRoutesService $googleRoutesService): bool
    {
        if (!$route->hasCompleteCoordinates()) {
            $route->update(['route_polyline' => null]);
            PickupPoint::where('route_model_id', $route->id)->update([
                'distance_from_previous_meters' => null,
                'duration_from_previous_seconds' => null,
            ]);

            return false;
        }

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

        try {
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
            // Google returns legs in order: 
            // Leg 0: Start -> WP 1
            // Leg 1: WP 1 -> WP 2
            // ...
            // Leg N: WP N -> End
            $legs = $routeData['legs'];
            foreach ($pickupPoints as $index => $pickupPoint) {
                if (isset($legs[$index])) {
                    $pickupPoint->update([
                        'distance_from_previous_meters' => data_get($legs[$index], 'distanceMeters'),
                        'duration_from_previous_seconds' => (int) filter_var(data_get($legs[$index], 'duration'), FILTER_SANITIZE_NUMBER_INT),
                    ]);
                }
            }

            return true;
        } catch (\Throwable $exception) {
            Log::warning('Unable to refresh route polyline after pickup point change.', [
                'route_id' => $route->id,
                'message' => $exception->getMessage(),
            ]);

            $route->update(['route_polyline' => null]);

            return false;
        }
    }

    private function routePathMessage(string $baseMessage, bool $routePathRefreshed): string
    {
        if ($routePathRefreshed) {
            return $baseMessage . ' Saved route path refreshed with ordered pickup stops.';
        }

        return $baseMessage . ' Saved route path was not refreshed; straight-line fallback remains available.';
    }

    private function stopOrderExists(int $routeId, int $stopOrder, ?int $ignorePickupPointId = null): bool
    {
        return PickupPoint::where('route_model_id', $routeId)
            ->where('stop_order', $stopOrder)
            ->when($ignorePickupPointId, function ($query) use ($ignorePickupPointId) {
                $query->where('id', '!=', $ignorePickupPointId);
            })
            ->exists();
    }
}
