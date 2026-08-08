<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class DriverManagementController extends Controller
{
    public function index(): View
    {
        $admin = Auth::user();

        $drivers = Driver::with(['user', 'bus'])
            ->where('barangay_id', $admin->barangay_id)
            ->orderByDesc('id')
            ->get();

        $deletedDrivers = Driver::onlyTrashed()
            ->with(['user', 'bus'])
            ->where('barangay_id', $admin->barangay_id)
            ->orderByDesc('id')
            ->get();

        return view('admin.drivers.index', compact('drivers', 'deletedDrivers'));
    }

    public function create(): View
    {
        $admin = Auth::user();

        $buses = Bus::with('route')
            ->where('barangay_id', $admin->barangay_id)
            ->orderBy('bus_name')
            ->get();

        return view('admin.drivers.create', compact('buses'));
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = Auth::user();
        $request->merge([
            'license_number' => $this->normalizeLicenseNumber($request->input('license_number')),
        ]);

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email|unique:drivers,email',
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            'contact_number' => ['required', 'regex:/^09\d{9}$/'],
            'license_number' => ['required', 'regex:/^[A-Z]\d{2}-\d{2}-\d{6}$/'],
            'bus_id' => 'nullable|exists:buses,id',
            'notes' => 'nullable|string|max:1000',
            'is_active' => 'required|boolean',
        ], [
            'contact_number.required' => 'Contact number is required.',
            'contact_number.regex' => 'Contact number must start with 09 and be exactly 11 digits.',
            'license_number.required' => 'License number is required.',
            'license_number.regex' => 'License number must follow this format: A01-00-123456',
        ]);

        $busId = null;

        if (!empty($validated['bus_id'])) {
            $bus = Bus::where('id', $validated['bus_id'])
                ->where('barangay_id', $admin->barangay_id)
                ->firstOrFail();

            if ($this->busHasActiveTrip($bus->id)) {
                return back()
                    ->withErrors([
                        'bus_id' => 'That bus is currently being used by an active trip. End the trip before assigning it to another driver.',
                    ])
                    ->withInput();
            }

            $existingAssignedDriver = Driver::where('bus_id', $bus->id)
                ->whereNull('deleted_at')
                ->exists();

            if ($existingAssignedDriver) {
                return back()
                    ->withErrors([
                        'bus_id' => 'That bus is already assigned to another driver.',
                    ])
                    ->withInput();
            }

            $busId = $bus->id;
        }

        $user = User::create([
            'name' => $validated['full_name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'driver',
            'barangay_id' => $admin->barangay_id,
            'contact_number' => $validated['contact_number'],
            'approval_status' => 'approved',
            'is_approved' => true,
            'is_active' => $validated['is_active'],
        ]);

        Driver::create([
            'user_id' => $user->id,
            'barangay_id' => $admin->barangay_id,
            'bus_id' => $busId,
            'full_name' => $validated['full_name'],
            'email' => $validated['email'],
            'contact_number' => $validated['contact_number'],
            'license_number' => strtoupper($validated['license_number']),
            'notes' => $validated['notes'] ?? null,
            'is_active' => $validated['is_active'],
        ]);

        return redirect()
            ->route('admin.drivers.index')
            ->with('success', 'Driver account created successfully.');
    }

    public function edit(Driver $driver): View
    {
        $admin = Auth::user();

        if ($driver->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $buses = Bus::with('route')
            ->where('barangay_id', $admin->barangay_id)
            ->orderBy('bus_name')
            ->get();

        return view('admin.drivers.edit', compact('driver', 'buses'));
    }

    public function update(Request $request, Driver $driver): RedirectResponse
    {
        $admin = Auth::user();

        if ($driver->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $request->merge([
            'license_number' => $this->normalizeLicenseNumber($request->input('license_number')),
        ]);

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $driver->user_id . '|unique:drivers,email,' . $driver->id,
            'password' => ['nullable', 'string', Password::defaults(), 'confirmed'],
            'contact_number' => ['required', 'regex:/^09\d{9}$/'],
            'license_number' => ['required', 'regex:/^[A-Z]\d{2}-\d{2}-\d{6}$/'],
            'bus_id' => 'nullable|exists:buses,id',
            'notes' => 'nullable|string|max:1000',
            'is_active' => 'required|boolean',
        ], [
            'contact_number.required' => 'Contact number is required.',
            'contact_number.regex' => 'Contact number must start with 09 and be exactly 11 digits.',
            'license_number.required' => 'License number is required.',
            'license_number.regex' => 'License number must follow this format: A01-00-123456',
        ]);

        $activeTrip = $this->activeTripForDriver($driver);
        $requestedBusId = !empty($validated['bus_id']) ? (int) $validated['bus_id'] : null;

        if ($activeTrip && $requestedBusId !== (int) $activeTrip->bus_id) {
            return back()
                ->withErrors([
                    'bus_id' => 'This driver has an active trip. Keep the active trip bus assigned until the trip is ended.',
                ])
                ->withInput();
        }

        $busId = null;

        if (!empty($validated['bus_id'])) {
            $bus = Bus::where('id', $validated['bus_id'])
                ->where('barangay_id', $admin->barangay_id)
                ->firstOrFail();

            if ($this->busHasActiveTrip($bus->id, $driver->id)) {
                return back()
                    ->withErrors([
                        'bus_id' => 'That bus is currently being used by another active trip. End that trip before reassigning the bus.',
                    ])
                    ->withInput();
            }

            $existingAssignedDriver = Driver::where('bus_id', $bus->id)
                ->where('id', '!=', $driver->id)
                ->whereNull('deleted_at')
                ->exists();

            if ($existingAssignedDriver) {
                return back()
                    ->withErrors([
                        'bus_id' => 'That bus is already assigned to another driver.',
                    ])
                    ->withInput();
            }

            $busId = $bus->id;
        }

        $driver->user->update([
            'name' => $validated['full_name'],
            'email' => $validated['email'],
            'contact_number' => $validated['contact_number'],
            'is_active' => $validated['is_active'],
            'barangay_id' => $admin->barangay_id,
        ]);

        if (!$validated['is_active'] && !$this->driverHasActiveTrip($driver)) {
            $driver->user->tokens()->delete();
        }

        if (!empty($validated['password'])) {
            $driver->user->update([
                'password' => Hash::make($validated['password']),
            ]);
        }

        $driver->update([
            'bus_id' => $busId,
            'full_name' => $validated['full_name'],
            'email' => $validated['email'],
            'contact_number' => $validated['contact_number'],
            'license_number' => strtoupper($validated['license_number']),
            'notes' => $validated['notes'] ?? null,
            'is_active' => $validated['is_active'],
        ]);

        return redirect()
            ->route('admin.drivers.index')
            ->with('success', 'Driver account updated successfully.');
    }

    public function destroy(Driver $driver): RedirectResponse
    {
        $admin = Auth::user();

        if ($driver->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        if ($this->driverHasActiveTrip($driver)) {
            return back()->withErrors([
                'driver' => 'This driver has an active trip. End the trip before archiving the driver.',
            ]);
        }

        $driver->delete();

        if ($driver->user) {
            $driver->user->update([
                'is_active' => false,
            ]);

            $driver->user->tokens()->delete();
        }

        return redirect()
            ->route('admin.drivers.index')
            ->with('success', 'Driver archived successfully.');
    }

    public function restore(int $driverId): RedirectResponse
    {
        $admin = Auth::user();

        $driver = Driver::onlyTrashed()->findOrFail($driverId);

        if ($driver->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $driver->restore();

        if ($driver->user) {
            $driver->user->update([
                'is_active' => $driver->is_active,
            ]);
        }

        return redirect()
            ->route('admin.drivers.index')
            ->with('success', 'Driver restored successfully.');
    }

    public function forceDelete(int $driverId): RedirectResponse
    {
        $admin = Auth::user();

        $driver = Driver::onlyTrashed()->findOrFail($driverId);

        if ($driver->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        if ($this->driverHasActiveTrip($driver)) {
            return back()->withErrors([
                'driver' => 'This driver still has an active trip. End the trip before permanently deleting the driver.',
            ]);
        }

        $user = $driver->user;

        $driver->forceDelete();

        if ($user) {
            $user->tokens()->delete();
            $user->forceDelete();
        }

        return redirect()
            ->route('admin.drivers.index')
            ->with('success', 'Driver permanently deleted successfully.');
    }

    private function driverHasActiveTrip(Driver $driver): bool
    {
        return $this->activeTripForDriver($driver) !== null;
    }

    private function activeTripForDriver(Driver $driver): ?Trip
    {
        return Trip::where('driver_id', $driver->id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->latest('id')
            ->first();
    }

    private function busHasActiveTrip(int $busId, ?int $exceptDriverId = null): bool
    {
        return Trip::where('bus_id', $busId)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->when(
                $exceptDriverId !== null,
                fn ($query) => $query->where('driver_id', '!=', $exceptDriverId)
            )
            ->exists();
    }

    private function normalizeLicenseNumber(?string $licenseNumber): ?string
    {
        if ($licenseNumber === null) {
            return null;
        }

        $normalized = strtoupper(trim($licenseNumber));
        $normalized = preg_replace('/\s+/', '', $normalized);
        $normalized = preg_replace('/-+/', '-', $normalized);

        return $normalized;
    }
}
