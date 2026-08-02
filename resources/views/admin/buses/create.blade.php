@extends('layouts.app')

@section('content')
@include('partials.admin-bus-management-styles')
<div class="bus-management container py-4 py-lg-5">
    <div class="bus-management-header card mb-4"><div class="card-body p-4">
        <div class="d-flex align-items-start gap-3">
            <div class="bus-management-icon" aria-hidden="true">@include('partials.admin-dashboard-icon', ['name' => 'bus'])</div>
            <div><div class="text-uppercase small fw-bold text-success mb-1">New Fleet Record</div><h1 class="h3 fw-bold mb-2">Create Bus</h1><p class="text-muted mb-0">Add the bus details now; route assignment can be completed later.</p></div>
        </div>
    </div></div>

    <div class="bus-management-panel card">
        <div class="card-body p-4">
            <form action="{{ route('admin.buses.store') }}" method="POST" data-submit-guard="true">
                @csrf

                <div class="bus-management-form-section mb-3">
                    <div class="bus-management-section-title mb-3">Vehicle Identification</div>
                    <div class="row g-3">
                    <div class="col-md-6">
                        <label for="bus_name" class="form-label">Bus Name</label>
                        <input
                            type="text"
                            name="bus_name"
                            id="bus_name"
                            class="form-control @error('bus_name') is-invalid @enderror"
                            value="{{ old('bus_name') }}"
                            required
                        >
                        @error('bus_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="capacity" class="form-label">Capacity</label>
                        <input type="number" name="capacity" id="capacity" class="form-control @error('capacity') is-invalid @enderror" value="{{ old('capacity') }}" min="1" placeholder="Optional">
                        @error('capacity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    </div>
                </div>

                <div class="bus-management-form-section mb-3">
                    <div class="bus-management-section-title mb-3">Assignment and Availability</div>
                    <div class="row g-3">
                    <div class="col-md-6">
                        <label for="plate_number" class="form-label">Plate Number</label>
                        <input
                            type="text"
                            name="plate_number"
                            id="plate_number"
                            class="form-control @error('plate_number') is-invalid @enderror"
                            value="{{ old('plate_number') }}"
                            required
                        >
                        @error('plate_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @else
                            <div class="form-text text-secondary">
                                Use the registered plate or conduction number. Letters are saved uppercase; examples: ABC 1234, ABC-1234, or TEMP 123.
                            </div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="route_id" class="form-label">Assigned Route</label>
                        <select
                            name="route_id"
                            id="route_id"
                            class="form-select @error('route_id') is-invalid @enderror"
                        >
                            <option value="">No Route Assigned Yet</option>
                            @foreach ($routes as $route)
                                <option value="{{ $route->id }}" {{ old('route_id') == $route->id ? 'selected' : '' }}>
                                    {{ $route->route_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('route_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @else
                            <div class="form-text text-secondary">
                                <span aria-hidden="true">Info:</span>
                                You can save this bus now and <span class="fw-semibold">assign a route later</span>.
                                A route is needed <span class="fw-semibold">before trips and live tracking</span>.
                            </div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="status" class="form-label">Bus Status</label>
                        <select
                            name="status"
                            id="status"
                            class="form-select @error('status') is-invalid @enderror"
                            required
                        >
                            <option value="available" {{ old('status') === 'available' ? 'selected' : '' }}>Available</option>
                            <option value="maintenance" {{ old('status') === 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                            <option value="not_available" {{ old('status') === 'not_available' ? 'selected' : '' }}>Not Available</option>
                        </select>
                        @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    </div>
                </div>

                <div class="bus-management-form-section">
                    <div class="bus-management-section-title mb-3">Administrative Notes</div>
                    <div class="row g-3">
                    <div class="col-12">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea
                            name="notes"
                            id="notes"
                            rows="4"
                            class="form-control @error('notes') is-invalid @enderror"
                        >{{ old('notes') }}</textarea>
                        @error('notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    </div>
                </div>

                <div class="mt-4 d-flex flex-column flex-sm-row gap-2">
                    <button type="submit" class="btn btn-success" data-submitting-text="Saving Bus...">Save Bus</button>
                    <a href="{{ route('admin.buses.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

@include('partials.admin-bus-form-behavior')
@endsection
