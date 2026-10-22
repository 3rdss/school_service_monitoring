<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BoardingLog;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\OverspeedEvent;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class AdminTripHistoryController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $filters = $this->validatedFilters($request);

        $dailyDates = $this->filteredTripsQuery((int) $user->barangay_id, $filters)
            ->selectRaw('DATE(started_at) as service_date')
            ->groupBy('service_date')
            ->orderByDesc('service_date')
            ->paginate(15)
            ->withQueryString();

        $serviceDates = $dailyDates->getCollection()
            ->pluck('service_date')
            ->all();

        $dailyTrips = empty($serviceDates)
            ? collect()
            : $this->filteredTripsQuery((int) $user->barangay_id, $filters)
                ->whereIn(\Illuminate\Support\Facades\DB::raw('DATE(started_at)'), $serviceDates)
                ->withCount([
                    'boardingLogs' => fn (Builder $query) => $query
                        ->where('barangay_id', $user->barangay_id)
                        ->where('boarding_status', 'boarded'),
                    'overspeedEvents' => fn (Builder $query) => $query
                        ->where('barangay_id', $user->barangay_id),
                ])
                ->orderBy('trip_direction')
                ->orderBy('started_at')
                ->orderBy('id')
                ->get()
                ->groupBy(fn (Trip $trip): string => $trip->started_at->toDateString());

        $buses = Bus::where('barangay_id', $user->barangay_id)
            ->orderBy('bus_name')
            ->get();
        $drivers = Driver::where('barangay_id', $user->barangay_id)
            ->orderBy('full_name')
            ->get();

        $barangayId = (int) $user->barangay_id;
        $periodSummary = $this->periodSummary($barangayId, $filters);
        $boardingLogs = $this->boardingLogsQuery($barangayId, $filters)
            ->with([
                'student' => fn ($relation) => $relation->where('barangay_id', $barangayId),
                'pickupPoint' => fn ($relation) => $relation->where('barangay_id', $barangayId),
                'bus' => fn ($relation) => $relation->where('barangay_id', $barangayId),
                'trip' => fn ($relation) => $relation->where('barangay_id', $barangayId),
            ])
            ->orderByDesc('boarded_at')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'boardings_page')
            ->withQueryString();
        $quickRanges = $this->quickRanges();

        return view('admin.trip-history.index', compact(
            'dailyDates',
            'dailyTrips',
            'buses',
            'drivers',
            'filters',
            'periodSummary',
            'boardingLogs',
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

        $waitingStates = $trips->isEmpty()
            ? collect()
            : StudentWaitingState::with([
                'student' => fn ($relation) => $relation->where('barangay_id', $user->barangay_id),
                'pickupPoint' => fn ($relation) => $relation->where('barangay_id', $user->barangay_id),
                'driver' => fn ($relation) => $relation->where('barangay_id', $user->barangay_id),
            ])
                ->where('barangay_id', $user->barangay_id)
                ->whereIn('trip_id', $trips->pluck('id'))
                ->orderBy('requested_at')
                ->orderBy('id')
                ->get()
                ->groupBy('trip_id');

        $auditLogs = $this->linkedAuditLogs($trips, (int) $user->barangay_id);

        return view('admin.trip-history.daily', compact('validatedDate', 'trips', 'waitingStates', 'auditLogs', 'filters', 'dailyBoardingSummary'));
    }

    public function print(Request $request): View
    {
        $user = Auth::user();
        $filters = $this->validatedFilters($request);
        $date = $request->input('date');

        if ($date !== null && $date !== '') {
            $date = Validator::make(['date' => $date], [
                'date' => ['required', 'date_format:Y-m-d'],
            ])->validate()['date'];
        } else {
            $date = null;
        }

        $trips = $this->loadReportDetails(
            $this->filteredTripsQuery((int) $user->barangay_id, $filters, $date),
            (int) $user->barangay_id,
        )
            ->orderBy('started_at')
            ->orderBy('trip_direction')
            ->orderBy('id')
            ->get();

        $waitingStates = $trips->isEmpty()
            ? collect()
            : StudentWaitingState::with([
                'student' => fn ($relation) => $relation->where('barangay_id', $user->barangay_id),
                'pickupPoint' => fn ($relation) => $relation->where('barangay_id', $user->barangay_id),
                'driver' => fn ($relation) => $relation->where('barangay_id', $user->barangay_id),
            ])
                ->where('barangay_id', $user->barangay_id)
                ->whereIn('trip_id', $trips->pluck('id'))
                ->orderBy('requested_at')
                ->orderBy('id')
                ->get()
                ->groupBy('trip_id');

        $auditLogs = $this->linkedAuditLogs($trips, (int) $user->barangay_id);

        $dailyTrips = $trips->groupBy(fn (Trip $trip): string => $trip->started_at->toDateString());
        $dailyBoardingSummaries = $dailyTrips->map(fn ($dayTrips) => $this->dailyBoardingSummary($dayTrips, $filters['trip_direction']));
        $selectedBusName = $filters['bus_id'] === null
            ? 'All Buses'
            : (Bus::where('barangay_id', $user->barangay_id)->whereKey($filters['bus_id'])->value('bus_name') ?? 'Selected Bus');
        $selectedDriverName = $filters['driver_id'] === null
            ? 'All Drivers'
            : (Driver::where('barangay_id', $user->barangay_id)->whereKey($filters['driver_id'])->value('full_name') ?? 'Selected Driver');
        $companyName = $user->barangay?->name ?? 'Assigned Company';
        $generatedAt = now('Asia/Manila');

        return view('admin.trip-history.print', compact(
            'dailyTrips',
            'waitingStates',
            'auditLogs',
            'filters',
            'date',
            'selectedBusName',
            'selectedDriverName',
            'companyName',
            'generatedAt',
            'dailyBoardingSummaries',
        ));
    }

    public function show($id)
    {
        $user = Auth::user();

        $trip = Trip::where('id', $id)
            ->where('barangay_id', $user->barangay_id)
            ->with(['bus', 'driver.user', 'route', 'boardingLogs.student', 'boardingLogs.pickupPoint'])
            ->firstOrFail();

        return view('admin.trip-history.show', compact('trip'));
    }

    /** @return array{date_from: ?string, date_to: ?string, bus_id: ?int, driver_id: ?int, trip_direction: string} */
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
        ]);

        return [
            'date_from' => $filters['date_from'] ?? null,
            'date_to' => $filters['date_to'] ?? null,
            'bus_id' => isset($filters['bus_id']) ? (int) $filters['bus_id'] : null,
            'driver_id' => isset($filters['driver_id']) ? (int) $filters['driver_id'] : null,
            'trip_direction' => $filters['trip_direction'] ?? 'both',
        ];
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

    /**
     * Totals for every Trip matching the filters (not just the current page). Wait Requests use the
     * same `wait_request` definition as Analytics; overspeed counts only events linked to these Trips.
     *
     * @return array{trips: int, boardings: int, unique_students: int, wait_requests: int, overspeed_alerts: int}
     */
    private function periodSummary(int $barangayId, array $filters): array
    {
        $tripIds = fn () => $this->filteredTripsQuery($barangayId, $filters)->select('id');

        return [
            'trips' => $this->filteredTripsQuery($barangayId, $filters)->count(),
            'boardings' => $this->boardingLogsQuery($barangayId, $filters)->count(),
            'unique_students' => $this->boardingLogsQuery($barangayId, $filters)->distinct()->count('student_id'),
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

    private function loadReportDetails(Builder $query, int $barangayId): Builder
    {
        return $query
            ->with([
                'bus' => fn ($relation) => $relation->where('barangay_id', $barangayId),
                'driver' => fn ($relation) => $relation->where('barangay_id', $barangayId)
                    ->with(['user' => fn ($userRelation) => $userRelation->where('barangay_id', $barangayId)]),
                'route' => fn ($relation) => $relation->where('barangay_id', $barangayId),
                'boardingLogs' => fn ($relation) => $relation->where('barangay_id', $barangayId)
                    ->where('boarding_status', 'boarded')
                    ->with([
                        'student' => fn ($studentRelation) => $studentRelation->where('barangay_id', $barangayId),
                        'pickupPoint' => fn ($pickupRelation) => $pickupRelation->where('barangay_id', $barangayId),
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
