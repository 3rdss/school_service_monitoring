@extends('layouts.app')

@section('content')
@include('partials.admin-trip-history-styles')
<div class="trip-history container py-4 py-lg-5">
    <div class="trip-history-header card mb-4"><div class="card-body p-4"><div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
        <div class="d-flex align-items-start gap-3"><div class="trip-history-icon" aria-hidden="true">@include('partials.admin-dashboard-icon',['name'=>'history'])</div><div><div class="text-uppercase small fw-bold text-success mb-1">Operational Records</div><h1 class="h3 fw-bold mb-2">Trip History &amp; Reports</h1><p class="text-muted mb-0">A daily summary per Student, every Wait Request, and every Trip event, with the same filters for the page and the print.</p></div></div>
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
        <div class="mb-3"><h2 class="h5 fw-bold mb-1">Filter Reports</h2><p class="small text-muted mb-0">Choose a date range, a Bus or Driver, a Trip, or search for a Student. A single date shows that day only. Picking a Bus selects its assigned Driver, and picking a Driver selects their assigned Bus; you can still change either one.</p></div>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3" role="group" aria-label="Quick date ranges">
            <span class="small fw-bold text-muted me-1">Quick range:</span>
            @foreach($quickRanges as $rangeKey => $range)
                <a href="{{ route('admin.trip-history.index', ['date_from' => $range['date_from'], 'date_to' => $range['date_to']] + $keptFilters) }}" class="btn btn-sm {{ $activeQuickRange === $rangeKey ? 'btn-success' : 'btn-outline-success' }}" data-quick-range="{{ $rangeKey }}" @if($activeQuickRange === $rangeKey) aria-current="true" @endif>{{ $range['label'] }}</a>
            @endforeach
            <a href="{{ route('admin.trip-history.index', $keptFilters) }}" class="btn btn-sm {{ $allDates ? 'btn-success' : 'btn-outline-success' }}" data-quick-range="all" @if($allDates) aria-current="true" @endif>All Dates</a>
        </div>
        <form method="GET" action="{{ route('admin.trip-history.index') }}" class="trip-history-filter p-3" data-trip-history-filters>
            <div class="row g-3 align-items-end">
                <div class="col-sm-6 col-lg-3"><label for="date_from" class="form-label">Date From</label><input type="date" name="date_from" id="date_from" class="form-control" value="{{ $filters['date_from'] }}"></div>
                <div class="col-sm-6 col-lg-3"><label for="date_to" class="form-label">Date To</label><input type="date" name="date_to" id="date_to" class="form-control" value="{{ $filters['date_to'] }}"></div>
                <div class="col-sm-12 col-lg-6"><label for="student" class="form-label">Student Search</label><input type="search" name="student" id="student" class="form-control" value="{{ $filters['student'] }}" maxlength="100" placeholder="Name or Student ID" autocomplete="off"></div>
                <div class="col-sm-6 col-lg-3"><label for="bus_id" class="form-label">Bus</label><select name="bus_id" id="bus_id" class="form-select" aria-describedby="busDriverPairNote"><option value="">All Buses</option>@foreach($buses as $bus)<option value="{{ $bus->id }}" {{ $filters['bus_id']===$bus->id?'selected':'' }}>{{ $bus->bus_name }} ({{ $bus->plate_number }})</option>@endforeach</select></div>
                <div class="col-sm-6 col-lg-3"><label for="driver_id" class="form-label">Driver</label><select name="driver_id" id="driver_id" class="form-select" aria-describedby="busDriverPairNote"><option value="">All Drivers</option>@foreach($drivers as $driver)<option value="{{ $driver->id }}" {{ $filters['driver_id']===$driver->id?'selected':'' }}>{{ $driver->full_name }}</option>@endforeach</select></div>
                <div class="col-sm-6 col-lg-3"><label for="trip_direction" class="form-label">Trips</label><select name="trip_direction" id="trip_direction" class="form-select"><option value="both" {{ $filters['trip_direction']==='both'?'selected':'' }}>All Trips</option><option value="outbound" {{ $filters['trip_direction']==='outbound'?'selected':'' }}>Morning</option><option value="return" {{ $filters['trip_direction']==='return'?'selected':'' }}>Afternoon</option></select></div>
                <div class="col-sm-6 col-lg-3"><div class="d-grid d-sm-flex gap-2"><button type="submit" class="btn btn-success flex-sm-grow-1 text-nowrap">Apply Filters</button><a href="{{ route('admin.trip-history.index') }}" class="btn btn-outline-secondary">Reset</a></div></div>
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
                <div class="col-6 col-md-3"><div class="border rounded-3 p-3 h-100 bg-white"><div class="trip-history-fact-label">{{ $card['label'] }}</div><div class="h3 fw-bold mb-0">{{ number_format($card['value']) }}</div></div></div>
            @endforeach
            <div class="col-6 col-md-3"><div class="border rounded-3 p-3 h-100 {{ $hasOverspeed ? 'border-danger-subtle bg-danger-subtle text-danger' : 'bg-white' }}" data-overspeed-summary><div class="trip-history-fact-label {{ $hasOverspeed ? 'text-danger' : '' }}">Overspeed Alerts</div><div class="h3 fw-bold mb-0">{{ number_format($periodSummary['overspeed_alerts']) }}</div></div></div>
        </div>
    </div></section>

    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

    @include('admin.trip-history.partials.flat-table-styles')
    <nav class="trip-history-jump mb-4" aria-label="Jump to a table">
        <a href="#dailySummary">Daily Student Summary <span class="badge rounded-pill">{{ number_format($summary->total()) }}</span></a>
        <a href="#waitRequests">Wait Requests <span class="badge rounded-pill">{{ number_format($waits->total()) }}</span></a>
        <a href="#tripActivity">Trip Activity Logs <span class="badge rounded-pill">{{ number_format($activity->total()) }}</span></a>
    </nav>

    {{-- Each table starts hidden; a table that is being paged opens on its own. --}}
    @include('admin.trip-history.partials.table-section', [
        'id' => 'dailySummary', 'marker' => 'data-daily-summary', 'title' => 'Daily Student Summary', 'noun' => 'row',
        'icon' => 'students', 'subtitle' => 'Who boarded each Trip, one row per Student per date.',
        'paginator' => $summary, 'open' => request()->filled('summary_page'),
        'intro' => 'One row per Student per date'.($filters['student'] ? ' for “'.$filters['student'].'”' : '').', showing which Trip they boarded and on which Bus. Only Students with a recorded boarding are listed; “No boarding recorded” is not proof of absence.',
        'table' => 'admin.trip-history.partials.summary-table', 'tableData' => ['rows' => $summary, 'printMode' => false, 'direction' => $filters['trip_direction']],
    ])
    @include('admin.trip-history.partials.table-section', [
        'id' => 'waitRequests', 'marker' => 'data-wait-requests', 'title' => 'Wait Requests', 'noun' => 'request',
        'icon' => 'waiting', 'subtitle' => 'Requests to wait and how the Driver responded.',
        'paginator' => $waits, 'open' => request()->filled('waits_page'),
        'intro' => 'Every Wait Request'.($filters['student'] ? ' from “'.$filters['student'].'”' : '')." with its Pickup Point and the Driver's response, newest date first and in request order within each date.",
        'table' => 'admin.trip-history.partials.waits-table', 'tableData' => ['rows' => $waits, 'printMode' => false],
    ])
    @include('admin.trip-history.partials.table-section', [
        'id' => 'tripActivity', 'marker' => 'data-trip-activity', 'title' => 'Trip Activity Logs', 'noun' => 'event', 'last' => true,
        'icon' => 'audit', 'subtitle' => 'Trip starts and ends, Driver responses and alerts, in time order.',
        'paginator' => $activity, 'open' => request()->filled('activity_page'),
        'intro' => 'Trip start and end, Wait Requests and Driver Responses, overspeed alerts, and other Trip events, in time order. Boarding scans are left out because the Daily Student Summary already shows each boarding.',
        'table' => 'admin.trip-history.partials.activity-table', 'tableData' => ['rows' => $activity, 'printMode' => false],
    ])
