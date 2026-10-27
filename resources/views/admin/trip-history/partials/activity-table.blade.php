{{-- Trip lifecycle events only; boardings are already listed in the Daily Student Summary. --}}
@include('admin.trip-history.partials.flat-table-styles')
<div class="trip-flat-wrap">
    <table class="trip-flat" data-table="activity" aria-label="Trip Activity Logs">
        <thead>
            <tr>
                <th scope="col">Date</th>
                <th scope="col">Time</th>
                <th scope="col">Trip ID</th>
                <th scope="col">Bus</th>
                <th scope="col">Driver</th>
                <th scope="col">Action Taken</th>
                <th scope="col">Details / Remarks</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    <td class="trip-flat-nowrap">{{ $row['date'] }}</td>
                    <td class="trip-flat-nowrap">{{ $row['time'] }}</td>
                    <td class="trip-flat-trip">@if($printMode)#{{ $row['trip_id'] }}@else<a href="{{ route('admin.trip-history.show', $row['trip_id']) }}" title="Individual Trip Details">#{{ $row['trip_id'] }}</a>@endif</td>
                    <td>{{ $row['bus'] }}</td>
                    <td>{{ $row['driver'] }}</td>
                    <td @class(['trip-flat-action', 'trip-flat-alert' => $row['alert']])>{{ $row['action'] }}</td>
                    <td @class(['trip-flat-alert' => $row['alert'], 'trip-flat-muted' => $row['details'] === ''])>{{ $row['details'] === '' ? '—' : $row['details'] }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="trip-flat-empty">No Trip activity matches the selected filters.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
