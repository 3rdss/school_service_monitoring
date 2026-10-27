{{--
    One row per Student per date. Each Trip column lists every boarding in time order. Bus and Driver show one
    value when it was the same all day, or each value with its Trip when the Student rode different ones.
    The Trips filter hides the other Trip's columns.
--}}
@include('admin.trip-history.partials.flat-table-styles')
@php
    $trips = array_values(array_filter([
        $direction === 'return' ? null : 'Morning',
        $direction === 'outbound' ? null : 'Afternoon',
    ]));
    $showStatus = $direction === 'both';
    $columnCount = 4 + ($showStatus ? 1 : 0) + count($trips) * 2;
    $statusClass = ['Both Trips' => 'is-both', 'Morning only' => 'is-morning', 'Afternoon only' => 'is-afternoon'];
@endphp
<div class="trip-flat-wrap">
    <table class="trip-flat trip-flat-summary" data-table="summary" aria-label="Daily Student Summary">
        <thead>
            <tr>
                <th scope="col">Date</th>
                <th scope="col">Student Name</th>
                @if($showStatus)<th scope="col">Overall Status</th>@endif
                @foreach($trips as $trip)
                    <th scope="col" class="trip-flat-session-head is-{{ strtolower($trip) }}">{{ $trip }} Boarding</th>
                    <th scope="col" class="trip-flat-session-head is-{{ strtolower($trip) }}">{{ $trip }} Pickup</th>
                @endforeach
                <th scope="col">Bus</th>
                <th scope="col">Driver</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    <td class="trip-flat-nowrap">{{ $row['date'] }}</td>
                    <td class="trip-flat-strong">{{ $row['student'] }}</td>
                    @if($showStatus)
                        <td class="trip-flat-nowrap"><span class="trip-flat-status {{ $statusClass[$row['status']] }}">{{ $row['status'] }}</span></td>
                    @endif
                    @foreach($trips as $trip)
                        @php $entries = $row[$trip]; @endphp
                        <td class="trip-flat-nowrap">
                            @forelse($entries as $entry)
                                <div class="trip-flat-entry"><span class="trip-flat-strong">{{ $entry['time'] }}</span> @if($printMode)<span class="trip-flat-muted">(#{{ $entry['trip_id'] }})</span>@else<a href="{{ route('admin.trip-history.show', $entry['trip_id']) }}" class="trip-flat-trip-ref" title="Individual Trip Details">(#{{ $entry['trip_id'] }})</a>@endif</div>
                            @empty
                                <span class="trip-flat-none">No boarding recorded</span>
                            @endforelse
                        </td>
                        <td>
                            @forelse($entries as $entry)
                                <div @class(['trip-flat-entry', 'trip-flat-muted' => $entry['pickup'] === 'Not recorded'])>{{ $entry['pickup'] }}</div>
                            @empty
                                <span class="trip-flat-muted" aria-label="Not applicable">—</span>
                            @endforelse
                        </td>
                    @endforeach
                    <td>@foreach($row['buses'] as $bus)<div class="trip-flat-entry">{{ $bus }}</div>@endforeach</td>
                    <td>@foreach($row['drivers'] as $driver)<div class="trip-flat-entry">{{ $driver }}</div>@endforeach</td>
                </tr>
            @empty
                <tr><td colspan="{{ $columnCount }}" class="trip-flat-empty">No Student boardings match the selected filters.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
