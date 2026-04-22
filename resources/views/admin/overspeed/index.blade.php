@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="mb-1">Overspeed Monitoring</h1>
            <p class="text-muted mb-0">Manage the barangay overspeed limit and review overspeed records only for your barangay.</p>
        </div>

        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
            Back to Dashboard
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success shadow-sm">
            {{ session('success') }}
        </div>
    @endif

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white">
            <strong>Overspeed Speed Limit Setting</strong>
        </div>
        <div class="card-body p-4">
            <form method="POST" action="{{ route('admin.overspeed.speed-limit.update') }}" class="row g-3 align-items-end">
                @csrf
                @method('PUT')

                <div class="col-md-4 col-lg-2">
                    <label for="overspeed_limit_kmh" class="form-label">Speed Limit (km/h)</label>
                    <input
                        type="number"
                        step="0.01"
                        min="1"
                        max="300"
                        name="overspeed_limit_kmh"
                        id="overspeed_limit_kmh"
                        class="form-control @error('overspeed_limit_kmh') is-invalid @enderror"
                        value="{{ old('overspeed_limit_kmh', $barangay->overspeed_limit_kmh ?? 40) }}"
                        required
                    >
                    @error('overspeed_limit_kmh')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3 col-lg-2">
                    <button type="submit" class="btn btn-primary w-100">
                        Save Limit
                    </button>
                </div>

                <div class="col-12">
                    <div class="form-text">
                        This overspeed limit applies to future overspeed detections for your barangay only.
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white">
            <strong>Overspeed Records History</strong>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.overspeed.index') }}" class="row g-3 align-items-end mb-4">
                <div class="col-md-4 col-lg-4">
                    <label for="search" class="form-label">Search Driver or Bus</label>
                    <input
                        type="text"
                        name="search"
                        id="search"
                        class="form-control"
                        value="{{ $search }}"
                        placeholder="Enter driver name or bus name"
                    >
                </div>

                <div class="col-md-2 col-lg-2">
                    <label for="preset" class="form-label">Preset</label>
                    <select name="preset" id="preset" class="form-select">
                        <option value="all" {{ $preset === 'all' ? 'selected' : '' }}>All</option>
                        <option value="today" {{ $preset === 'today' ? 'selected' : '' }}>Today</option>
                        <option value="this_week" {{ $preset === 'this_week' ? 'selected' : '' }}>This Week</option>
                        <option value="this_month" {{ $preset === 'this_month' ? 'selected' : '' }}>This Month</option>
                    </select>
                </div>

                <div class="col-md-2 col-lg-2">
                    <label for="from_date" class="form-label">From Date</label>
                    <input
                        type="date"
                        name="from_date"
                        id="from_date"
                        class="form-control"
                        value="{{ $fromDate }}"
                    >
                </div>

                <div class="col-md-2 col-lg-2">
                    <label for="to_date" class="form-label">To Date</label>
                    <input
                        type="date"
                        name="to_date"
                        id="to_date"
                        class="form-control"
                        value="{{ $toDate }}"
                    >
                </div>

                <div class="col-md-1 col-lg-1 d-grid">
                    <button type="submit" class="btn btn-primary w-100">
                        Apply Filters
                    </button>
                </div>

                <div class="col-md-1 col-lg-1 d-grid">
                    <a href="{{ route('admin.overspeed.index') }}" class="btn btn-outline-secondary w-100">
                        Reset
                    </a>
                </div>
            </form>

            @if ($overspeedEvents->isEmpty())
                <p class="mb-0 text-muted">No overspeed records found yet.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Detected At</th>
                                <th>Driver</th>
                                <th>Bus</th>
                                <th>Trip ID</th>
                                <th>Detected Speed</th>
                                <th>Speed Limit</th>
                                <th>Latitude</th>
                                <th>Longitude</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($overspeedEvents as $event)
                                <tr>
                                    <td>{{ $event->detected_at?->format('Y-m-d h:i A') ?? '—' }}</td>
                                    <td>{{ $event->driver?->full_name ?? '—' }}</td>
                                    <td>{{ $event->bus?->bus_name ?? '—' }}</td>
                                    <td>{{ $event->trip_id }}</td>
                                    <td>{{ number_format((float) $event->detected_speed_kmh, 2) }} km/h</td>
                                    <td>{{ number_format((float) $event->speed_limit_kmh, 2) }} km/h</td>
                                    <td>{{ number_format((float) $event->latitude, 7) }}</td>
                                    <td>{{ number_format((float) $event->longitude, 7) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $overspeedEvents->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
