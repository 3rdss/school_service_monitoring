@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="mb-4">
        <h1 class="mb-1">Driver Dashboard</h1>
        <p class="text-muted mb-0">View your assigned bus, active trip state, waiting states, and QR groundwork.</p>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <strong>Assigned Bus</strong>
        </div>
        <div class="card-body">
            @if ($driver->bus)
                <p class="mb-1"><strong>Bus:</strong> {{ $driver->bus->bus_name }}</p>
                <p class="mb-1"><strong>Plate Number:</strong> {{ $driver->bus->plate_number }}</p>
                <p class="mb-1"><strong>Status:</strong> {{ ucfirst(str_replace('_', ' ', $driver->bus->status)) }}</p>
                <p class="mb-0"><strong>Route:</strong> {{ $driver->bus->route?->route_name ?? 'No route assigned yet' }}</p>
            @else
                <p class="mb-0 text-muted">No bus assigned yet.</p>
            @endif
        </div>
    </div>
    
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-4">
            <h2 class="h5 fw-bold mb-3">Barangay Announcements</h2>

            @if ($announcements->isEmpty())
                <div class="text-muted">No announcements available right now.</div>
            @else
                <div class="d-grid gap-3">
                    @foreach ($announcements as $announcement)
                        <div class="border rounded p-3">
                            <h3 class="h6 fw-bold mb-1">{{ $announcement->title }}</h3>
                            <div class="text-muted small mb-2">
                                {{ optional($announcement->published_at)->format('M d, Y h:i A') ?? '—' }}
                            </div>
                            <p class="mb-0">{{ $announcement->message }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-4">
            <h2 class="h5 fw-bold mb-3">Schedule Visibility</h2>

            @if ($visibleSchedules->isEmpty())
                <div class="text-muted">No schedules available right now.</div>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Route</th>
                                <th>Departure</th>
                                <th>Arrival</th>
                                <th>Days</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($visibleSchedules as $schedule)
                                <tr>
                                    <td>{{ $schedule->route?->route_name ?? '—' }}</td>
                                    <td>{{ \Carbon\Carbon::parse($schedule->departure_time)->format('h:i A') }}</td>
                                    <td>{{ \Carbon\Carbon::parse($schedule->arrival_time)->format('h:i A') }}</td>
                                    <td>
                                        {{ collect([
                                            $schedule->monday ? 'Mon' : null,
                                            $schedule->tuesday ? 'Tue' : null,
                                            $schedule->wednesday ? 'Wed' : null,
                                            $schedule->thursday ? 'Thu' : null,
                                            $schedule->friday ? 'Fri' : null,
                                            $schedule->saturday ? 'Sat' : null,
                                            $schedule->sunday ? 'Sun' : null,
                                        ])->filter()->implode(', ') ?: '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <strong>Trip Controls</strong>
        </div>
        <div class="card-body">
            @if ($driver->bus)
                @if ($activeTrip)
                    <div class="alert alert-info">
                        <div><strong>Current Trip Status:</strong> Active</div>
                        <div><strong>Started At:</strong> {{ $activeTrip->started_at?->format('Y-m-d h:i A') }}</div>
                        <div><strong>Bus:</strong> {{ $activeTrip->bus?->bus_name ?? '—' }}</div>
                    </div>

                    <form action="{{ route('driver.trips.end') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-danger">
                            End Trip
                        </button>
                    </form>
                @else
                    <form action="{{ route('driver.trips.start') }}" method="POST" class="row g-3 align-items-start">
                        @csrf

                        <div class="col-lg-8">
                            <label for="notes" class="form-label">Trip Notes (Optional)</label>
                            <textarea
                                name="notes"
                                id="notes"
                                rows="3"
                                class="form-control"
                                placeholder="Optional trip notes"
                            >{{ old('notes') }}</textarea>
                        </div>

                        <div class="col-lg-4 d-grid">
                            <label class="form-label d-none d-lg-block">&nbsp;</label>
                            <button type="submit" class="btn btn-primary">
                                Start Trip
                            </button>
                        </div>
                    </form>
                @endif
            @else
                <p class="mb-0 text-muted">Assign a bus first before using trip controls.</p>
            @endif
        </div>
    </div>
    <div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-4">
        <h2 class="h5 fw-bold mb-3">Driver Live Location Groundwork</h2>

        <form action="{{ route('driver.location.update') }}" method="POST" id="driverLocationForm">
            @csrf

            <input type="hidden" name="latitude" id="driverLatitude">
            <input type="hidden" name="longitude" id="driverLongitude">

            <div class="mb-3">
                <label for="speed_kmh" class="form-label">Speed (km/h) - Optional</label>
                <input
                    type="number"
                    step="0.01"
                    min="0"
                    max="300"
                    name="speed_kmh"
                    id="speed_kmh"
                    class="form-control"
                    placeholder="Example: 25.50"
                >
                <div class="form-text">
                    Temporary groundwork only. Real automatic driver GPS updates will come later.
                </div>
            </div>

            <button type="submit" class="btn btn-primary">
                Send Current Location
            </button>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const driverLocationForm = document.getElementById('driverLocationForm');

        if (!driverLocationForm) {
            return;
        }

        driverLocationForm.addEventListener('submit', function (event) {
            event.preventDefault();

            if (!navigator.geolocation) {
                alert('Geolocation is not supported by your browser.');
                return;
            }

            navigator.geolocation.getCurrentPosition(
                function (position) {
                    document.getElementById('driverLatitude').value = position.coords.latitude;
                    document.getElementById('driverLongitude').value = position.coords.longitude;
                    driverLocationForm.submit();
                },
                function () {
                    alert('Location access is required for this action.');
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                }
            );
        });
    });
</script>
    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <strong>QR Validation Groundwork</strong>
        </div>
        <div class="card-body">
            @if ($driver->bus)
                <form action="{{ route('driver.qr.validate.store') }}" method="POST" class="row g-3 align-items-start">
                    @csrf

                    <div class="col-lg-8">
                        <label for="qr_token" class="form-label">QR Token</label>
                        <input
                            type="text"
                            name="qr_token"
                            id="qr_token"
                            class="form-control @error('qr_token') is-invalid @enderror"
                            value="{{ old('qr_token') }}"
                            placeholder="Paste 64-character QR token here"
                            maxlength="64"
                            autocomplete="off"
                            required
                        >
                        @error('qr_token')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @else
                            <div class="form-text">Must be exactly 64 characters.</div>
                        @enderror
                    </div>

                    <div class="col-lg-4 d-grid">
                        <label class="form-label d-none d-lg-block">&nbsp;</label>
                        <button type="submit" class="btn btn-success">
                            Validate QR Token
                        </button>
                    </div>
                </form>
            @else
                <p class="mb-0 text-muted">Assign a bus first before validating QR tokens.</p>
            @endif
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <strong>Waiting Counts by Pickup Point</strong>
        </div>
        <div class="card-body">
            @if ($waitingCountsByPickupPoint->isEmpty())
                <p class="mb-0 text-muted">No active waiting states found.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Pickup Point</th>
                                <th>Active Count</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($waitingCountsByPickupPoint as $pickupPointName => $count)
                                <tr>
                                    <td>{{ $pickupPointName }}</td>
                                    <td>{{ $count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <strong>Active Waiting States</strong>
        </div>
        <div class="card-body">
            @if ($activeWaitingStates->isEmpty())
                <p class="mb-0 text-muted">No active waiting states for your assigned bus.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Student</th>
                                <th>Action Type</th>
                                <th>Pickup Point</th>
                                <th>Requested At</th>
                                <th>Driver Response</th>
                                <th style="width: 280px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($activeWaitingStates as $waitingState)
                                <tr>
                                    <td>{{ $waitingState->id }}</td>
                                    <td>{{ $waitingState->student?->full_name ?? '—' }}</td>
                                    <td>
                                        @if ($waitingState->action_type === 'wait_request')
                                            <span class="badge bg-primary">Wait Request</span>
                                        @else
                                            <span class="badge bg-success">I’m Here</span>
                                        @endif
                                    </td>
                                    <td>{{ $waitingState->pickupPoint?->pickup_point_name ?? '—' }}</td>
                                    <td>{{ $waitingState->requested_at?->format('Y-m-d h:i A') ?? '—' }}</td>
                                    <td>
                                        @if ($waitingState->driver_response === 'wait_5_minutes')
                                            Wait 5 minutes
                                        @elseif ($waitingState->driver_response === 'wait_10_minutes')
                                            Wait 10 minutes
                                        @elseif ($waitingState->driver_response === 'cannot_wait')
                                            Cannot wait
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column gap-2">
                                            @if ($waitingState->action_type === 'wait_request')
                                                <form action="{{ route('driver.waiting-states.respond', $waitingState) }}" method="POST" class="d-flex gap-2 flex-wrap">
                                                    @csrf
                                                    <select name="driver_response" class="form-select form-select-sm" style="max-width: 170px;" required>
                                                        <option value="">Select Response</option>
                                                        <option value="wait_5_minutes">Wait 5 minutes</option>
                                                        <option value="wait_10_minutes">Wait 10 minutes</option>
                                                        <option value="cannot_wait">Cannot wait</option>
                                                    </select>
                                                    <button type="submit" class="btn btn-sm btn-primary">
                                                        Submit Response
                                                    </button>
                                                </form>
                                            @endif

                                            <form action="{{ route('driver.waiting-states.done', $waitingState) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success">
                                                    Mark as Done
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <strong>Recent Boarding Logs</strong>
        </div>
        <div class="card-body">
            @if ($recentBoardingLogs->isEmpty())
                <p class="mb-0 text-muted">No boarding logs yet.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Student</th>
                                <th>Pickup Point</th>
                                <th>Boarded At</th>
                                <th>Status</th>
                                <th>Source</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentBoardingLogs as $log)
                                <tr>
                                    <td>{{ $log->id }}</td>
                                    <td>{{ $log->student?->full_name ?? '—' }}</td>
                                    <td>{{ $log->pickupPoint?->pickup_point_name ?? '—' }}</td>
                                    <td>{{ $log->boarded_at?->format('Y-m-d h:i A') ?? '—' }}</td>
                                    <td>{{ ucfirst($log->boarding_status) }}</td>
                                    <td>{{ $log->scan_source }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header">
            <strong>Recent Trips</strong>
        </div>
        <div class="card-body">
            @if ($recentTrips->isEmpty())
                <p class="mb-0 text-muted">No trips yet.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Bus</th>
                                <th>Status</th>
                                <th>Started At</th>
                                <th>Ended At</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentTrips as $trip)
                                <tr>
                                    <td>{{ $trip->id }}</td>
                                    <td>{{ $trip->bus?->bus_name ?? '—' }}</td>
                                    <td>{{ ucfirst($trip->trip_status) }}</td>
                                    <td>{{ $trip->started_at?->format('Y-m-d h:i A') ?? '—' }}</td>
                                    <td>{{ $trip->ended_at?->format('Y-m-d h:i A') ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection