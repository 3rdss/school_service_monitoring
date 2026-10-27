{{-- One row per confirmed boarding. Every row is a boarding that happened, so there is no Status column. --}}
@include('admin.trip-history.partials.flat-table-styles')
<div class="trip-flat-wrap">
    <table class="trip-flat" data-table="boardings" aria-label="Student Boardings">
        <thead>
            <tr>
                <th scope="col">Trip ID</th>
                <th scope="col">Student Name</th>
                <th scope="col">Date</th>
                <th scope="col">Session</th>
                <th scope="col">Bus Name</th>
                <th scope="col">Driver Name</th>
                <th scope="col">Boarding Time</th>
                <th scope="col">Pickup Point</th>
                <th scope="col">Method</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    <td class="trip-flat-trip">@if($printMode)#{{ $row['trip_id'] }}@else<a href="{{ route('admin.trip-history.show', $row['trip_id']) }}" title="Individual Trip Details">#{{ $row['trip_id'] }}</a>@endif</td>
                    <td>{{ $row['student'] }}</td>
                    <td class="trip-flat-nowrap">{{ $row['date'] }}</td>
                    <td class="trip-flat-nowrap">{{ $row['session'] }}</td>
                    <td>{{ $row['bus'] }}</td>
                    <td>{{ $row['driver'] }}</td>
                    <td class="trip-flat-nowrap">{{ $row['boarding_time'] }}</td>
                    <td @class(['trip-flat-muted' => $row['pickup_point'] === 'Not recorded'])>{{ $row['pickup_point'] }}</td>
                    <td class="trip-flat-nowrap">{{ $row['method'] }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="trip-flat-empty">No Student boardings match the selected filters.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
