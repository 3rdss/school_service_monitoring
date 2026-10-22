<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\BoardingLog;
use App\Models\Bus;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class MobileStudentDashboardController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== 'student') {
            abort(403, 'Only student accounts can access this mobile endpoint.');
        }

        $student = Student::where('user_id', $user->id)->first();

        if (!$student) {
            abort(404, 'Student profile not found.');
        }

        $isApproved = $student->status === 'approved'
            && (bool) $student->is_approved
            && (bool) $user->is_approved;

        $payload = [
            'student' => $this->studentPayload($student, $user),
            'dashboard' => [
                'can_use_actions' => $isApproved,
                'can_submit_waiting_actions' => $isApproved,
                'waiting_actions_message' => null,
                'approval_status' => $student->status,
                'current_status' => $isApproved
                    ? 'No Active Request'
                    : ($student->status === 'rejected' ? 'Registration Needs Changes' : 'Registration Under Review'),
                'status_message' => $isApproved
                    ? 'Student mobile dashboard data is available.'
                    : ($student->status === 'rejected'
                        ? 'Review the rejection reason and update your student registration form on the web.'
                        : 'Your registration is waiting for Company Admin review. You may review or correct your registration form on the web while it is pending.'),
                'rejection_reason' => $student->status === 'rejected' ? $student->rejection_reason : null,
                'registration_edit_path' => route('student.registration.edit', absolute: false),
            ],
            'active_waiting_state' => null,
            'latest_closed_cannot_wait_state' => null,
            'latest_boarding' => null,
            'available_buses' => [],
            'visible_schedules' => [],
            'next_schedule' => null,
            'announcements' => [],
        ];

        if (!$isApproved) {
            return response()->json($payload);
        }

        $availableBuses = Bus::with(['route', 'driver'])
            ->where('barangay_id', $user->barangay_id)
            ->where('status', 'available')
            ->orderBy('bus_name')
            ->get();

        $activeTripBusIds = Trip::where('barangay_id', $user->barangay_id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->pluck('bus_id')
            ->map(fn ($busId): int => (int) $busId)
            ->all();

        $visibleSchedules = Schedule::with('route')
            ->where('barangay_id', $user->barangay_id)
            ->orderBy('departure_time')
            ->get();

        $announcements = Announcement::where('barangay_id', $user->barangay_id)
            ->where('is_active', true)
            ->latest('published_at')
            ->latest('id')
            ->get();

        $activeWaitingState = StudentWaitingState::with(['bus', 'pickupPoint'])
            ->where('student_id', $student->id)
            ->where('is_active', true)
            ->latest('requested_at')
            ->first();

        $latestClosedCannotWaitState = StudentWaitingState::with(['bus', 'pickupPoint'])
            ->where('student_id', $student->id)
            ->where('is_active', false)
            ->latest('requested_at')
            ->latest('id')
            ->first();

        if ($latestClosedCannotWaitState?->driver_response !== 'cannot_wait') {
            $latestClosedCannotWaitState = null;
        }

        if ($activeWaitingState) {
            $latestClosedCannotWaitState = null;
        }

        $latestBoarding = BoardingLog::with(['bus', 'route', 'pickupPoint'])
            ->where('student_id', $student->id)
            ->latest('boarded_at')
            ->latest('id')
            ->first();

        $hasBoardedActiveTrip = BoardingLog::where('student_id', $student->id)
            ->where('boarding_status', 'boarded')
            ->whereHas('trip', function ($query) {
                $query->where('trip_status', 'active')
                    ->whereNull('ended_at');
            })
            ->exists();

        $selectedBusHasActiveTrip = $student->selected_bus_id !== null
            && Trip::where('barangay_id', $user->barangay_id)
                ->where('bus_id', $student->selected_bus_id)
                ->where('trip_status', 'active')
                ->whereNull('ended_at')
                ->exists();

        $nextScheduleCandidate = $this->resolveNextScheduleCandidate($visibleSchedules);

        $payload['dashboard'] = [
            'can_use_actions' => true,
            'can_submit_waiting_actions' => $selectedBusHasActiveTrip && !$hasBoardedActiveTrip,
            'waiting_actions_message' => !$selectedBusHasActiveTrip
                ? 'Wait Request and I\'m Here are available only while the selected Bus has an active trip.'
                : ($hasBoardedActiveTrip
                    ? 'You have already boarded the active trip. Wait Request and I\'m Here will be available again after the trip ends.'
                    : null),
            'approval_status' => $student->status,
            'current_status' => $this->currentStatusLabel($activeWaitingState, $latestClosedCannotWaitState),
            'status_message' => 'Student mobile dashboard data is available.',
            'rejection_reason' => null,
            'registration_edit_path' => route('student.registration.edit', absolute: false),
        ];
        $payload['active_waiting_state'] = $this->waitingStatePayload($activeWaitingState);
        $payload['latest_closed_cannot_wait_state'] = $this->closedCannotWaitPayload($latestClosedCannotWaitState);
        $payload['latest_boarding'] = $this->boardingPayload($latestBoarding);
        $payload['available_buses'] = $availableBuses
            ->map(fn (Bus $bus): array => $this->busPayload(
                $bus,
                in_array((int) $bus->id, $activeTripBusIds, true)
            ))
            ->values()
            ->all();
        $payload['visible_schedules'] = $visibleSchedules->map(fn (Schedule $schedule): array => $this->schedulePayload($schedule))->values()->all();
        $payload['next_schedule'] = isset($nextScheduleCandidate['schedule'])
            ? array_merge(
                $this->schedulePayload($nextScheduleCandidate['schedule']),
                ['departure_label' => $nextScheduleCandidate['departure_label']]
            )
            : null;
        $payload['announcements'] = $announcements->map(fn (Announcement $announcement): array => $this->announcementPayload($announcement))->values()->all();

        return response()->json($payload);
    }

    private function studentPayload(Student $student, $user): array
    {
        return [
            'id' => $student->id,
            'user_id' => $user->id,
            'full_name' => $student->full_name,
            'student_id_number' => $student->student_id_number,
            'course' => $student->course,
            'year_level' => $student->year_level,
            // Additive: legacy rows without a level are College; grade_level is null for College.
            'education_level' => $student->education_level ?? 'college',
            'grade_level' => $student->grade_level,
            'email' => $student->email,
            'contact_number' => $student->contact_number,
            'barangay_id' => $student->barangay_id,
            'selected_bus_id' => $student->selected_bus_id,
            'approval_status' => $student->status,
            'is_approved' => (bool) $student->is_approved,
        ];
    }

    private function busPayload(Bus $bus, bool $hasActiveTrip): array
    {
        return [
            'id' => $bus->id,
            'bus_name' => $bus->bus_name,
            'plate_number' => $bus->plate_number,
            'status' => $bus->status,
            'has_active_trip' => $hasActiveTrip,
            'route' => $bus->route ? [
                'id' => $bus->route->id,
                'route_name' => $bus->route->route_name,
            ] : null,
            'driver' => $bus->driver ? [
                'id' => $bus->driver->id,
                'full_name' => $bus->driver->full_name,
            ] : null,
        ];
    }

    private function schedulePayload(Schedule $schedule): array
    {
        return [
            'id' => $schedule->id,
            'schedule_name' => $schedule->schedule_name,
            'trip_direction' => $schedule->trip_direction,
            'trip_direction_label' => $this->tripDirectionLabel($schedule->trip_direction),
            'departure_time' => Carbon::parse($schedule->departure_time)->format('H:i:s'),
            'departure_time_label' => Carbon::parse($schedule->departure_time)->format('h:i A'),
            'arrival_time' => Carbon::parse($schedule->arrival_time)->format('H:i:s'),
            'arrival_time_label' => Carbon::parse($schedule->arrival_time)->format('h:i A'),
            'days' => $this->activeDays($schedule),
            'route' => $schedule->route ? [
                'id' => $schedule->route->id,
                'route_name' => $schedule->route->route_name,
            ] : null,
        ];
    }

    private function announcementPayload(Announcement $announcement): array
    {
        return [
            'id' => $announcement->id,
            'title' => $announcement->title,
            'message' => $announcement->message,
            'published_at' => optional($announcement->published_at)?->toIso8601String(),
            'published_date_label' => optional($announcement->published_at)?->format('M d'),
        ];
    }

    private function waitingStatePayload(?StudentWaitingState $waitingState): ?array
    {
        if (!$waitingState) {
            return null;
        }

        return [
            'id' => $waitingState->id,
            'action_type' => $waitingState->action_type,
            'action_label' => $waitingState->action_type === 'wait_request'
                ? 'Wait Request'
                : "I'm at the Pick-up Point",
            'bus' => $waitingState->bus ? [
                'id' => $waitingState->bus->id,
                'bus_name' => $waitingState->bus->bus_name,
            ] : null,
            'pickup_point' => $waitingState->pickupPoint ? [
                'id' => $waitingState->pickupPoint->id,
                'pickup_point_name' => $waitingState->pickupPoint->pickup_point_name,
                'latitude' => $waitingState->pickupPoint->latitude,
                'longitude' => $waitingState->pickupPoint->longitude,
            ] : null,
            'driver_response' => $waitingState->driver_response,
            'driver_response_label' => $waitingState->action_type === 'im_here'
                ? 'At pickup point'
                : $this->driverResponseLabel($waitingState->driver_response),
            'requested_at' => optional($waitingState->requested_at)?->toIso8601String(),
        ];
    }

    private function closedCannotWaitPayload(?StudentWaitingState $waitingState): ?array
    {
        if (!$waitingState) {
            return null;
        }

        return [
            'id' => $waitingState->id,
            'bus_name' => $waitingState->bus?->bus_name,
            'pickup_point_name' => $waitingState->pickupPoint?->pickup_point_name,
            'driver_responded_at' => optional($waitingState->driver_responded_at)?->toIso8601String(),
            'driver_responded_at_timestamp' => optional($waitingState->driver_responded_at)?->timestamp,
        ];
    }

    private function boardingPayload(?BoardingLog $boardingLog): ?array
    {
        if (!$boardingLog) {
            return null;
        }

        return [
            'id' => $boardingLog->id,
            'boarding_status' => $boardingLog->boarding_status,
            'scan_source' => $boardingLog->scan_source,
            'boarded_at' => optional($boardingLog->boarded_at)?->toIso8601String(),
            'boarded_at_label' => optional($boardingLog->boarded_at)?->format('M d, Y h:i A'),
            'bus_name' => $boardingLog->bus?->bus_name,
            'route_name' => $boardingLog->route?->route_name,
            'pickup_point_name' => $boardingLog->pickupPoint?->pickup_point_name,
        ];
    }

    private function currentStatusLabel(?StudentWaitingState $activeWaitingState, ?StudentWaitingState $latestClosedCannotWaitState): string
    {
        if ($activeWaitingState) {
            return $activeWaitingState->action_type === 'wait_request'
                ? 'Wait Request Active'
                : "I'm Here Active";
        }

        if ($latestClosedCannotWaitState) {
            return 'Driver Cannot Wait';
        }

        return 'No Active Request';
    }

    private function activeDays(Schedule $schedule): array
    {
        return collect([
            'monday' => 'Mon',
            'tuesday' => 'Tue',
            'wednesday' => 'Wed',
            'thursday' => 'Thu',
            'friday' => 'Fri',
            'saturday' => 'Sat',
            'sunday' => 'Sun',
        ])->filter(fn (string $label, string $column): bool => (bool) $schedule->{$column})
            ->values()
            ->all();
    }

    private function tripDirectionLabel(?string $direction): string
    {
        return match ($direction) {
            'outbound' => 'Morning Pickup - Barangay to School',
            'return' => 'Afternoon Return - School to Barangay',
            default => 'Not specified',
        };
    }

    private function driverResponseLabel(?string $driverResponse): string
    {
        return match ($driverResponse) {
            'wait_5_minutes' => 'Wait 5 minutes',
            'wait_10_minutes' => 'Wait 10 minutes',
            'cannot_wait' => 'Cannot wait',
            default => 'No response yet',
        };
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

}
