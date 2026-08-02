<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ParentModel;
use App\Models\RouteModel;
use App\Models\Schedule;
use App\Models\Student;
use App\Services\NotificationEventService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class ScheduleManagementController extends Controller
{
    public function __construct(
        private NotificationEventService $notificationEventService
    ) {
    }

    public function index(): View
    {
        $admin = Auth::user();

        $schedules = Schedule::with('route')
            ->where('barangay_id', $admin->barangay_id)
            ->orderByDesc('id')
            ->get();

        $deletedSchedules = Schedule::onlyTrashed()
            ->with('route')
            ->where('barangay_id', $admin->barangay_id)
            ->orderByDesc('id')
            ->get();

        return view('admin.schedules.index', compact('schedules', 'deletedSchedules'));
    }

    public function create(): View
    {
        $admin = Auth::user();

        $routes = RouteModel::where('barangay_id', $admin->barangay_id)
            ->orderBy('route_name')
            ->get();

        return view('admin.schedules.create', compact('routes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = Auth::user();

        $validated = $request->validate([
            'route_model_id' => 'required|exists:route_models,id',
            'schedule_name' => 'required|string|max:255',
            'trip_direction' => ['required', Rule::in(['outbound', 'return'])],
            'monday' => 'nullable|boolean',
            'tuesday' => 'nullable|boolean',
            'wednesday' => 'nullable|boolean',
            'thursday' => 'nullable|boolean',
            'friday' => 'nullable|boolean',
            'saturday' => 'nullable|boolean',
            'sunday' => 'nullable|boolean',
            'departure_time' => 'required|date_format:H:i',
            'arrival_time' => 'required|date_format:H:i|after:departure_time',
            'notes' => 'nullable|string|max:1000',
        ]);

        $route = RouteModel::where('id', $validated['route_model_id'])
            ->where('barangay_id', $admin->barangay_id)
            ->firstOrFail();

        $selectedDaysCount =
            ($request->boolean('monday') ? 1 : 0) +
            ($request->boolean('tuesday') ? 1 : 0) +
            ($request->boolean('wednesday') ? 1 : 0) +
            ($request->boolean('thursday') ? 1 : 0) +
            ($request->boolean('friday') ? 1 : 0) +
            ($request->boolean('saturday') ? 1 : 0) +
            ($request->boolean('sunday') ? 1 : 0);

        if ($selectedDaysCount === 0) {
            return back()
                ->withErrors(['days' => 'Please select at least one active day for the schedule.'])
                ->withInput();
        }

        $schedule = Schedule::create([
            'barangay_id' => $admin->barangay_id,
            'route_model_id' => $route->id,
            'schedule_name' => $validated['schedule_name'],
            'trip_direction' => $validated['trip_direction'],
            'monday' => $request->boolean('monday'),
            'tuesday' => $request->boolean('tuesday'),
            'wednesday' => $request->boolean('wednesday'),
            'thursday' => $request->boolean('thursday'),
            'friday' => $request->boolean('friday'),
            'saturday' => $request->boolean('saturday'),
            'sunday' => $request->boolean('sunday'),
            'departure_time' => $validated['departure_time'],
            'arrival_time' => $validated['arrival_time'],
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->notifyStudentsAndParentsOfScheduleChange($schedule, 'created');

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Schedule created successfully.');
    }

    public function edit(Schedule $schedule): View
    {
        $admin = Auth::user();

        if ($schedule->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $routes = RouteModel::where('barangay_id', $admin->barangay_id)
            ->orderBy('route_name')
            ->get();

        return view('admin.schedules.edit', compact('schedule', 'routes'));
    }

    public function update(Request $request, Schedule $schedule): RedirectResponse
    {
        $admin = Auth::user();

        if ($schedule->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'route_model_id' => 'required|exists:route_models,id',
            'schedule_name' => 'required|string|max:255',
            'trip_direction' => ['required', Rule::in(['outbound', 'return'])],
            'monday' => 'nullable|boolean',
            'tuesday' => 'nullable|boolean',
            'wednesday' => 'nullable|boolean',
            'thursday' => 'nullable|boolean',
            'friday' => 'nullable|boolean',
            'saturday' => 'nullable|boolean',
            'sunday' => 'nullable|boolean',
            'departure_time' => 'required|date_format:H:i',
            'arrival_time' => 'required|date_format:H:i|after:departure_time',
            'notes' => 'nullable|string|max:1000',
        ]);

        $route = RouteModel::where('id', $validated['route_model_id'])
            ->where('barangay_id', $admin->barangay_id)
            ->firstOrFail();

        $selectedDaysCount =
            ($request->boolean('monday') ? 1 : 0) +
            ($request->boolean('tuesday') ? 1 : 0) +
            ($request->boolean('wednesday') ? 1 : 0) +
            ($request->boolean('thursday') ? 1 : 0) +
            ($request->boolean('friday') ? 1 : 0) +
            ($request->boolean('saturday') ? 1 : 0) +
            ($request->boolean('sunday') ? 1 : 0);

        if ($selectedDaysCount === 0) {
            return back()
                ->withErrors(['days' => 'Please select at least one active day for the schedule.'])
                ->withInput();
        }

        $notifiableBefore = $this->scheduleNotificationSnapshot($schedule);

        $schedule->fill([
            'route_model_id' => $route->id,
            'schedule_name' => $validated['schedule_name'],
            'trip_direction' => $validated['trip_direction'],
            'monday' => $request->boolean('monday'),
            'tuesday' => $request->boolean('tuesday'),
            'wednesday' => $request->boolean('wednesday'),
            'thursday' => $request->boolean('thursday'),
            'friday' => $request->boolean('friday'),
            'saturday' => $request->boolean('saturday'),
            'sunday' => $request->boolean('sunday'),
            'departure_time' => $validated['departure_time'],
            'arrival_time' => $validated['arrival_time'],
            'notes' => $validated['notes'] ?? null,
        ]);

        $shouldNotify = $notifiableBefore !== $this->scheduleNotificationSnapshot($schedule);

        $schedule->save();

        if ($shouldNotify) {
            $this->notifyStudentsAndParentsOfScheduleChange($schedule->fresh(), 'updated');
        }

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Schedule updated successfully.');
    }

    public function destroy(Schedule $schedule): RedirectResponse
    {
        $admin = Auth::user();

        if ($schedule->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $schedule->delete();

        $this->notifyStudentsAndParentsOfScheduleChange($schedule, 'deleted');

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Schedule archived successfully.');
    }

    public function restore(int $scheduleId): RedirectResponse
    {
        $admin = Auth::user();

        $schedule = Schedule::onlyTrashed()->findOrFail($scheduleId);

        if ($schedule->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $schedule->restore();

        $this->notifyStudentsAndParentsOfScheduleChange($schedule->fresh(), 'restored');

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Schedule restored successfully.');
    }

    public function forceDelete(int $scheduleId): RedirectResponse
    {
        $admin = Auth::user();

        $schedule = Schedule::onlyTrashed()->findOrFail($scheduleId);

        if ($schedule->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $schedule->forceDelete();

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Schedule permanently deleted successfully.');
    }

    private function notifyStudentsAndParentsOfScheduleChange(?Schedule $schedule, string $action): void
    {
        if ($schedule === null) {
            return;
        }

        try {
            $students = Student::with('user')
                ->where('barangay_id', $schedule->barangay_id)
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
                    barangayId: $schedule->barangay_id,
                    userId: $user->id,
                    type: NotificationEventService::TYPE_SCHEDULE_CHANGE_ALERT,
                    title: 'Schedule Update',
                    body: $this->buildScheduleChangeNotificationBody($schedule, $action),
                    data: $this->scheduleChangeNotificationData($schedule, $action, '/student/dashboard'),
                    studentId: $student->id,
                );
            }

            $parents = ParentModel::with('user')
                ->where('barangay_id', $schedule->barangay_id)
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
                    barangayId: $schedule->barangay_id,
                    userId: $user->id,
                    type: NotificationEventService::TYPE_SCHEDULE_CHANGE_ALERT,
                    title: 'Schedule Update',
                    body: $this->buildScheduleChangeNotificationBody($schedule, $action),
                    data: $this->scheduleChangeNotificationData($schedule, $action, '/parent/dashboard'),
                    parentId: $parent->id,
                );
            }
        } catch (Throwable $exception) {
            Log::warning('Schedule change FCM notification failed without blocking schedule management.', [
                'schedule_id' => $schedule->id,
                'barangay_id' => $schedule->barangay_id,
                'action' => $action,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function scheduleChangeNotificationData(Schedule $schedule, string $action, string $clickAction): array
    {
        return [
            'type' => NotificationEventService::TYPE_SCHEDULE_CHANGE_ALERT,
            'schedule_id' => (string) $schedule->id,
            'action' => $action,
            'changed_at' => $schedule->updated_at?->toISOString() ?? now()->toISOString(),
            'click_action' => $clickAction,
        ];
    }

    private function buildScheduleChangeNotificationBody(Schedule $schedule, string $action): string
    {
        $directionLabel = $this->scheduleDirectionNotificationLabel($schedule);

        return match ($action) {
            'created' => "The {$directionLabel} schedule is now available. Refresh your dashboard to see the latest schedule.",
            'deleted' => "The {$directionLabel} schedule was archived and is no longer active. Refresh your dashboard to see the latest schedule.",
            'restored' => "The {$directionLabel} schedule is available again. Refresh your dashboard to see the latest schedule.",
            default => "The {$directionLabel} schedule has changed. Refresh your dashboard to see the latest schedule.",
        };
    }

    private function scheduleDirectionNotificationLabel(Schedule $schedule): string
    {
        return match ($schedule->trip_direction) {
            'outbound' => 'Morning Trip',
            'return' => 'Afternoon Trip',
            default => 'school service',
        };
    }

    private function scheduleNotificationSnapshot(Schedule $schedule): array
    {
        return [
            'route_model_id' => (int) $schedule->route_model_id,
            'schedule_name' => (string) $schedule->schedule_name,
            'trip_direction' => (string) $schedule->trip_direction,
            'monday' => (bool) $schedule->monday,
            'tuesday' => (bool) $schedule->tuesday,
            'wednesday' => (bool) $schedule->wednesday,
            'thursday' => (bool) $schedule->thursday,
            'friday' => (bool) $schedule->friday,
            'saturday' => (bool) $schedule->saturday,
            'sunday' => (bool) $schedule->sunday,
            'departure_time' => substr((string) $schedule->departure_time, 0, 5),
            'arrival_time' => substr((string) $schedule->arrival_time, 0, 5),
        ];
    }
}
