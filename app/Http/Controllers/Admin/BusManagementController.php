<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BusManagementController extends Controller
{
    public function index(): View
    {
        $admin = Auth::user();

        $buses = Bus::where('barangay_id', $admin->barangay_id)
            ->orderByDesc('id')
            ->get();

        $deletedBuses = Bus::onlyTrashed()
            ->where('barangay_id', $admin->barangay_id)
            ->orderByDesc('id')
            ->get();

        return view('admin.buses.index', compact('buses', 'deletedBuses'));
    }

    public function create(): View
    {
        return view('admin.buses.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = Auth::user();

        $validated = $request->validate([
            'bus_name' => 'required|string|max:255',
            'plate_number' => 'required|string|max:255|unique:buses,plate_number',
            'status' => 'required|in:available,maintenance,not_available',
            'capacity' => 'nullable|integer|min:1|max:200',
            'notes' => 'nullable|string|max:1000',
        ]);

        Bus::create([
            'barangay_id' => $admin->barangay_id,
            'route_id' => null,
            'bus_name' => $validated['bus_name'],
            'plate_number' => strtoupper($validated['plate_number']),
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

        return view('admin.buses.edit', compact('bus'));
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
            'status' => 'required|in:available,maintenance,not_available',
            'capacity' => 'nullable|integer|min:1|max:200',
            'notes' => 'nullable|string|max:1000',
        ]);

        $bus->update([
            'bus_name' => $validated['bus_name'],
            'plate_number' => strtoupper($validated['plate_number']),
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