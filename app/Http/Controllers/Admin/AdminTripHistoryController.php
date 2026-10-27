<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BoardingLog;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\OverspeedEvent;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminTripHistoryController extends Controller
{
    // Each table on the page shows 10 rows at a time; the print lists every row.
    private const ROWS_PER_PAGE = 10;

    // Boardings already appear in the Daily Student Summary, so the Activity Logs leave boarding scans out.
    private const BOARDING_SCAN_ACTIONS = ['manual_boarding_logged', 'qr_boarding_validated', 'qr_boarding_failed'];

    // These audit entries are rebuilt from their own records (Trip times, Wait Request records with a Trip,
    // overspeed records), which are complete and Trip-linked, so the audit copies are not listed twice.
    private const REBUILT_ACTIONS = [
        'trip_started', 'trip_ended', 'overspeed_detected',
        'wait_request', 'im_here', 'driver_wait_response',
        'waiting_state_auto_closed_cannot_wait', 'waiting_state_done', 'waiting_state_cleared',
    ];

    public function index(Request $request): View
    {
        $user = Auth::user();
        $barangayId = (int) $user->barangay_id;
        $filters = $this->validatedFilters($request);

        $summary = $this->paginateRows($this->summaryRows($barangayId, $filters), 'summary_page', $request);
        $waits = $this->paginateRows($this->waitRows($barangayId, $filters), 'waits_page', $request);
        $activity = $this->paginateRows($this->activityRows($barangayId, $filters), 'activity_page', $request);

        $buses = Bus::where('barangay_id', $barangayId)->orderBy('bus_name')->get();
        $drivers = Driver::where('barangay_id', $barangayId)->orderBy('full_name')->get();
        $busDriverPairs = $this->busDriverPairs($drivers);

        $periodSummary = $this->periodSummary($barangayId, $filters);
        $quickRanges = $this->quickRanges();

        return view('admin.trip-history.index', compact(
            'summary',
            'waits',
            'activity',
            'buses',
            'drivers',
            'busDriverPairs',
            'filters',
            'periodSummary',
            'quickRanges',
        ));
    }

    public function daily(Request $request, string $date): View
    {
        $validatedDate = Validator::make(['date' => $date], [
            'date' => ['required', 'date_format:Y-m-d'],
        ])->validate()['date'];

        $user = Auth::user();
        $filters = $this->validatedFilters($request);
        $trips = $this->loadReportDetails(
            $this->filteredTripsQuery((int) $user->barangay_id, $filters, $validatedDate),
            (int) $user->barangay_id,
        )
            ->orderBy('trip_direction')
            ->orderBy('started_at')
            ->orderBy('id')
            ->get();
        $dailyBoardingSummary = $this->dailyBoardingSummary($trips, $filters['trip_direction']);

        $waitingStates = $this->linkedWaitingStates($trips, (int) $user->barangay_id);

        $auditLogs = $this->linkedAuditLogs($trips, (int) $user->barangay_id);

        return view('admin.trip-history.daily', compact('validatedDate', 'trips', 'waitingStates', 'auditLogs', 'filters', 'dailyBoardingSummary'));
    }

    /** The same tables as the page, with every matching row (no paging), laid out for A4 landscape. */
    public function print(Request $request): View
    {
        $user = Auth::user();
        $barangayId = (int) $user->barangay_id;
        $filters = $this->validatedFilters($request);
        $date = $this->validatedExactDate($request);

        if ($date !== null) {
            $filters['date_from'] = $date;
            $filters['date_to'] = $date;
        }

        $summary = $this->summaryRows($barangayId, $filters);
        $waits = $this->waitRows($barangayId, $filters);
        $activity = $this->activityRows($barangayId, $filters);
        $periodSummary = $this->periodSummary($barangayId, $filters);
        $coverage = $this->coverageLabel($filters);
        $selectedBusName = $filters['bus_id'] === null
            ? 'All Buses'
            : (Bus::withTrashed()->where('barangay_id', $barangayId)->whereKey($filters['bus_id'])->value('bus_name') ?? 'Selected Bus');
        $selectedDriverName = $filters['driver_id'] === null
            ? 'All Drivers'
            : (Driver::withTrashed()->where('barangay_id', $barangayId)->whereKey($filters['driver_id'])->value('full_name') ?? 'Selected Driver');
        $companyName = $user->barangay?->name ?? 'Assigned Company';
        $generatedAt = now('Asia/Manila');

        return view('admin.trip-history.print', compact(
            'summary',
            'waits',
            'activity',
            'periodSummary',
            'coverage',
            'filters',
            'selectedBusName',
            'selectedDriverName',
            'companyName',
            'generatedAt',
        ));
    }

    public function show($id)
    {
        $user = Auth::user();
        $barangayId = (int) $user->barangay_id;

        $trip = $this->loadReportDetails(Trip::where('id', $id)->where('barangay_id', $barangayId), $barangayId)
            ->firstOrFail();

        return view('admin.trip-history.show', compact('trip'));
    }

    /**
     * @return array{date_from: ?string, date_to: ?string, bus_id: ?int, driver_id: ?int, trip_direction: string, student: ?string}
     */
    private function validatedFilters(Request $request): array
    {
        $filters = $request->validate([
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => [
                'nullable',
                'date_format:Y-m-d',
                function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                    if ($value && $request->filled('date_from') && $value < $request->input('date_from')) {
                        $fail('The end date must be on or after the start date.');
                    }
                },
            ],
            'bus_id' => ['nullable', 'integer', 'min:1'],
            'driver_id' => ['nullable', 'integer', 'min:1'],
            'trip_direction' => ['nullable', 'in:both,outbound,return'],
            'student' => ['nullable', 'string', 'max:100'],
        ]);

        $student = trim((string) ($filters['student'] ?? ''));

        return [
            'date_from' => $filters['date_from'] ?? null,
            'date_to' => $filters['date_to'] ?? null,
            'bus_id' => isset($filters['bus_id']) ? (int) $filters['bus_id'] : null,
            'driver_id' => isset($filters['driver_id']) ? (int) $filters['driver_id'] : null,
            'trip_direction' => $filters['trip_direction'] ?? 'both',
            'student' => $student === '' ? null : $student,
        ];
    }

    private function validatedExactDate(Request $request): ?string
    {
        return $request->validate(['date' => ['nullable', 'date_format:Y-m-d']])['date'] ?? null;
    }

    private function filteredTripsQuery(int $barangayId, array $filters, ?string $exactDate = null): Builder
    {
        $query = Trip::query()
            ->where('barangay_id', $barangayId);

        if ($exactDate !== null) {
            $query->whereDate('started_at', $exactDate);
        } elseif ($filters['date_from'] && $filters['date_to']) {
            $query->whereDate('started_at', '>=', $filters['date_from'])
                ->whereDate('started_at', '<=', $filters['date_to']);
        } elseif ($filters['date_from']) {
            $query->whereDate('started_at', $filters['date_from']);
        } elseif ($filters['date_to']) {
            $query->whereDate('started_at', $filters['date_to']);
        }

        if ($filters['bus_id'] !== null) {
            $query->where('bus_id', $filters['bus_id']);
        }

        if ($filters['driver_id'] !== null) {
            $query->where('driver_id', $filters['driver_id']);
        }

        if ($filters['trip_direction'] !== 'both') {
            $query->where('trip_direction', $filters['trip_direction']);
        }

        return $query;
    }

    /** Matches a Student by name or Student ID; archived Students still match their history. */
    private function matchingStudentIds(int $barangayId, string $term): Collection
    {
        $like = '%'.$term.'%';

        return Student::withTrashed()
            ->where('barangay_id', $barangayId)
            ->where(fn (Builder $query) => $query->where('full_name', 'like', $like)->orWhere('student_id_number', 'like', $like))
            ->pluck('id');
    }

    /** One row per confirmed boarding on a matching Trip: newest service date first, then in boarding order. */
    private function boardingRowsQuery(int $barangayId, array $filters): Builder
    {
        return BoardingLog::query()
            ->where('barangay_id', $barangayId)
            ->where('boarding_status', 'boarded')
            ->whereIn('trip_id', $this->filteredTripsQuery($barangayId, $filters)->select('id'))
            ->when($filters['student'] !== null, fn (Builder $query) => $query->whereIn('student_id', $this->matchingStudentIds($barangayId, $filters['student'])))
            ->with([
                'trip' => fn ($relation) => $relation->where('barangay_id', $barangayId)->with($this->tripLabelRelations($barangayId)),
                'student' => fn ($relation) => $relation->withTrashed()->where('barangay_id', $barangayId),
                'pickupPoint' => fn ($relation) => $relation->withTrashed()->where('barangay_id', $barangayId),
            ])
            ->orderByDesc(Trip::selectRaw('DATE(started_at)')->whereColumn('trips.id', 'boarding_logs.trip_id'))
            ->orderBy('boarded_at')
            ->orderBy('id');
    }

    /** Bus, Driver and Route names for history, including archived (soft-deleted) records of the same Company. */
    private function tripLabelRelations(int $barangayId): array
    {
        return [
            'bus' => fn ($relation) => $relation->withTrashed()->where('barangay_id', $barangayId),
            'driver' => fn ($relation) => $relation->withTrashed()->where('barangay_id', $barangayId)
                ->with(['user' => fn ($userRelation) => $userRelation->withTrashed()->where('barangay_id', $barangayId)]),
            'route' => fn ($relation) => $relation->withTrashed()->where('barangay_id', $barangayId),
        ];
    }

    private function paginateRows(Collection $rows, string $pageName, Request $request): LengthAwarePaginator
    {
        // A page past the end (for example after the filters narrowed the rows) shows the last page, not an empty table.
        $lastPage = max(1, (int) ceil($rows->count() / self::ROWS_PER_PAGE));
        $page = min(LengthAwarePaginator::resolveCurrentPage($pageName), $lastPage);

        return new LengthAwarePaginator(
            $rows->forPage($page, self::ROWS_PER_PAGE)->values(),
            $rows->count(),
            self::ROWS_PER_PAGE,
            $page,
            ['path' => $request->url(), 'pageName' => $pageName, 'query' => $request->query()],
        );
    }

    /**
     * One row per Student per service date, built from every confirmed boarding on the matching Trips.
     * Each Trip lists every boarding with its own Bus and Driver, because a Student can ride a different
     * Bus in the morning and the afternoon, or board more than once in a Trip. A Student with no boarding
     * on a date is not listed: this summarizes recorded boardings, not attendance.
     */
    private function summaryRows(int $barangayId, array $filters): Collection
    {
        $boardingLogs = $this->boardingRowsQuery($barangayId, $filters)->get();
        $rows = [];

        foreach ($boardingLogs as $log) {
            $trip = $log->trip;
            if (!$trip) {
                continue;
            }

            $serviceDate = $trip->started_at->toDateString();
            $key = $serviceDate.'|'.($log->student ? 'student-'.$log->student_id : 'unavailable-'.$log->id);
            $studentName = $log->student?->full_name ?? 'Student unavailable';

            $rows[$key] ??= [
                'service_date' => $serviceDate,
                'sort_name' => mb_strtolower($studentName),
                'date' => $trip->started_at->format('M d, Y'),
                'student' => $studentName,
                'Morning' => [],
                'Afternoon' => [],
            ];
            // Boardings arrive in boarding order, so each session's list is already in time order.
            $rows[$key][$this->tripSession($trip)][] = [
                'time' => $log->boarded_at?->format('g:i A') ?? 'Time not recorded',
                'trip_id' => $trip->id,
                'pickup' => $log->pickupPoint?->pickup_point_name ?? 'Not recorded',
                'bus' => $trip->bus?->bus_name ?? 'Bus unavailable',
                'driver' => $this->driverLabel($trip->driver),
            ];
        }

        return collect($rows)
            ->map(function (array $row): array {
                $row['buses'] = $this->perTripValues($row, 'bus');
                $row['drivers'] = $this->perTripValues($row, 'driver');
                $row['status'] = match (true) {
                    $row['Morning'] !== [] && $row['Afternoon'] !== [] => 'Both Trips',
                    $row['Morning'] !== [] => 'Morning only',
                    default => 'Afternoon only',
                };

                return $row;
            })
            ->sort(fn (array $a, array $b): int => [$b['service_date'], $a['sort_name']] <=> [$a['service_date'], $b['sort_name']])
            ->values()
            ->map(fn (array $row): array => array_diff_key($row, ['service_date' => true, 'sort_name' => true]));
    }

    /**
     * The Bus (or Driver) values of one summary row: one value when it is the same for every boarding that day,
     * otherwise each value with its Trip (for example "San Isidro Bus #3 (Morning)").
     *
     * @return list<string>
     */
    private function perTripValues(array $row, string $field): array
    {
        $byTrip = [];
        foreach (['Morning', 'Afternoon'] as $trip) {
            foreach ($row[$trip] as $entry) {
                $byTrip[$trip][$entry[$field]] = true;
            }
        }

        $distinct = array_unique(array_merge(...array_map('array_keys', array_values($byTrip) ?: [[]])));
        if (count($distinct) <= 1) {
            return array_values($distinct);
        }

        $values = [];
        foreach ($byTrip as $trip => $names) {
            foreach (array_keys($names) as $name) {
                $values[] = $name.' ('.$trip.')';
            }
        }

        return $values;
    }

    /**
     * One row per Wait Request on a matching Trip (the same requests the Period Summary counts), newest service
     * date first and in request order within a date. "I'm Here" updates stay in the Trip Activity Logs.
     */
    private function waitRows(int $barangayId, array $filters): Collection
    {
        return StudentWaitingState::query()
            ->where('barangay_id', $barangayId)
            ->where('action_type', 'wait_request')
            ->whereIn('trip_id', $this->filteredTripsQuery($barangayId, $filters)->select('id'))
            ->when($filters['student'] !== null, fn (Builder $query) => $query->whereIn('student_id', $this->matchingStudentIds($barangayId, $filters['student'])))
            ->with([
                'trip' => fn ($relation) => $relation->where('barangay_id', $barangayId)->with($this->tripLabelRelations($barangayId)),
                'student' => fn ($relation) => $relation->withTrashed()->where('barangay_id', $barangayId),
                'pickupPoint' => fn ($relation) => $relation->withTrashed()->where('barangay_id', $barangayId),
            ])
            ->orderByDesc(Trip::selectRaw('DATE(started_at)')->whereColumn('trips.id', 'student_waiting_states.trip_id'))
            ->orderBy('requested_at')
            ->orderBy('id')
            ->get()
            ->map(fn (StudentWaitingState $state): array => [
                'trip_id' => $state->trip_id,
                'student' => $state->student?->full_name ?? 'Student unavailable',
                'date' => $state->trip?->started_at?->format('M d, Y') ?? $state->requested_at?->format('M d, Y') ?? 'Not recorded',
                'trip' => $state->trip ? $this->tripSession($state->trip) : 'Not recorded',
                'bus' => $state->trip?->bus?->bus_name ?? 'Bus unavailable',
                'driver' => $this->driverLabel($state->trip?->driver),
                'pickup_point' => $state->pickupPoint?->pickup_point_name ?? 'Not recorded',
                'response' => $state->driver_response !== null ? $this->driverResponseDetails($state->driver_response) : 'No response',
                'response_time' => $state->driver_responded_at?->format('g:i A') ?? '',
            ]);
    }

    /**
     * Trip lifecycle events for the matching Trips, newest service date first and in time order within a date:
     * Trip start and end, Wait Requests and Driver Responses, overspeed alerts, and other Trip system events.
     * With a Student search, only Trips that Student boarded or asked to wait on are included, and only that
     * Student's Wait Requests are listed.
     */
    private function activityRows(int $barangayId, array $filters): Collection
    {
        $trips = $this->filteredTripsQuery($barangayId, $filters)
            ->with($this->tripLabelRelations($barangayId))
            ->get();
        $studentIds = $filters['student'] !== null ? $this->matchingStudentIds($barangayId, $filters['student']) : null;

        if ($studentIds !== null) {
            $studentTripIds = BoardingLog::where('barangay_id', $barangayId)
                ->where('boarding_status', 'boarded')
                ->whereIn('student_id', $studentIds)
                ->whereIn('trip_id', $trips->pluck('id'))
                ->pluck('trip_id')
                ->merge(StudentWaitingState::where('barangay_id', $barangayId)
                    ->whereIn('student_id', $studentIds)
                    ->whereIn('trip_id', $trips->pluck('id'))
                    ->pluck('trip_id'))
                ->unique();
            $trips = $trips->whereIn('id', $studentTripIds)->values();
        }

        if ($trips->isEmpty()) {
            return collect();
        }

        $tripIds = $trips->pluck('id');
        $tripsById = $trips->keyBy('id');
        $rows = collect();
        // $sortAt places an event that has no usable time of its own: a Driver Response without a response
        // time sorts right after its Wait Request, and an end time recorded before the start time stays right
        // after the start. The shown date and time are always the recorded ones ("Not recorded" when missing).
        $add = function (Trip $trip, ?Carbon $at, string $action, string $details, bool $alert = false, ?Carbon $sortAt = null) use ($rows): void {
            $sortAt ??= $at ?? $trip->started_at;
            $rows->push([
                'service_date' => $trip->started_at->toDateString(),
                'sort_at' => $sortAt->getTimestamp(),
                'sequence' => $rows->count(),
                'date' => ($at ?? $sortAt)->format('M d, Y'),
                'time' => $at?->format('g:i A') ?? 'Not recorded',
                'trip_id' => $trip->id,
                'bus' => $trip->bus?->bus_name ?? 'Bus unavailable',
                'driver' => $this->driverLabel($trip->driver),
                'action' => $action,
                'details' => $details,
                'alert' => $alert,
            ]);
        };

        foreach ($trips as $trip) {
            $session = $this->tripSession($trip);
            $add($trip, $trip->started_at, 'Started '.$session.' Trip', 'Route: '.($trip->route?->route_name ?? 'Not recorded'));

            if ($trip->ended_at !== null) {
                $duration = $this->tripDurationMinutes($trip);
                $add($trip, $trip->ended_at, 'Ended '.$session.' Trip', $duration === null
                    ? 'End time is before the start time; this Trip needs review.'
                    : 'Trip completed in '.$duration.' '.($duration === 1 ? 'min' : 'mins'), false, $duration === null ? $trip->started_at : null);
            }
        }

        StudentWaitingState::with([
            'student' => fn ($relation) => $relation->withTrashed()->where('barangay_id', $barangayId),
            'pickupPoint' => fn ($relation) => $relation->withTrashed()->where('barangay_id', $barangayId),
        ])
            ->where('barangay_id', $barangayId)
            ->whereIn('trip_id', $tripIds)
            ->when($studentIds !== null, fn (Builder $query) => $query->whereIn('student_id', $studentIds))
            ->get()
            ->each(function (StudentWaitingState $state) use ($tripsById, $add): void {
                $trip = $tripsById->get($state->trip_id);
                $studentName = $state->student?->full_name ?? 'Student unavailable';
                $isWaitRequest = $state->action_type === 'wait_request';

                $add($trip, $state->requested_at, $isWaitRequest ? 'Wait Request Received' : "I'm Here Received",
                    'From Student: '.$studentName.' (Stop: '.($state->pickupPoint?->pickup_point_name ?? 'Not recorded').')');

                if ($state->driver_response !== null) {
                    $add($trip, $state->driver_responded_at, 'Driver Response',
                        $this->driverResponseDetails($state->driver_response).' · Student: '.$studentName, false, $state->requested_at);
                }
            });

        OverspeedEvent::where('barangay_id', $barangayId)
            ->whereIn('trip_id', $tripIds)
            ->get()
            ->each(fn (OverspeedEvent $event) => $add($tripsById->get($event->trip_id), $event->detected_at, 'System Alert',
                'Overspeed Triggered (Speed: '.$this->speed($event->detected_speed_kmh).' km/h, Limit: '.$this->speed($event->speed_limit_kmh).' km/h)', true));

        // Other Trip events, such as departures and direction corrections.
        AuditLog::where('barangay_id', $barangayId)
            ->whereIn('trip_id', $tripIds)
            ->whereNotIn('action_type', [...self::BOARDING_SCAN_ACTIONS, ...self::REBUILT_ACTIONS])
            ->with(['trip'])
            ->get()
            ->each(fn (AuditLog $log) => $add($tripsById->get($log->trip_id), $log->logged_at, $log->action_taken_label,
                $log->action_type === 'trip_direction_corrected' ? (string) $log->description : ''));

        return $rows
            ->sort(fn (array $a, array $b): int => [$b['service_date'], $a['sort_at'], $a['sequence']] <=> [$a['service_date'], $b['sort_at'], $b['sequence']])
            ->values()
            ->map(fn (array $row): array => array_diff_key($row, array_flip(['service_date', 'sort_at', 'sequence'])));
    }

    private function driverResponseDetails(string $response): string
    {
        return match ($response) {
            'wait_5_minutes' => 'Approved (Wait Duration: 5 mins)',
            'wait_10_minutes' => 'Approved (Wait Duration: 10 mins)',
            'cannot_wait' => 'Denied (Driver cannot wait)',
            default => Str::headline($response),
        };
    }

    private function speed(mixed $kmh): string
    {
        return rtrim(rtrim(number_format((float) $kmh, 2, '.', ''), '0'), '.');
    }

    private function tripSession(Trip $trip): string
    {
        return $trip->trip_direction === 'return' ? 'Afternoon' : 'Morning';
    }

    private function tripDurationMinutes(Trip $trip): ?int
    {
        return $trip->ended_at && !$trip->ended_at->isBefore($trip->started_at)
            ? (int) floor($trip->started_at->floatDiffInMinutes($trip->ended_at))
            : null;
    }

    private function driverLabel(?Driver $driver): string
    {
        return $driver?->user?->display_name ?? $driver?->full_name ?? 'Driver unavailable';
    }

    /**
     * Current Bus assignments for the filter auto-select. A Bus pairs with a Driver only when exactly one
     * Driver is assigned to it, so the pairing is never a guess.
     *
     * @return array{busToDriver: array<int, int>, driverToBus: array<int, int>}
     */
    private function busDriverPairs($drivers): array
    {
        $assigned = $drivers->whereNotNull('bus_id');
        $busToDriver = $assigned->groupBy('bus_id')
            ->filter(fn ($busDrivers) => $busDrivers->count() === 1)
            ->map(fn ($busDrivers) => (int) $busDrivers->first()->id)
            ->all();

        return [
            'busToDriver' => $busToDriver,
            'driverToBus' => $assigned->filter(fn (Driver $driver) => isset($busToDriver[$driver->bus_id]))
                ->mapWithKeys(fn (Driver $driver) => [$driver->id => (int) $driver->bus_id])
                ->all(),
        ];
    }

    /**
     * The same coverage wording as the date filters: one date means that day only.
     *
     * @return array{dates: string, period: string}
     */
    private function coverageLabel(array $filters): array
    {
        $from = $filters['date_from'] ?? $filters['date_to'];
        $to = $filters['date_to'] ?? $filters['date_from'];

        return [
            'dates' => match (true) {
                $from === null => 'All matching dates',
                $from === $to => Carbon::parse($from)->format('M d, Y'),
                default => Carbon::parse($from)->format('M d, Y').' to '.Carbon::parse($to)->format('M d, Y'),
            },
            'period' => match ($filters['trip_direction']) {
                'outbound' => 'Morning only',
                'return' => 'Afternoon only',
                default => 'Morning and Afternoon',
            },
        ];
    }

    /**
     * Totals for every Trip matching the filters (not just the current page). Wait Requests use the
     * same `wait_request` definition as Analytics; overspeed counts only events linked to these Trips.
     *
     * @return array{trips: int, boardings: int, wait_requests: int, overspeed_alerts: int}
     */
    private function periodSummary(int $barangayId, array $filters): array
    {
        $tripIds = fn () => $this->filteredTripsQuery($barangayId, $filters)->select('id');

        return [
            'trips' => $this->filteredTripsQuery($barangayId, $filters)->count(),
            'boardings' => $this->boardingLogsQuery($barangayId, $filters)->count(),
            'wait_requests' => StudentWaitingState::where('barangay_id', $barangayId)
                ->where('action_type', 'wait_request')
                ->whereIn('trip_id', $tripIds())
                ->count(),
            'overspeed_alerts' => OverspeedEvent::where('barangay_id', $barangayId)
                ->whereIn('trip_id', $tripIds())
                ->count(),
        ];
    }

    private function boardingLogsQuery(int $barangayId, array $filters): Builder
    {
        return BoardingLog::query()
            ->where('barangay_id', $barangayId)
            ->where('boarding_status', 'boarded')
            ->whereIn('trip_id', $this->filteredTripsQuery($barangayId, $filters)->select('id'));
    }

    /**
     * Quick period presets expressed as the existing date filters, so links stay bookmarkable.
     *
     * @return array<string, array{label: string, date_from: string, date_to: string}>
     */
    private function quickRanges(): array
    {
        $today = now();

        return [
            'today' => ['label' => 'Today', 'date_from' => $today->toDateString(), 'date_to' => $today->toDateString()],
            'this_week' => ['label' => 'This Week', 'date_from' => $today->copy()->startOfWeek()->toDateString(), 'date_to' => $today->copy()->endOfWeek()->toDateString()],
            'this_month' => ['label' => 'This Month', 'date_from' => $today->copy()->startOfMonth()->toDateString(), 'date_to' => $today->copy()->endOfMonth()->toDateString()],
        ];
    }

    // History keeps the names of archived (soft-deleted) Buses, Drivers, Routes, Students and Pickup Points,
    // like the audit log relations do; every lookup stays inside the Company.
    private function loadReportDetails(Builder $query, int $barangayId): Builder
    {
        return $query
            ->with($this->tripLabelRelations($barangayId) + [
                'boardingLogs' => fn ($relation) => $relation->where('barangay_id', $barangayId)
                    ->where('boarding_status', 'boarded')
                    ->with([
                        'student' => fn ($studentRelation) => $studentRelation->withTrashed()->where('barangay_id', $barangayId),
                        'pickupPoint' => fn ($pickupRelation) => $pickupRelation->withTrashed()->where('barangay_id', $barangayId),
                    ]),
            ])
            ->withCount([
                'boardingLogs' => fn (Builder $relation) => $relation
                    ->where('barangay_id', $barangayId)
                    ->where('boarding_status', 'boarded'),
            ]);
    }

    private function dailyBoardingSummary($trips, string $directionFilter)
    {
        $rows = [];

        foreach ($trips as $trip) {
            $period = match ($trip->trip_direction) {
                'outbound' => 'morning',
                'return' => 'afternoon',
                default => null,
            };

            if ($period === null) {
                continue;
            }

            foreach ($trip->boardingLogs as $boardingLog) {
                $key = $boardingLog->student
                    ? 'student-'.$boardingLog->student_id
                    : 'unavailable-'.$boardingLog->id;

                $rows[$key] ??= [
                    'student_name' => $boardingLog->student?->full_name ?? 'Student unavailable',
                    'morning' => [],
                    'afternoon' => [],
                    'times' => [],
                ];

                $boardingTime = $boardingLog->boarded_at?->format('g:i A') ?? 'Time not recorded';
                $rows[$key][$period][] = [
                    'trip_id' => $trip->id,
                ];
                $rows[$key]['times'][] = [
                    'period' => $period === 'morning' ? 'Morning' : 'Afternoon',
                    'time' => $boardingTime,
                ];
            }
        }

        foreach ($rows as &$row) {
            $hasMorning = $row['morning'] !== [];
            $hasAfternoon = $row['afternoon'] !== [];
            $row['pattern'] = $directionFilter === 'both'
                ? match (true) {
                    $hasMorning && $hasAfternoon => 'Both Trips',
                    $hasMorning => 'Morning only',
                    $hasAfternoon => 'Afternoon only',
                    default => 'No boarding recorded',
                }
                : null;
        }
        unset($row);

        return collect($rows)
            ->sortBy(fn (array $row): string => mb_strtolower($row['student_name']))
            ->values();
    }

    private function linkedWaitingStates($trips, int $barangayId)
    {
        if ($trips->isEmpty()) {
            return collect();
        }

        return StudentWaitingState::with([
            'student' => fn ($relation) => $relation->withTrashed()->where('barangay_id', $barangayId),
            'pickupPoint' => fn ($relation) => $relation->withTrashed()->where('barangay_id', $barangayId),
            'driver' => fn ($relation) => $relation->withTrashed()->where('barangay_id', $barangayId),
        ])
            ->where('barangay_id', $barangayId)
            ->whereIn('trip_id', $trips->pluck('id'))
            ->orderBy('requested_at')
            ->orderBy('id')
            ->get()
            ->groupBy('trip_id');
    }

    private function linkedAuditLogs($trips, int $barangayId)
    {
        if ($trips->isEmpty()) {
            return collect();
        }

        return AuditLog::with([
            'student' => fn ($relation) => $relation->where('barangay_id', $barangayId),
            'driver' => fn ($relation) => $relation->where('barangay_id', $barangayId),
            'bus' => fn ($relation) => $relation->where('barangay_id', $barangayId),
            'route' => fn ($relation) => $relation->where('barangay_id', $barangayId),
            'pickupPoint' => fn ($relation) => $relation->where('barangay_id', $barangayId),
        ])
            ->where('barangay_id', $barangayId)
            ->whereIn('trip_id', $trips->pluck('id'))
            ->orderBy('logged_at')
            ->orderBy('id')
            ->get()
            ->groupBy('trip_id');
    }
}
