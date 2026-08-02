<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use App\Models\ParentModel;
use App\Models\RouteModel;
use App\Models\Student;
use App\Services\NotificationEventService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class BusManagementController extends Controller
{
    public function __construct(
        private NotificationEventService $notificationEventService
    ) {
    }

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
        $request->merge([
            'plate_number' => $this->normalizePlateNumber($request->input('plate_number')),
        ]);

        $validated = $request->validate([
            'bus_name' => 'required|string|max:255',
            'plate_number' => ['required', 'string', 'max:255', 'regex:/^[A-Z0-9 -]+$/', 'unique:buses,plate_number'],
            'route_id' => 'nullable|exists:route_models,id',
            'status' => 'required|in:available,maintenance,not_available',
            'capacity' => 'nullable|integer|min:1',
            'notes' => 'nullable|string|max:2000',
        ], [
            'plate_number.regex' => 'Plate number may only contain letters, numbers, spaces, and hyphens.',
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

        $request->merge([
            'plate_number' => $this->normalizePlateNumber($request->input('plate_number')),
        ]);

        $validated = $request->validate([
            'bus_name' => 'required|string|max:255',
            'plate_number' => ['required', 'string', 'max:255', 'regex:/^[A-Z0-9 -]+$/', 'unique:buses,plate_number,' . $bus->id],
            'route_id' => 'nullable|exists:route_models,id',
            'status' => 'required|in:available,maintenance,not_available',
            'capacity' => 'nullable|integer|min:1',
            'notes' => 'nullable|string|max:2000',
        ], [
            'plate_number.regex' => 'Plate number may only contain letters, numbers, spaces, and hyphens.',
        ]);

        $routeId = null;

        if (!empty($validated['route_id'])) {
            $route = RouteModel::where('id', $validated['route_id'])
                ->where('barangay_id', $admin->barangay_id)
                ->firstOrFail();

            $routeId = $route->id;
        }

        $previousStatus = $bus->status;

        $bus->update([
            'route_id' => $routeId,
            'bus_name' => $validated['bus_name'],
            'plate_number' => $validated['plate_number'],
            'status' => $validated['status'],
            'capacity' => $validated['capacity'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        if ($previousStatus !== $bus->status) {
            $bus->refresh();
            $this->notifyStudentsAndLinkedParentsOfBusStatusChange($bus, $previousStatus);
        }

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
            ->with('success', 'Bus archived successfully.');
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

    private function notifyStudentsAndLinkedParentsOfBusStatusChange(Bus $bus, string $previousStatus): void
    {
        try {
            $students = Student::with('user')
                ->where('barangay_id', $bus->barangay_id)
                ->where('status', 'approved')
                ->where('is_approved', true)
                ->whereNotNull('user_id')
                ->get();

            foreach ($students as $student) {
                $user = $student->user;

                if ($user === null || $user->role !== 'student' || !$user->is_active) {
                    continue;
                }

                $this->notificationEventService->sendOnce(
                    barangayId: $bus->barangay_id,
                    userId: $user->id,
                    type: NotificationEventService::TYPE_BUS_STATUS_ALERT,
                    title: 'Bus Status Update',
                    body: $this->buildBusStatusNotificationBody($bus),
                    data: $this->busStatusNotificationData($bus, $previousStatus, '/student/dashboard'),
                    studentId: $student->id,
                );
            }

            $approvedStudentNumbers = $students
                ->pluck('student_id_number')
                ->filter()
                ->unique()
                ->values();

            if ($approvedStudentNumbers->isEmpty()) {
                return;
            }

            $parents = ParentModel::with('user')
                ->where('barangay_id', $bus->barangay_id)
                ->whereIn('student_id_number', $approvedStudentNumbers)
                ->where('status', 'approved')
                ->where('is_approved', true)
                ->whereNotNull('user_id')
                ->get()
                ->unique('user_id');

            foreach ($parents as $parent) {
                $user = $parent->user;

                if ($user === null || $user->role !== 'parent' || !$user->is_active) {
                    continue;
                }

                $this->notificationEventService->sendOnce(
                    barangayId: $bus->barangay_id,
                    userId: $user->id,
                    type: NotificationEventService::TYPE_BUS_STATUS_ALERT,
                    title: 'Bus Status Update',
                    body: $this->buildBusStatusNotificationBody($bus),
                    data: $this->busStatusNotificationData($bus, $previousStatus, '/parent/dashboard'),
                    parentId: $parent->id,
                );
            }
        } catch (Throwable $exception) {
            Log::warning('Bus status notification failed without blocking bus management.', [
                'bus_id' => $bus->id,
                'barangay_id' => $bus->barangay_id,
                'previous_status' => $previousStatus,
                'new_status' => $bus->status,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function busStatusNotificationData(Bus $bus, string $previousStatus, string $clickAction): array
    {
        return [
            'type' => NotificationEventService::TYPE_BUS_STATUS_ALERT,
            'bus_id' => (string) $bus->id,
            'bus_status' => $bus->status,
            'previous_status' => $previousStatus,
            'status_changed_at' => $bus->updated_at?->toISOString() ?? now()->toISOString(),
            'click_action' => $clickAction,
        ];
    }

    private function buildBusStatusNotificationBody(Bus $bus): string
    {
        return match ($bus->status) {
            'maintenance' => "{$bus->bus_name} is under maintenance.",
            'not_available' => "{$bus->bus_name} is not available right now.",
            'available' => "{$bus->bus_name} is available again.",
            default => "{$bus->bus_name} status has changed.",
        };
    }

    private function normalizePlateNumber(?string $plateNumber): ?string
    {
        if ($plateNumber === null) {
            return null;
        }

        $normalized = strtoupper(trim($plateNumber));
        $normalized = preg_replace('/\s+/', ' ', $normalized);
        $normalized = preg_replace('/-+/', '-', $normalized);
        $normalized = preg_replace('/\s*-\s*/', '-', $normalized);

        return $normalized;
    }
}
