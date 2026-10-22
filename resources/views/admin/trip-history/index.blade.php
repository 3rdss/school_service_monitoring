@extends('layouts.app')

@section('content')
@include('partials.admin-trip-history-styles')
<div class="trip-history container py-4 py-lg-5">
    <div class="trip-history-header card mb-4"><div class="card-body p-4"><div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
        <div class="d-flex align-items-start gap-3"><div class="trip-history-icon" aria-hidden="true">@include('partials.admin-dashboard-icon',['name'=>'history'])</div><div><div class="text-uppercase small fw-bold text-success mb-1">Operational Records</div><h1 class="h3 fw-bold mb-2">Daily Trip Reports</h1><p class="text-muted mb-0">Review Morning and Afternoon Trips together by date, including boarders and linked Wait Requests.</p></div></div>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">Back to Dashboard</a>
    </div></div></div>

    <section class="trip-history-panel card mb-4"><div class="card-body p-4">
        <div class="mb-3"><h2 class="h5 fw-bold mb-1">Filter Reports</h2><p class="small text-muted mb-0">Choose dates, Bus, Driver, or Trip period. A single date shows that day only. Trip reports include records linked to each Trip; older unlinked records cannot be assigned to a Trip reliably.</p></div>
        @php
            $keptFilters = array_filter([
                'bus_id' => $filters['bus_id'],
                'driver_id' => $filters['driver_id'],
                'trip_direction' => $filters['trip_direction'] === 'both' ? null : $filters['trip_direction'],
            ], fn ($value) => $value !== null);
            $activeQuickRange = collect($quickRanges)->search(fn (array $range): bool => $filters['date_from'] === $range['date_from'] && $filters['date_to'] === $range['date_to']);
            $allDates = $filters['date_from'] === null && $filters['date_to'] === null;
        @endphp
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3" role="group" aria-label="Quick date ranges">
            <span class="small fw-bold text-muted me-1">Quick range:</span>
            @foreach($quickRanges as $rangeKey => $range)
                <a href="{{ route('admin.trip-history.index', ['date_from' => $range['date_from'], 'date_to' => $range['date_to']] + $keptFilters) }}" class="btn btn-sm {{ $activeQuickRange === $rangeKey ? 'btn-success' : 'btn-outline-success' }}" data-quick-range="{{ $rangeKey }}" @if($activeQuickRange === $rangeKey) aria-current="true" @endif>{{ $range['label'] }}</a>
            @endforeach
            <a href="{{ route('admin.trip-history.index', $keptFilters) }}" class="btn btn-sm {{ $allDates ? 'btn-success' : 'btn-outline-success' }}" data-quick-range="all" @if($allDates) aria-current="true" @endif>All Dates</a>
        </div>
        <form method="GET" action="{{ route('admin.trip-history.index') }}" class="trip-history-filter p-3">
            <div class="row g-3 align-items-end">
                <div class="col-sm-6 col-lg"><label for="date_from" class="form-label">Date From</label><input type="date" name="date_from" id="date_from" class="form-control" value="{{ $filters['date_from'] }}"></div>
                <div class="col-sm-6 col-lg"><label for="date_to" class="form-label">Date To</label><input type="date" name="date_to" id="date_to" class="form-control" value="{{ $filters['date_to'] }}"></div>
                <div class="col-sm-6 col-lg"><label for="bus_id" class="form-label">Bus</label><select name="bus_id" id="bus_id" class="form-select"><option value="">{{ $buses->isEmpty() ? 'No buses in this Company' : 'All Buses' }}</option>@foreach($buses as $bus)<option value="{{ $bus->id }}" {{ $filters['bus_id']===$bus->id?'selected':'' }}>{{ $bus->bus_name }} ({{ $bus->plate_number }})</option>@endforeach</select></div>
                <div class="col-sm-6 col-lg"><label for="driver_id" class="form-label">Driver</label><select name="driver_id" id="driver_id" class="form-select"><option value="">All Drivers</option>@foreach($drivers as $driver)<option value="{{ $driver->id }}" {{ $filters['driver_id']===$driver->id?'selected':'' }}>{{ $driver->full_name }}</option>@endforeach</select></div>
                <div class="col-sm-6 col-lg"><label for="trip_direction" class="form-label">Trip Period</label><select name="trip_direction" id="trip_direction" class="form-select"><option value="both" {{ $filters['trip_direction']==='both'?'selected':'' }}>Both Trips</option><option value="outbound" {{ $filters['trip_direction']==='outbound'?'selected':'' }}>Morning only</option><option value="return" {{ $filters['trip_direction']==='return'?'selected':'' }}>Afternoon only</option></select></div>
                <div class="col-sm-6 col-lg-auto"><div class="d-grid d-sm-flex gap-2"><button type="submit" class="btn btn-success">Apply Filters</button><a href="{{ route('admin.trip-history.index') }}" class="btn btn-outline-secondary">Reset</a></div></div>
            </div>
        </form>
    </div></section>

    @php
        $fromDate = $filters['date_from'] ?? $filters['date_to'];
        $toDate = $filters['date_to'] ?? $filters['date_from'];
        $periodLabel = match (true) {
            $fromDate === null => 'All dates',
            $fromDate === $toDate => \Illuminate\Support\Carbon::parse($fromDate)->format('F d, Y'),
            default => \Illuminate\Support\Carbon::parse($fromDate)->format('M d, Y') . ' to ' . \Illuminate\Support\Carbon::parse($toDate)->format('M d, Y'),
        };
        $summaryCards = [
            ['label' => 'Trips', 'value' => $periodSummary['trips']],
            ['label' => 'Boardings', 'value' => $periodSummary['boardings']],
            ['label' => 'Unique Students', 'value' => $periodSummary['unique_students']],
            ['label' => 'Wait Requests', 'value' => $periodSummary['wait_requests']],
        ];
        $hasOverspeed = $periodSummary['overspeed_alerts'] > 0;
    @endphp
    <section class="trip-history-panel card mb-4" aria-labelledby="periodSummaryHeading" data-period-summary><div class="card-body p-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-3">
            <div><h2 class="h5 fw-bold mb-1" id="periodSummaryHeading">Period Summary</h2><p class="small text-muted mb-0">{{ $periodLabel }} · Totals for every matching Trip, not only this page.</p></div>
            @if($hasOverspeed)
                <a class="btn btn-outline-danger" href="{{ route('admin.overspeed.index', array_filter(['from_date' => $fromDate, 'to_date' => $toDate])) }}">View Overspeed Alerts</a>
            @endif
        </div>
        <div class="row g-3">
            @foreach($summaryCards as $card)
                <div class="col-6 col-md-4 col-xl"><div class="border rounded-3 p-3 h-100 bg-white"><div class="trip-history-fact-label">{{ $card['label'] }}</div><div class="h3 fw-bold mb-0">{{ number_format($card['value']) }}</div></div></div>
            @endforeach
            <div class="col-6 col-md-4 col-xl"><div class="border rounded-3 p-3 h-100 {{ $hasOverspeed ? 'border-danger-subtle bg-danger-subtle text-danger' : 'bg-white' }}" data-overspeed-summary><div class="trip-history-fact-label {{ $hasOverspeed ? 'text-danger' : '' }}">Overspeed Alerts</div><div class="h3 fw-bold mb-0">{{ number_format($periodSummary['overspeed_alerts']) }}</div></div></div>
        </div>
    </div></section>

    <section class="trip-history-panel card"><div class="card-body p-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
            <div><h2 class="h5 fw-bold mb-1">Reports by Date</h2><p class="small text-muted mb-0">{{ $dailyDates->total() }} {{ $dailyDates->total()===1?'date':'dates' }} found. Each daily report contains the matching Trips and linked activity.</p></div>
            <a class="btn btn-outline-success" href="{{ route('admin.trip-history.print', request()->only(['date_from','date_to','bus_id','driver_id','trip_direction'])) }}" target="_blank" rel="noopener">Print Filtered Report</a>
        </div>
        @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
        @if($dailyDates->isEmpty())
            <div class="text-center text-muted py-5">No Trip reports found for the selected filters.</div>
        @else
            <div class="d-grid gap-3">
                @foreach($dailyDates as $dailyDate)
                    @php
                        $serviceDate = (string) $dailyDate->service_date;
                        $dayTrips = $dailyTrips->get($serviceDate, collect());
                        $morningTrips = $dayTrips->where('trip_direction', 'outbound');
                        $afternoonTrips = $dayTrips->where('trip_direction', 'return');
                        $morningBoardings = (int) $morningTrips->sum('boarding_logs_count');
                        $afternoonBoardings = (int) $afternoonTrips->sum('boarding_logs_count');
                        $dayOverspeed = (int) $dayTrips->sum('overspeed_events_count');
                    @endphp
                    <article class="border rounded-3 p-3 p-lg-4 bg-white">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                            <div><h3 class="h5 fw-bold mb-1">{{ \Illuminate\Support\Carbon::parse($serviceDate)->format('F d, Y') }}</h3><div class="small text-muted">{{ $dayTrips->count() }} {{ $dayTrips->count()===1?'Trip':'Trips' }} · {{ $morningBoardings + $afternoonBoardings }} total boardings</div></div>
                            <a class="btn btn-success" href="{{ route('admin.trip-history.daily', ['date' => $serviceDate] + request()->only(['bus_id','driver_id','trip_direction'])) }}">View Daily Report</a>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mt-3" aria-label="Trip period summary">
                            @if($filters['trip_direction']==='both' || $filters['trip_direction']==='outbound')
                            <span class="badge rounded-pill text-bg-light border text-success px-3 py-2">Morning: {{ $morningTrips->count() }} {{ $morningTrips->count()===1?'Trip':'Trips' }} - {{ $morningBoardings }} {{ $morningBoardings===1?'boarding':'boardings' }}</span>
                            @endif
                            @if($filters['trip_direction']==='both' || $filters['trip_direction']==='return')
                            <span class="badge rounded-pill text-bg-light border text-primary px-3 py-2">Afternoon: {{ $afternoonTrips->count() }} {{ $afternoonTrips->count()===1?'Trip':'Trips' }} - {{ $afternoonBoardings }} {{ $afternoonBoardings===1?'boarding':'boardings' }}</span>
                            @endif
                            @if($dayOverspeed > 0)
                            <span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle px-3 py-2">Overspeed: {{ $dayOverspeed }} {{ $dayOverspeed===1?'alert':'alerts' }}</span>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-4">{{ $dailyDates->links() }}</div>
        @endif
    </div></section>

    <section class="trip-history-panel card mt-4" aria-labelledby="boardingLogHeading" data-boarding-log><div class="card-body p-4">
        <div class="mb-3"><h2 class="h5 fw-bold mb-1" id="boardingLogHeading">Boarding Log</h2><p class="small text-muted mb-0">{{ $boardingLogs->total() }} {{ $boardingLogs->total()===1?'boarding':'boardings' }} in the selected period, newest first. Open a daily report for Wait Requests and activity details.</p></div>
        @if($boardingLogs->isEmpty())
            <div class="trip-history-empty">No boardings found for the selected filters.</div>
        @else
            <div class="trip-history-table-wrap"><table class="trip-history-table table align-middle"><thead><tr><th>Student</th><th>Date</th><th>Time</th><th>Trip</th><th>Pickup Point</th><th>Bus</th></tr></thead><tbody>
                @foreach($boardingLogs as $log)
                    @php $isMorning = $log->trip?->trip_direction === 'outbound'; @endphp
                    <tr>
                        <td data-label="Student" class="fw-semibold">{{ $log->student?->full_name ?? 'Student unavailable' }}</td>
                        <td data-label="Date">{{ $log->boarded_at?->format('M d, Y') ?? 'Not recorded' }}</td>
                        <td data-label="Time">{{ $log->boarded_at?->format('g:i A') ?? 'Not recorded' }}</td>
                        <td data-label="Trip">@if($log->trip)<span class="badge rounded-pill text-bg-light border {{ $isMorning ? 'text-success' : 'text-primary' }}">{{ $isMorning ? 'Morning' : 'Afternoon' }}</span>@else<span class="text-muted">Not recorded</span>@endif</td>
                        <td data-label="Pickup Point">{{ $log->pickupPoint?->pickup_point_name ?? 'Not recorded' }}</td>
                        <td data-label="Bus">{{ $log->bus?->bus_name ?? 'Not recorded' }}</td>
                    </tr>
                @endforeach
            </tbody></table></div>
            <div class="mt-3">{{ $boardingLogs->links() }}</div>
        @endif
    </div></section>
</div>
@endsection
