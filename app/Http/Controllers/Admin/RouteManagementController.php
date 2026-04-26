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

        RouteModel::create([
            'barangay_id' => $admin->barangay_id,
            'route_name' => $validated['route_name'],
            'route_description' => $validated['route_description'] ?? null,
            'start_latitude' => $validated['start_latitude'] ?? null,
            'start_longitude' => $validated['start_longitude'] ?? null,
            'end_latitude' => $validated['end_latitude'] ?? null,
            'end_longitude' => $validated['end_longitude'] ?? null,
            'route_polyline' => $this->resolveRoutePolyline($validated, $googleRoutesService),
        ]);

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
            'route_polyline' => $this->resolveRoutePolyline($validated, $googleRoutesService, $route->id),
        ]);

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
            ->with('success', 'Route deleted successfully.');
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

    private function resolveRoutePolyline(
        array $validated,
        GoogleRoutesService $googleRoutesService,
        ?int $routeId = null
    ): ?string
    {
        $hasCompleteCoordinates =
            array_key_exists('start_latitude', $validated) &&
            array_key_exists('start_longitude', $validated) &&
            array_key_exists('end_latitude', $validated) &&
            array_key_exists('end_longitude', $validated) &&
            $validated['start_latitude'] !== null &&
            $validated['start_longitude'] !== null &&
            $validated['end_latitude'] !== null &&
            $validated['end_longitude'] !== null;

        if (!$hasCompleteCoordinates) {
            return null;
        }

        try {
            $intermediateWaypoints = $routeId
                ? PickupPoint::where('route_model_id', $routeId)
                    ->whereNotNull('latitude')
                    ->whereNotNull('longitude')
                    ->orderBy('stop_order')
                    ->orderBy('pickup_point_name')
                    ->get(['latitude', 'longitude'])
                    ->map(function (PickupPoint $pickupPoint) {
                        return [
                            'latitude' => (float) $pickupPoint->latitude,
                            'longitude' => (float) $pickupPoint->longitude,
                        ];
                    })
                    ->values()
                    ->toArray()
                : [];

            return $googleRoutesService->computeEncodedPolyline(
                (float) $validated['start_latitude'],
                (float) $validated['start_longitude'],
                (float) $validated['end_latitude'],
                (float) $validated['end_longitude'],
                $intermediateWaypoints
            );
        } catch (\Throwable $exception) {
            Log::warning('Unable to generate route polyline from Google Routes API.', [
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }
}
