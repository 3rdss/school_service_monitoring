@extends('layouts.app')

@section('content')
    @include('driver.partials.navigation-styles')

    <style>
        body > nav.navbar { display: none !important; }
        body > main.py-4 { padding-top: 73px !important; padding-bottom: 3rem !important; }
        .driver-history-shell { max-width: 1320px; margin: 0 auto; padding: 2.5rem 1.5rem 0; }
        .driver-history-card { border: 1px solid #e3e9e6; border-radius: 1rem; }
        .driver-history-status { display: inline-flex; align-items: center; min-height: 32px; padding: .35rem .7rem; border-radius: 999px; background: #e9f8f0; color: #075c36; font-weight: 700; }

        @media (max-width: 767.98px) {
            .driver-history-shell { padding: 1.5rem 1rem 0; }
            .driver-history-table thead { display: none; }
            .driver-history-table,
            .driver-history-table tbody,
            .driver-history-table tr,
            .driver-history-table td { display: block; width: 100%; }
            .driver-history-table tr { margin-bottom: 1rem; padding: .35rem 1rem; border: 1px solid #dfe6e2; border-radius: .85rem; background: #fff; }
            .driver-history-table td { display: grid; grid-template-columns: minmax(7rem, 42%) 1fr; gap: .75rem; padding: .65rem 0; border: 0; border-bottom: 1px solid #edf1ef; text-align: right; overflow-wrap: anywhere; }
            .driver-history-table td:last-child { border-bottom: 0; }
            .driver-history-table td::before { content: attr(data-label); color: #53645b; font-weight: 700; text-align: left; }
        }

        @media (max-width: 575.98px) {
            .driver-history-shell { padding-inline: .75rem; }
            .driver-history-card .card-body { padding: 1rem; }
        }
    </style>

    @include('driver.partials.navigation', ['pageLabel' => 'Boarding History'])

    <div class="driver-history-shell" id="driverBoardingHistoryTop">
        <div class="mb-4">
            <div class="text-uppercase fw-bold small text-success mb-1">Boarding records</div>
            <h1 class="h2 fw-bold mb-2">Boarding History</h1>
            <p class="text-muted mb-0">Review students you boarded during your assigned trips.</p>
        </div>

        <section class="card driver-history-card shadow-sm" aria-labelledby="boardingHistoryTitle">
            <div class="card-body p-4">
                <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-3">
                    <h2 class="h5 fw-bold mb-0" id="boardingHistoryTitle">Your boarding records</h2>
                    <a href="{{ route('driver.dashboard') }}" class="btn btn-outline-success">Back to Dashboard</a>
                </div>

                @if ($boardingLogs->isEmpty())
                    <div class="border rounded-3 bg-light p-4 text-center">
                        <div class="fw-bold mb-1">No boarding records yet</div>
                        <div class="text-muted">Completed boarding actions will appear here.</div>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle driver-history-table mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">Student</th>
                                    <th scope="col">Student ID</th>
                                    <th scope="col">Bus</th>
                                    <th scope="col">Pickup Point</th>
                                    <th scope="col">Date</th>
                                    <th scope="col">Time</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Source</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($boardingLogs as $log)
                                    <tr>
                                        <td data-label="Student" class="fw-semibold">{{ $log->student?->full_name ?? 'Unavailable' }}</td>
                                        <td data-label="Student ID">{{ $log->student?->student_id_number ?? 'Unavailable' }}</td>
                                        <td data-label="Bus">{{ $log->bus?->bus_name ?? 'Unavailable' }}</td>
                                        <td data-label="Pickup Point">{{ $log->pickupPoint?->pickup_point_name ?? 'Unavailable' }}</td>
                                        <td data-label="Date">{{ $log->boarded_at?->format('M d, Y') ?? 'Unavailable' }}</td>
                                        <td data-label="Time">{{ $log->boarded_at?->format('h:i A') ?? 'Unavailable' }}</td>
                                        <td data-label="Status"><span class="driver-history-status">{{ ucfirst($log->boarding_status) }}</span></td>
                                        <td data-label="Source">{{ $log->scan_source_label }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($boardingLogs->hasPages())
                        <div class="mt-4">{{ $boardingLogs->links() }}</div>
                    @endif
                @endif
            </div>
        </section>
    </div>
@endsection
