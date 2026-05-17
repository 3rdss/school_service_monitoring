<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Bus;
use App\Models\PickupPoint;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\StudentFeedback;
use App\Models\StudentFeedbackDismissal;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class StudentDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();

        $student = Student::where('user_id', $user->id)->first();

        $availableBuses = collect();
        $selectedBus = null;
        $pickupPoints = collect();
        $pickupPointsForMap = [];
        $selectedBusHasRoute = false;
        $routeStartLat = null;
        $routeStartLng = null;
        $routeEndLat = null;
        $routeEndLng = null;
        $activeWaitingState = null;
        $latestClosedCannotWaitState = null;
        $announcements = collect();
        $visibleSchedules = collect();
        $nextSchedule = null;
        $nextScheduleDepartureLabel = null;
        $recentFeedbackItems = collect();

        if ($student && $student->status === 'approved') {
            $availableBuses = Bus::with('route')
                ->where('barangay_id', $user->barangay_id)
                ->where('status', 'available')
                ->orderBy('bus_name')
                ->get();

            $selectedBusId = $request->query('bus_id');

            if ($selectedBusId) {
                $selectedBus = Bus::with(['route', 'driver'])
                    ->where('barangay_id', $user->barangay_id)
                    ->where('status', 'available')
                    ->where('id', $selectedBusId)
                    ->first();

                if ($selectedBus && $selectedBus->route_id) {
                    $selectedBusHasRoute = true;
                    $routeStartLat = $selectedBus->route->start_latitude;
                    $routeStartLng = $selectedBus->route->start_longitude;
                    $routeEndLat = $selectedBus->route->end_latitude;
                    $routeEndLng = $selectedBus->route->end_longitude;

                    $pickupPoints = PickupPoint::where('barangay_id', $user->barangay_id)
                        ->where('route_model_id', $selectedBus->route_id)
                        ->orderBy('pickup_point_name')
                        ->get();

                    $pickupPointsForMap = $pickupPoints->map(function ($pickupPoint) {
                        return [
                            'id' => $pickupPoint->id,
                            'name' => $pickupPoint->pickup_point_name,
                            'latitude' => $pickupPoint->latitude,
                            'longitude' => $pickupPoint->longitude,
                            'radius_meters' => $pickupPoint->radius_meters,
                            'distance_from_previous_meters' => $pickupPoint->distance_from_previous_meters,
                            'duration_from_previous_seconds' => $pickupPoint->duration_from_previous_seconds,
                        ];
                    })->values()->toArray();
                }
            }

            $activeWaitingState = StudentWaitingState::with(['bus', 'pickupPoint'])
                ->where('student_id', $student->id)
                ->where('is_active', true)
                ->latest('requested_at')
                ->first();

            $latestClosedCannotWaitState = StudentWaitingState::with(['bus', 'pickupPoint'])
                ->where('student_id', $student->id)
                ->where('driver_response', 'cannot_wait')
                ->where('is_active', false)
                ->latest('driver_responded_at')
                ->first();

            if (!$this->waitingStateBelongsToCurrentActiveTrip($latestClosedCannotWaitState)) {
                $latestClosedCannotWaitState = null;
            }

            $announcements = Announcement::where('barangay_id', $user->barangay_id)
                ->where('is_active', true)
                ->latest('published_at')
                ->latest('id')
                ->get();

            $scheduleQuery = Schedule::with('route')
                ->where('barangay_id', $user->barangay_id)
                ->orderBy('departure_time');

            if ($selectedBus) {
                if ($selectedBus->route_id) {
                    $scheduleQuery->where('route_model_id', $selectedBus->route_id);
                } else {
                    $scheduleQuery->where('route_model_id', 0);
                }
            }

            $visibleSchedules = $scheduleQuery->get();

            $nextScheduleCandidate = $this->resolveNextScheduleCandidate($visibleSchedules);
            $nextSchedule = $nextScheduleCandidate['schedule'] ?? null;
            $nextScheduleDepartureLabel = $nextScheduleCandidate['departure_label'] ?? null;

            $recentFeedbackItems = StudentFeedback::where('student_id', $student->id)
                ->whereDoesntHave('dismissals', function ($query) use ($student) {
                    $query->where('student_id', $student->id)
                        ->whereColumn('student_feedback_dismissals.dismissed_status', 'student_feedback.status')
                        ->whereColumn('student_feedback_dismissals.dismissed_feedback_updated_at', 'student_feedback.updated_at');
                })
                ->latest('submitted_at')
                ->latest('id')
                ->limit(2)
                ->get();
        }

        return view('student.dashboard', compact(
            'student',
            'availableBuses',
            'selectedBus',
            'selectedBusHasRoute',
            'routeStartLat',
            'routeStartLng',
            'routeEndLat',
            'routeEndLng',
            'pickupPoints',
            'pickupPointsForMap',
            'activeWaitingState',
            'latestClosedCannotWaitState',
            'announcements',
            'visibleSchedules',
            'nextSchedule',
            'nextScheduleDepartureLabel',
            'recentFeedbackItems'
        ));
    }

    private function resolveNextScheduleCandidate($schedules): ?array
    {
        $now = Carbon::now();
        $candidates = collect();

        foreach ($schedules as $schedule) {
            for ($dayOffset = 0; $dayOffset < 7; $dayOffset++) {
                $serviceDate = $now->copy()->addDays($dayOffset);
                $dayColumn = strtolower($serviceDate->englishDayOfWeek);

                if (!(bool) $schedule->{$dayColumn}) {
                    continue;
                }

                $departureAt = $serviceDate->copy()->setTimeFromTimeString($schedule->departure_time);

                if ($departureAt->lessThan($now)) {
                    continue;
                }

                $candidates->push([
                    'schedule' => $schedule,
                    'departure_at' => $departureAt,
                    'departure_label' => $departureAt->isToday()
                        ? $departureAt->format('h:i A')
                        : $departureAt->format('D h:i A'),
                ]);
            }
        }

        return $candidates
            ->sortBy('departure_at')
            ->first();
    }

    public function dismissFeedback(StudentFeedback $feedback): RedirectResponse
    {
        $user = Auth::user();

        if ($user->role !== 'student') {
            abort(403, 'Unauthorized action.');
        }

        $student = Student::where('user_id', $user->id)->firstOrFail();

        if ((int) $feedback->student_id !== (int) $student->id) {
            abort(403, 'You can only dismiss your own feedback updates.');
        }

        StudentFeedbackDismissal::updateOrCreate(
            [
                'student_id' => $student->id,
                'student_feedback_id' => $feedback->id,
            ],
            [
                'dismissed_status' => $feedback->status,
                'dismissed_feedback_updated_at' => $feedback->updated_at,
                'dismissed_at' => now(),
            ]
        );

        return redirect()
            ->back()
            ->with('success', 'Feedback update hidden.');
    }

    public function waitingStateStatus(): JsonResponse
    {
        $user = Auth::user();

        if ($user->role !== 'student') {
            abort(403, 'Unauthorized action.');
        }

        $student = Student::where('user_id', $user->id)->firstOrFail();

        $activeWaitingState = StudentWaitingState::with(['bus', 'pickupPoint'])
            ->where('student_id', $student->id)
            ->where('is_active', true)
            ->latest('requested_at')
            ->first();

        $latestClosedCannotWaitState = StudentWaitingState::with(['bus', 'pickupPoint'])
            ->where('student_id', $student->id)
            ->where('driver_response', 'cannot_wait')
            ->where('is_active', false)
            ->latest('driver_responded_at')
            ->first();

        if (!$this->waitingStateBelongsToCurrentActiveTrip($latestClosedCannotWaitState)) {
            $latestClosedCannotWaitState = null;
        }

        return response()->json([
            'active_waiting_state' => $activeWaitingState ? [
                'id' => $activeWaitingState->id,
                'action_type' => $activeWaitingState->action_type,
                'action_label' => $activeWaitingState->action_type === 'wait_request'
                    ? 'Wait Request'
                    : 'I’m at the Pick-up Point',
                'bus_name' => $activeWaitingState->bus?->bus_name ?? '—',
                'pickup_point_id' => $activeWaitingState->pickup_point_id,
                'pickup_point_name' => $activeWaitingState->pickupPoint?->pickup_point_name ?? '—',
                'pickup_point_latitude' => $activeWaitingState->pickupPoint?->latitude,
                'pickup_point_longitude' => $activeWaitingState->pickupPoint?->longitude,
                'driver_response' => $activeWaitingState->driver_response,
                'driver_response_label' => match ($activeWaitingState->driver_response) {
                    'wait_5_minutes' => 'Wait 5 minutes',
                    'wait_10_minutes' => 'Wait 10 minutes',
                    'cannot_wait' => 'Cannot wait',
                    default => 'No response yet',
                },
            ] : null,
            'latest_closed_cannot_wait_state' => $latestClosedCannotWaitState ? [
                'id' => $latestClosedCannotWaitState->id,
                'bus_name' => $latestClosedCannotWaitState->bus?->bus_name ?? '—',
                'pickup_point_name' => $latestClosedCannotWaitState->pickupPoint?->pickup_point_name ?? '—',
                'driver_responded_at_timestamp' => optional($latestClosedCannotWaitState->driver_responded_at)?->timestamp,
            ] : null,
        ]);
    }

    private function waitingStateBelongsToCurrentActiveTrip(?StudentWaitingState $waitingState): bool
    {
        if (!$waitingState) {
            return false;
        }

        $activeTrip = Trip::where('barangay_id', $waitingState->barangay_id)
            ->where('bus_id', $waitingState->bus_id)
            ->where('route_model_id', $waitingState->route_model_id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->latest('id')
            ->first();

        if (!$activeTrip) {
            return false;
        }

        if ($waitingState->requested_at && $activeTrip->started_at) {
            return $waitingState->requested_at->greaterThanOrEqualTo($activeTrip->started_at);
        }

        return true;
    }
}
