<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\BoardingLog;
use App\Models\Bus;
use App\Models\PickupPoint;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\StudentFeedback;
use App\Models\StudentFeedbackDismissal;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use App\Services\StudentWaitingStateLifecycleService;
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
        $hasBoardedActiveTrip = false;
        $selectedBusHasActiveTrip = false;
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

            $selectedBusId = null;
            $hasBusSelectionQuery = $request->query->has('bus_id');

            if ($hasBusSelectionQuery) {
                $selectedBusId = $request->query('bus_id');

                if (blank($selectedBusId)) {
                    $request->session()->forget('student.selected_bus_id');
                    $student->forceFill(['selected_bus_id' => null])->save();
                }
            } else {
                $selectedBusId = $student->selected_bus_id
                    ?? $request->session()->get('student.selected_bus_id');
            }

            if ($selectedBusId) {
                $selectedBus = Bus::with(['route', 'driver'])
                    ->where('barangay_id', $user->barangay_id)
                    ->where('status', 'available')
                    ->where('id', $selectedBusId)
                    ->first();

                if ($selectedBus) {
                    $request->session()->put('student.selected_bus_id', $selectedBus->id);
                    if ((int) $student->selected_bus_id !== (int) $selectedBus->id) {
                        $student->forceFill(['selected_bus_id' => $selectedBus->id])->save();
                    }

                    if ($selectedBus->route_id) {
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

                    $selectedBusHasActiveTrip = Trip::where('barangay_id', $user->barangay_id)
                        ->where('bus_id', $selectedBus->id)
                        ->where('trip_status', 'active')
                        ->whereNull('ended_at')
                        ->exists();
                } else {
                    $request->session()->forget('student.selected_bus_id');
                    $student->forceFill(['selected_bus_id' => null])->save();
                }
            }

            app(StudentWaitingStateLifecycleService::class)->reconcileDueForStudent($student->id);

            $activeWaitingState = StudentWaitingState::with(['bus', 'pickupPoint'])
                ->withCount(['messages as unread_message_count' => fn ($query) => $query->where('sender_user_id', '!=', $user->id)->whereNull('read_at')])
                ->where('student_id', $student->id)
                ->where('is_active', true)
                ->latest('requested_at')
                ->first();

            $latestWaitingState = StudentWaitingState::with(['bus', 'pickupPoint'])
                ->where('student_id', $student->id)
                ->latest('requested_at')
                ->latest('id')
                ->first();

            $latestClosedCannotWaitState = !$activeWaitingState
                && !$latestWaitingState?->is_active
                && $latestWaitingState?->driver_response === 'cannot_wait'
                    ? $latestWaitingState
                    : null;

            $hasBoardedActiveTrip = BoardingLog::where('student_id', $student->id)
                ->where('boarding_status', 'boarded')
                ->whereHas('trip', function ($query) {
                    $query->where('trip_status', 'active')
                        ->whereNull('ended_at');
                })
                ->exists();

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
            'hasBoardedActiveTrip',
            'selectedBusHasActiveTrip',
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

        if ((int) $feedback->barangay_id !== (int) $user->barangay_id) {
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

    public function waitingStateStatus(Request $request): JsonResponse
    {
        $user = Auth::user();

        if ($user->role !== 'student') {
            abort(403, 'Unauthorized action.');
        }

        $student = Student::where('user_id', $user->id)->firstOrFail();
        $waitingLifecycle = app(StudentWaitingStateLifecycleService::class);
        $waitingLifecycle->reconcileDueForStudent($student->id);

        $activeWaitingState = StudentWaitingState::with(['bus', 'pickupPoint'])
            ->withCount(['messages as unread_message_count' => fn ($query) => $query->where('sender_user_id', '!=', $user->id)->whereNull('read_at')])
            ->where('student_id', $student->id)
            ->where('is_active', true)
            ->latest('requested_at')
            ->first();

        $latestWaitingState = StudentWaitingState::with(['bus', 'pickupPoint'])
            ->where('student_id', $student->id)
            ->latest('requested_at')
            ->latest('id')
            ->first();

        $latestClosedCannotWaitState = !$activeWaitingState
            && !$latestWaitingState?->is_active
            && $latestWaitingState?->driver_response === 'cannot_wait'
                ? $latestWaitingState
                : null;

        $latestClosedExpiredState = !$activeWaitingState
            && !$latestWaitingState?->is_active
            && $latestWaitingState?->lifecycle_status === StudentWaitingStateLifecycleService::STATUS_EXPIRED
                ? $latestWaitingState
                : null;

        $hasBoardedActiveTrip = BoardingLog::where('student_id', $student->id)
            ->where('boarding_status', 'boarded')
            ->whereHas('trip', function ($query) {
                $query->where('trip_status', 'active')
                    ->whereNull('ended_at');
            })
            ->exists();

        $selectedBusId = $request->session()->get('student.selected_bus_id');
        $hasActiveTrip = $selectedBusId !== null && Trip::where('barangay_id', $user->barangay_id)
            ->where('bus_id', $selectedBusId)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->exists();

        return response()->json([
            'has_active_trip' => $hasActiveTrip,
            'can_submit_waiting_actions' => $hasActiveTrip && !$hasBoardedActiveTrip,
            'waiting_actions_message' => !$hasActiveTrip
                ? 'Wait Request and I\'m Here will be available when the selected Bus starts a Trip.'
                : ($hasBoardedActiveTrip
                    ? 'You have already boarded the active trip. Wait Request and I\'m Here will be available again after the trip ends.'
                    : null),
            'active_waiting_state' => $activeWaitingState ? [
                'id' => $activeWaitingState->id,
                'bus_id' => $activeWaitingState->bus_id,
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
                ...$waitingLifecycle->payload($activeWaitingState),
                'unread_message_count' => (int) $activeWaitingState->unread_message_count,
            ] : null,
            'latest_closed_cannot_wait_state' => $latestClosedCannotWaitState ? [
                'id' => $latestClosedCannotWaitState->id,
                'bus_name' => $latestClosedCannotWaitState->bus?->bus_name ?? '—',
                'pickup_point_name' => $latestClosedCannotWaitState->pickupPoint?->pickup_point_name ?? '—',
                'driver_responded_at_timestamp' => optional($latestClosedCannotWaitState->driver_responded_at)?->timestamp,
            ] : null,
            'latest_closed_expired_state' => $latestClosedExpiredState ? [
                'id' => $latestClosedExpiredState->id,
                'bus_name' => $latestClosedExpiredState->bus?->bus_name ?? '—',
                'pickup_point_name' => $latestClosedExpiredState->pickupPoint?->pickup_point_name ?? '—',
                'completed_at_timestamp' => optional($latestClosedExpiredState->completed_at)?->timestamp,
            ] : null,
        ]);
    }

}
