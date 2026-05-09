<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RouteModel;
use App\Models\Schedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ScheduleManagementController extends Controller
{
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

        Schedule::create([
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

        $schedule->update([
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

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Schedule deleted successfully.');
    }

    public function restore(int $scheduleId): RedirectResponse
    {
        $admin = Auth::user();

        $schedule = Schedule::onlyTrashed()->findOrFail($scheduleId);

        if ($schedule->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $schedule->restore();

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
}
