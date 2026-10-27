@extends('layouts.app')

@section('content')
@include('partials.admin-trip-history-styles')
<div class="trip-history container py-4 py-lg-5">
    <div class="trip-history-header card mb-4"><div class="card-body p-4"><div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
        <div class="d-flex align-items-start gap-3"><div class="trip-history-icon" aria-hidden="true">@include('partials.admin-dashboard-icon',['name'=>'history'])</div><div><div class="text-uppercase small fw-bold text-success mb-1">Operational Records</div><h1 class="h3 fw-bold mb-2">Trip History &amp; Reports</h1><p class="text-muted mb-0">Every confirmed Student boarding and every Trip event in two flat tables, with the same filters for the page and the print.</p></div></div>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">Back to Dashboard</a>
    </div></div></div>

    @php
        $reportFilters = array_filter([
            'date_from' => $filters['date_from'],
            'date_to' => $filters['date_to'],
            'bus_id' => $filters['bus_id'],
            'driver_id' => $filters['driver_id'],
            'trip_direction' => $filters['trip_direction'] === 'both' ? null : $filters['trip_direction'],
            'student' => $filters['student'],
        ], fn ($value) => $value !== null);
        $keptFilters = array_diff_key($reportFilters, array_flip(['date_from', 'date_to']));
        $activeQuickRange = collect($quickRanges)->search(fn (array $range): bool => $filters['date_from'] === $range['date_from'] && $filters['date_to'] === $range['date_to']);
        $allDates = $filters['date_from'] === null && $filters['date_to'] === null;
    @endphp
    <section class="trip-history-panel card mb-4"><div class="card-body p-4">
        <div class="mb-3"><h2 class="h5 fw-bold mb-1">Filter Reports</h2><p class="small text-muted mb-0">Choose a date range or a month, a Bus or Driver, a Session, or search for a Student. A single date shows that day only. Picking a Bus selects its assigned Driver, and picking a Driver selects their assigned Bus; you can still change either one.</p></div>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3" role="group" aria-label="Quick date ranges">
            <span class="small fw-bold text-muted me-1">Quick range:</span>
            @foreach($quickRanges as $rangeKey => $range)
                <a href="{{ route('admin.trip-history.index', ['date_from' => $range['date_from'], 'date_to' => $range['date_to']] + $keptFilters) }}" class="btn btn-sm {{ $activeQuickRange === $rangeKey ? 'btn-success' : 'btn-outline-success' }}" data-quick-range="{{ $rangeKey }}" @if($activeQuickRange === $rangeKey) aria-current="true" @endif>{{ $range['label'] }}</a>
            @endforeach
            <a href="{{ route('admin.trip-history.index', $keptFilters) }}" class="btn btn-sm {{ $allDates ? 'btn-success' : 'btn-outline-success' }}" data-quick-range="all" @if($allDates) aria-current="true" @endif>All Dates</a>
        </div>
        <form method="GET" action="{{ route('admin.trip-history.index') }}" class="trip-history-filter p-3" data-trip-history-filters>
            <div class="row g-3 align-items-end">
                <div class="col-sm-6 col-lg-3 col-xl"><label for="date_from" class="form-label">Date From</label><input type="date" name="date_from" id="date_from" class="form-control" value="{{ $filters['date_from'] }}"></div>
                <div class="col-sm-6 col-lg-3 col-xl"><label for="date_to" class="form-label">Date To</label><input type="date" name="date_to" id="date_to" class="form-control" value="{{ $filters['date_to'] }}"></div>
                <div class="col-sm-6 col-lg-3 col-xl"><label for="month" class="form-label">Month</label><input type="month" name="month" id="month" class="form-control" value="{{ $filters['month'] }}" aria-describedby="monthHelp"><div id="monthHelp" class="visually-hidden">Choosing a month fills Date From and Date To with that whole month.</div></div>
                <div class="col-sm-6 col-lg-3 col-xl"><label for="bus_id" class="form-label">Bus</label><select name="bus_id" id="bus_id" class="form-select" aria-describedby="busDriverPairNote"><option value="">{{ $buses->isEmpty() ? 'No buses in this Company' : 'All Buses' }}</option>@foreach($buses as $bus)<option value="{{ $bus->id }}" {{ $filters['bus_id']===$bus->id?'selected':'' }}>{{ $bus->bus_name }} ({{ $bus->plate_number }})</option>@endforeach</select></div>
                <div class="col-sm-6 col-lg-3 col-xl"><label for="driver_id" class="form-label">Driver</label><select name="driver_id" id="driver_id" class="form-select" aria-describedby="busDriverPairNote"><option value="">All Drivers</option>@foreach($drivers as $driver)<option value="{{ $driver->id }}" {{ $filters['driver_id']===$driver->id?'selected':'' }}>{{ $driver->full_name }}</option>@endforeach</select></div>
                <div class="col-sm-6 col-lg-3 col-xl"><label for="trip_direction" class="form-label">Session</label><select name="trip_direction" id="trip_direction" class="form-select"><option value="both" {{ $filters['trip_direction']==='both'?'selected':'' }}>All Sessions</option><option value="outbound" {{ $filters['trip_direction']==='outbound'?'selected':'' }}>Morning</option><option value="return" {{ $filters['trip_direction']==='return'?'selected':'' }}>Afternoon</option></select></div>
                <div class="col-sm-12 col-lg-6 col-xl-3"><label for="student" class="form-label">Student Search</label><input type="search" name="student" id="student" class="form-control" value="{{ $filters['student'] }}" maxlength="100" placeholder="Name or Student ID" autocomplete="off"></div>
                <div class="col-sm-12 col-lg-auto"><div class="d-grid d-sm-flex gap-2"><button type="submit" class="btn btn-success">Apply Filters</button><a href="{{ route('admin.trip-history.index') }}" class="btn btn-outline-secondary">Reset</a></div></div>
                <div class="col-12"><div id="busDriverPairNote" class="small text-success fw-semibold d-none" role="status" aria-live="polite"></div></div>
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
            <div><h2 class="h5 fw-bold mb-1" id="periodSummaryHeading">Period Summary</h2><p class="small text-muted mb-0">{{ $periodLabel }} · Totals for every matching Trip{{ $filters['student'] ? ' (the Student search filters the tables below, not these totals)' : '' }}.</p></div>
            <div class="d-flex flex-wrap gap-2">
                @if($hasOverspeed)
                    <a class="btn btn-outline-danger" href="{{ route('admin.overspeed.index', array_filter(['from_date' => $fromDate, 'to_date' => $toDate])) }}">View Overspeed Alerts</a>
                @endif
                <a class="btn btn-success" href="{{ route('admin.trip-history.print', $reportFilters) }}" target="_blank" rel="noopener">Print / Save as PDF</a>
            </div>
        </div>
        <div class="row g-3">
            @foreach($summaryCards as $card)
                <div class="col-6 col-md-4 col-xl"><div class="border rounded-3 p-3 h-100 bg-white"><div class="trip-history-fact-label">{{ $card['label'] }}</div><div class="h3 fw-bold mb-0">{{ number_format($card['value']) }}</div></div></div>
            @endforeach
            <div class="col-6 col-md-4 col-xl"><div class="border rounded-3 p-3 h-100 {{ $hasOverspeed ? 'border-danger-subtle bg-danger-subtle text-danger' : 'bg-white' }}" data-overspeed-summary><div class="trip-history-fact-label {{ $hasOverspeed ? 'text-danger' : '' }}">Overspeed Alerts</div><div class="h3 fw-bold mb-0">{{ number_format($periodSummary['overspeed_alerts']) }}</div></div></div>
        </div>
    </div></section>

    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

    <section class="trip-history-panel card mb-4" aria-labelledby="boardingsHeading" data-student-boardings><div class="card-body p-4">
        <div class="mb-3"><h2 class="h5 fw-bold mb-1" id="boardingsHeading">Student Boardings</h2><p class="small text-muted mb-0">{{ number_format($boardings->total()) }} confirmed {{ $boardings->total() === 1 ? 'boarding' : 'boardings' }}{{ $filters['student'] ? ' for “'.$filters['student'].'”' : '' }}{{ $boardings->total() > 0 ? ' · showing '.$boardings->firstItem().'–'.$boardings->lastItem() : '' }}. Newest date first, in boarding order within each date.</p></div>
        @include('admin.trip-history.partials.boardings-table', ['rows' => $boardings, 'printMode' => false])
        @if($boardings->hasPages())<div class="mt-3">{{ $boardings->links() }}</div>@endif
    </div></section>

    <section class="trip-history-panel card" aria-labelledby="activityHeading" data-trip-activity><div class="card-body p-4">
        <div class="mb-3"><h2 class="h5 fw-bold mb-1" id="activityHeading">Trip Activity Logs</h2><p class="small text-muted mb-0">{{ number_format($activity->total()) }} {{ $activity->total() === 1 ? 'event' : 'events' }}{{ $activity->total() > 0 ? ' · showing '.$activity->firstItem().'–'.$activity->lastItem() : '' }}. Trip start and end, Wait Requests and Driver Responses, overspeed alerts, and other Trip events. Boarding scans are in Student Boardings above.</p></div>
        @include('admin.trip-history.partials.activity-table', ['rows' => $activity, 'printMode' => false])
        @if($activity->hasPages())<div class="mt-3">{{ $activity->links() }}</div>@endif
    </div></section>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var form = document.querySelector('[data-trip-history-filters]');
        if (!form) return;

        var busSelect = form.querySelector('#bus_id');
        var driverSelect = form.querySelector('#driver_id');
        var note = document.getElementById('busDriverPairNote');
        var month = form.querySelector('#month');
        var dateFrom = form.querySelector('#date_from');
        var dateTo = form.querySelector('#date_to');
        // Current assignments; a Bus pairs only when exactly one Driver is assigned to it.
        var pairs = @json($busDriverPairs);

        function optionLabel(select) {
            return select.options[select.selectedIndex] ? select.options[select.selectedIndex].text : '';
        }

        function showNote(text) {
            note.textContent = text;
            note.classList.toggle('d-none', !text);
        }

        // Filling the partner dropdown is a convenience, not a lock: Trips by another Driver on the same Bus
        // (for example before a reassignment) stay reachable by choosing "All Drivers" or "All Buses".
        function pairFrom(changed, partner, map, partnerName, resetText) {
            var pairedId = map[changed.value];
            var hasOption = pairedId && partner.querySelector('option[value="' + pairedId + '"]');

            if (changed.value && hasOption) {
                partner.value = String(pairedId);
                partner.dataset.autoPaired = 'true';
                showNote(partnerName + ' set to ' + optionLabel(partner) + ' (currently assigned). Choose ' + resetText + ' to include Trips by others.');
                return;
            }

            if (partner.dataset.autoPaired === 'true') {
                partner.value = '';
                delete partner.dataset.autoPaired;
            }
            showNote(changed.value ? 'No single ' + partnerName + ' is assigned right now, so ' + partnerName + ' was left as ' + optionLabel(partner) + '.' : '');
        }

        busSelect.addEventListener('change', function () {
            delete busSelect.dataset.autoPaired;
            pairFrom(busSelect, driverSelect, pairs.busToDriver, 'Driver', 'All Drivers');
        });
        driverSelect.addEventListener('change', function () {
            delete driverSelect.dataset.autoPaired;
            pairFrom(driverSelect, busSelect, pairs.driverToBus, 'Bus', 'All Buses');
        });

        // A month fills the date range; editing a date afterwards clears the month so the two never disagree.
        month.addEventListener('change', function () {
            if (!month.value) return;
            var parts = month.value.split('-');
            var lastDay = new Date(Number(parts[0]), Number(parts[1]), 0).getDate();
            dateFrom.value = month.value + '-01';
            dateTo.value = month.value + '-' + String(lastDay).padStart(2, '0');
        });
        [dateFrom, dateTo].forEach(function (input) {
            input.addEventListener('input', function () { month.value = ''; });
        });
    });
</script>
@endsection
