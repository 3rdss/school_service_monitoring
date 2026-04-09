<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use App\Models\RouteModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BusManagementController extends Controller
{
    public function index(): View
    {
        $admin = Auth::user();

        $buses = Bus::with('route')
            ->where('barangay_id', $admin->barangay_id)
            ->orderByDesc('id')
            ->get();

        $deletedBuses = Bus::onlyTrashed()
            ->with('route')
            ->where('barangay_id', $admin->barangay_id)
            ->orderByDesc('id')
            ->get();

        return view('admin.buses.index', compact('buses', 'deletedBuses'));
    }

    public function create(): View
    {
        $admin = Auth::user();

        $routes = RouteModel::where('barangay_id', $admin->barangay_id)
            ->orderBy('route_name')
            ->get();

        return view('admin.buses.create', compact('routes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = Auth::user();

        $validated = $request->validate([
            'bus_name' => 'required|string|max:255',
            'plate_number' => 'required|string|max:255|unique:buses,plate_number',
            'route_id' => 'nullable|exists:route_models,id',
            'status' => 'required|in:available,maintenance,not_available',
            'capacity' => 'nullable|integer|min:1',
            'notes' => 'nullable|string|max:2000',
        ]);

        $routeId = null;

        if (!empty($validated['route_id'])) {
            $route = RouteModel::where('id', $validated['route_id'])
                ->where('barangay_id', $admin->barangay_id)
                ->firstOrFail();

            $routeId = $route->id;
        }

        Bus::create([
            'barangay_id' => $admin->barangay_id,
            'route_id' => $routeId,
            'bus_name' => $validated['bus_name'],
            'plate_number' => $validated['plate_number'],
            'status' => $validated['status'],
            'capacity' => $validated['capacity'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('admin.buses.index')
            ->with('success', 'Bus created successfully.');
    }

    public function edit(Bus $bus): View
    {
        $admin = Auth::user();

        if ($bus->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $routes = RouteModel::where('barangay_id', $admin->barangay_id)
            ->orderBy('route_name')
            ->get();

        return view('admin.buses.edit', compact('bus', 'routes'));
    }

    public function update(Request $request, Bus $bus): RedirectResponse
    {
        $admin = Auth::user();

        if ($bus->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'bus_name' => 'required|string|max:255',
            'plate_number' => 'required|string|max:255|unique:buses,plate_number,' . $bus->id,
            'route_id' => 'nullable|exists:route_models,id',
            'status' => 'required|in:available,maintenance,not_available',
            'capacity' => 'nullable|integer|min:1',
            'notes' => 'nullable|string|max:2000',
        ]);

        $routeId = null;

        if (!empty($validated['route_id'])) {
            $route = RouteModel::where('id', $validated['route_id'])
                ->where('barangay_id', $admin->barangay_id)
                ->firstOrFail();

            $routeId = $route->id;
        }

        $bus->update([
            'route_id' => $routeId,
            'bus_name' => $validated['bus_name'],
            'plate_number' => $validated['plate_number'],
            'status' => $validated['status'],
            'capacity' => $validated['capacity'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('admin.buses.index')
            ->with('success', 'Bus updated successfully.');
    }

    public function destroy(Bus $bus): RedirectResponse
    {
        $admin = Auth::user();

        if ($bus->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $bus->delete();

        return redirect()
            ->route('admin.buses.index')
            ->with('success', 'Bus deleted successfully.');
    }

    public function restore(int $busId): RedirectResponse
    {
        $admin = Auth::user();

        $bus = Bus::onlyTrashed()->findOrFail($busId);

        if ($bus->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $bus->restore();

        return redirect()
            ->route('admin.buses.index')
            ->with('success', 'Bus restored successfully.');
    }

    public function forceDelete(int $busId): RedirectResponse
    {
        $admin = Auth::user();

        $bus = Bus::onlyTrashed()->findOrFail($busId);

        if ($bus->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $bus->forceDelete();

        return redirect()
            ->route('admin.buses.index')
            ->with('success', 'Bus permanently deleted successfully.');
    }
}