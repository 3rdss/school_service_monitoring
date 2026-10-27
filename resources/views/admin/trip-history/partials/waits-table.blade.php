{{-- One row per Wait Request on a matching Trip, with its Pickup Point and the Driver's response. --}}
@include('admin.trip-history.partials.flat-table-styles')
<div class="trip-flat-wrap">
    <table class="trip-flat" data-table="waits" aria-label="Wait Requests">
        <thead>
            <tr>
                <th scope="col">Trip ID</th>
                <th scope="col">Student Name</th>
                <th scope="col">Date</th>
                <th scope="col">Trip</th>
                <th scope="col">Bus</th>
                <th scope="col">Driver</th>
                <th scope="col">Pickup Point</th>
                <th scope="col">Driver Response</th>
                <th scope="col">Response Time</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    <td class="trip-flat-trip">@if($printMode)#{{ $row['trip_id'] }}@else<a href="{{ route('admin.trip-history.show', $row['trip_id']) }}" title="Individual Trip Details">#{{ $row['trip_id'] }}</a>@endif</td>
                    <td class="trip-flat-strong">{{ $row['student'] }}</td>
                    <td class="trip-flat-nowrap">{{ $row['date'] }}</td>
                    <td class="trip-flat-nowrap">@if(in_array($row['trip'], ['Morning', 'Afternoon'], true))<span class="trip-flat-session is-{{ strtolower($row['trip']) }}">{{ $row['trip'] }}</span>@else{{ $row['trip'] }}@endif</td>
                    <td>{{ $row['bus'] }}</td>
                    <td>{{ $row['driver'] }}</td>
                    <td @class(['trip-flat-muted' => $row['pickup_point'] === 'Not recorded'])>{{ $row['pickup_point'] }}</td>
                    <td @class(['trip-flat-alert' => str_starts_with($row['response'], 'Denied'), 'trip-flat-none' => $row['response'] === 'No response'])>{{ $row['response'] }}</td>
                    <td class="trip-flat-nowrap">@if($row['response_time'] === '')<span class="trip-flat-muted" aria-label="Not recorded">—</span>@else{{ $row['response_time'] }}@endif</td>
                </tr>
            @empty
                <tr><td colspan="9" class="trip-flat-empty">No Wait Requests match the selected filters.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