</div>
<script>
    // Each table starts hidden. Tables this viewer opened stay open in this browser tab (so filtering or paging
    // does not hide them again), and a table the address points to (#table, from a page link or the jump bar)
    // is opened first. Bootstrap's collapse handles the Show / Hide button itself.
    document.addEventListener('DOMContentLoaded', function () {
        var storageKey = 'tripHistoryOpenTables';
        var sections = Array.prototype.slice.call(document.querySelectorAll('[data-trip-section]'));
        var panelOf = function (section) { return section.querySelector('[data-trip-table]'); };
        var isOpen = function (section) { return panelOf(section).classList.contains('show'); };
        var openSection = function (section) {
            var toggle = section.querySelector('[data-trip-toggle]');
            panelOf(section).classList.add('show');
            toggle.classList.remove('collapsed');
            toggle.setAttribute('aria-expanded', 'true');
        };
        var save = function () {
            try {
                window.sessionStorage.setItem(storageKey, JSON.stringify(sections.filter(isOpen).map(function (section) { return section.id; })));
            } catch (error) {}
        };
        var remembered = [];
        try {
            remembered = JSON.parse(window.sessionStorage.getItem(storageKey) || '[]');
        } catch (error) {}

        sections.forEach(function (section) {
            if (remembered.indexOf(section.id) !== -1 || window.location.hash === '#' + section.id) {
                openSection(section);
            }
            panelOf(section).addEventListener('shown.bs.collapse', save);
            panelOf(section).addEventListener('hidden.bs.collapse', save);
        });
        save();

        // The jump bar opens its table and scrolls to it here, because the browser's own #link jump does not
        // scroll on this layout.
        document.querySelectorAll('.trip-history-jump a[href^="#"]').forEach(function (link) {
            link.addEventListener('click', function (event) {
                var section = document.getElementById(link.getAttribute('href').slice(1));
                if (!section || !section.hasAttribute('data-trip-section')) {
                    return;
                }
                event.preventDefault();
                openSection(section);
                save();
                section.scrollIntoView({ block: 'start', behavior: 'smooth' });
                window.history.replaceState(null, '', '#' + section.id);
            });
        });
    });

    // Page links end in #<table>; bring that table into view once the page has loaded, because the browser's own
    // jump to it is not reliable on this layout. Only the three Trip History tables are targeted.
    window.addEventListener('load', function () {
        var target = window.location.hash ? document.getElementById(window.location.hash.slice(1)) : null;
        if (target && target.hasAttribute('data-trip-section')) {
            target.scrollIntoView({ block: 'start', behavior: 'instant' });
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        var form = document.querySelector('[data-trip-history-filters]');
        if (!form) return;

        var busSelect = form.querySelector('#bus_id');
        var driverSelect = form.querySelector('#driver_id');
        var note = document.getElementById('busDriverPairNote');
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
    });
</script>
@endsection
