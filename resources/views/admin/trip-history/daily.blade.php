@extends('layouts.app')

@section('content')
@include('partials.admin-trip-history-styles')
<div class="trip-history container py-4 py-lg-5">
    <div class="trip-history-header card mb-4"><div class="card-body p-4"><div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
        <div><div class="text-uppercase small fw-bold text-success mb-1">Daily Operational Report</div><h1 class="h3 fw-bold mb-2">{{ \Illuminate\Support\Carbon::parse($validatedDate)->format('F d, Y') }}</h1><p class="text-muted mb-0">Morning and Afternoon Trips with recorded boarding and Wait Request activity.</p></div>
        <div class="d-flex flex-wrap gap-2"><a class="btn btn-outline-success" href="{{ route('admin.trip-history.print', ['date' => $validatedDate] + request()->only(['bus_id','driver_id','trip_direction'])) }}" target="_blank" rel="noopener">Print Daily Report</a><a href="{{ route('admin.trip-history.index', request()->only(['date_from','date_to','bus_id','driver_id','trip_direction'])) }}" class="btn btn-outline-secondary">Back to Reports</a></div>
    </div></div></div>

    @php
        $totalBoardings = (int) $trips->sum('boarding_logs_count');
        $totalWaitRequests = (int) $waitingStates->flatten(1)->where('action_type', 'wait_request')->count();
        $totalActivityLogs = (int) $auditLogs->flatten(1)->count();
    @endphp
    <section class="trip-history-panel card mb-4"><div class="card-body p-4">
        <h2 class="h5 fw-bold mb-3">Daily Summary</h2>
        <div class="row g-3"><div class="col-6 col-lg-3"><div class="border rounded-3 p-3 h-100"><div class="small text-muted">Trips</div><div class="h4 fw-bold mb-0">{{ $trips->count() }}</div></div></div><div class="col-6 col-lg-3"><div class="border rounded-3 p-3 h-100"><div class="small text-muted">Boarding Events</div><div class="h4 fw-bold mb-0">{{ $totalBoardings }}</div></div></div><div class="col-6 col-lg-3"><div class="border rounded-3 p-3 h-100"><div class="small text-muted">Wait Requests</div><div class="h4 fw-bold mb-0">{{ $totalWaitRequests }}</div></div></div><div class="col-6 col-lg-3"><div class="border rounded-3 p-3 h-100"><div class="small text-muted">Trip Activity Logs</div><div class="h4 fw-bold mb-0">{{ $totalActivityLogs }}</div></div></div></div>
    </div></section>

    <section class="trip-history-panel card mb-4"><div class="card-body p-4">
            <div class="mb-3"><h2 class="h5 fw-bold mb-1">Daily Student Boarding Summary <span class="badge rounded-pill text-bg-light border text-dark">{{ $dailyBoardingSummary->count() }} unique {{ $dailyBoardingSummary->count() === 1 ? 'Student' : 'Students' }}</span></h2><p class="small text-muted mb-0">One row per Student, with the service date and boarding times shown separately.</p></div>
        @if($dailyBoardingSummary->isEmpty())
            <div class="trip-history-empty">No Students boarded on this date with the selected filters.</div>
        @else
            <div class="trip-history-table-wrap"><table class="trip-history-table boarding-summary-table boarding-summary-table--{{ $filters['trip_direction'] }} table align-middle mb-0"><thead><tr>
                <th scope="col">Student</th><th scope="col">Date</th><th scope="col">Time</th>
                @if($filters['trip_direction'] !== 'return')<th scope="col">Morning Trip</th>@endif
                @if($filters['trip_direction'] !== 'outbound')<th scope="col">Afternoon Trip</th>@endif
                @if($filters['trip_direction'] === 'both')<th scope="col">Boarding Pattern</th>@endif
            </tr></thead><tbody>
                @foreach($dailyBoardingSummary as $studentRow)
                    @php
                        $patternClass = match ($studentRow['pattern']) {
                            'Both Trips' => 'text-bg-dark',
                            'Morning only' => 'text-bg-success',
                            'Afternoon only' => 'text-bg-primary',
                            default => 'text-bg-secondary',
                        };
                    @endphp
                    <tr>
                        <td data-label="Student"><strong>{{ $studentRow['student_name'] }}</strong></td>
                        <td data-label="Date">{{ \Illuminate\Support\Carbon::parse($validatedDate)->format('M d, Y') }}</td>
                        <td data-label="Time">
                            @foreach($studentRow['times'] as $boardingTime)
                                <div class="boarding-summary-time-entry {{ $boardingTime['period'] === 'Afternoon' ? 'boarding-summary-time-entry--afternoon' : '' }}">
                                    <span class="badge rounded-pill {{ $boardingTime['period'] === 'Afternoon' ? 'text-bg-primary' : 'text-bg-success' }}">{{ $boardingTime['period'] }}</span>
                                    <span class="boarding-summary-time">{{ $boardingTime['time'] }}</span>
                                </div>
                            @endforeach
                        </td>
                        @if($filters['trip_direction'] !== 'return')
                            <td data-label="Morning Trip">
                                @forelse($studentRow['morning'] as $boarding)
                                    <div class="boarding-summary-entry boarding-summary-entry--morning"><span class="boarding-summary-trip">Trip #{{ $boarding['trip_id'] }}</span></div>
                                @empty
                                    <span class="boarding-summary-empty">Not boarded</span>
                                @endforelse
                            </td>
                        @endif
                        @if($filters['trip_direction'] !== 'outbound')
                            <td data-label="Afternoon Trip">
                                @forelse($studentRow['afternoon'] as $boarding)
                                    <div class="boarding-summary-entry boarding-summary-entry--afternoon"><span class="boarding-summary-trip">Trip #{{ $boarding['trip_id'] }}</span></div>
                                @empty
                                    <span class="boarding-summary-empty">Not boarded</span>
                                @endforelse
                            </td>
                        @endif
                        @if($filters['trip_direction'] === 'both')
                            <td data-label="Boarding Pattern"><span class="badge rounded-pill {{ $patternClass }}">{{ $studentRow['pattern'] }}</span></td>
                        @endif
                    </tr>
                @endforeach
            </tbody></table></div>
        @endif
    </div></section>

    <div class="alert alert-info">Only boarding, waiting-state, and audit records linked to this Company and Trip are included. Older records without a Trip link are not assigned to a Morning or Afternoon Trip.</div>

    <section class="trip-history-panel card"><div class="card-body p-4">
        @if($trips->isEmpty())
            <div class="text-center text-muted py-5">No Trips found for this date and filter.</div>
        @else
            @include('admin.trip-history.partials.daily-periods', ['trips' => $trips, 'waitingStates' => $waitingStates, 'auditLogs' => $auditLogs])
        @endif
    </div></section>
</div>
@endsection
