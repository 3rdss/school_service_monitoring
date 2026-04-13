<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PickupPoint;
use App\Models\RouteModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PickupPointManagementController extends Controller
{
    public function index(): View
    {
        $admin = Auth::user();

        $pickupPoints = PickupPoint::with('route')
            ->where('barangay_id', $admin->barangay_id)
            ->orderByDesc('id')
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
            ->get();

        return view('admin.pickup-points.create', compact('routes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = Auth::user();

        $validated = $request->validate([
            'route_model_id' => 'required|exists:route_models,id',
            'pickup_point_name' => 'required|string|max:255',
            'pickup_point_description' => 'nullable|string|max:2000',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'radius_meters' => 'required|integer|min:1|max:3000', 
        ]);

        $route = RouteModel::where('id', $validated['route_model_id'])
            ->where('barangay_id', $admin->barangay_id)
            ->firstOrFail();

        PickupPoint::create([
            'barangay_id' => $admin->barangay_id,
            'route_model_id' => $route->id,
            'pickup_point_name' => $validated['pickup_point_name'],
            'pickup_point_description' => $validated['pickup_point_description'] ?? null,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'radius_meters' => $validated['radius_meters'],
        ]);

        return redirect()
            ->route('admin.pickup-points.index')
            ->with('success', 'Pickup point created successfully.');
    }

    public function edit(PickupPoint $pickupPoint): View
    {
        $admin = Auth::user();

        if ($pickupPoint->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $routes = RouteModel::where('barangay_id', $admin->barangay_id)
            ->orderBy('route_name')
            ->get();

        return view('admin.pickup-points.edit', compact('pickupPoint', 'routes'));
    }

    public function update(Request $request, PickupPoint $pickupPoint): RedirectResponse
    {
        $admin = Auth::user();

        if ($pickupPoint->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'route_model_id' => 'required|exists:route_models,id',
            'pickup_point_name' => 'required|string|max:255',
            'pickup_point_description' => 'nullable|string|max:2000',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'radius_meters' => 'required|integer|min:1|max:3000',
        ]);

        $route = RouteModel::where('id', $validated['route_model_id'])
            ->where('barangay_id', $admin->barangay_id)
            ->firstOrFail();

        $pickupPoint->update([
            'route_model_id' => $route->id,
            'pickup_point_name' => $validated['pickup_point_name'],
            'pickup_point_description' => $validated['pickup_point_description'] ?? null,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'radius_meters' => $validated['radius_meters'],
        ]);

        return redirect()
            ->route('admin.pickup-points.index')
            ->with('success', 'Pickup point updated successfully.');
    }

    public function destroy(PickupPoint $pickupPoint): RedirectResponse
    {
        $admin = Auth::user();

        if ($pickupPoint->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $pickupPoint->delete();

        return redirect()
            ->route('admin.pickup-points.index')
            ->with('success', 'Pickup point deleted successfully.');
    }

    public function restore(int $pickupPointId): RedirectResponse
    {
        $admin = Auth::user();

        $pickupPoint = PickupPoint::onlyTrashed()->findOrFail($pickupPointId);

        if ($pickupPoint->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $pickupPoint->restore();

        return redirect()
            ->route('admin.pickup-points.index')
            ->with('success', 'Pickup point restored successfully.');
    }

    public function forceDelete(int $pickupPointId): RedirectResponse
    {
        $admin = Auth::user();

        $pickupPoint = PickupPoint::onlyTrashed()->findOrFail($pickupPointId);

        if ($pickupPoint->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $pickupPoint->forceDelete();

        return redirect()
            ->route('admin.pickup-points.index')
            ->with('success', 'Pickup point permanently deleted successfully.');
    }
}