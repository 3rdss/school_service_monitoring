@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="mb-3">
        <h1 class="mb-1">Create Bus</h1>
        <p class="text-muted mb-0">Create a new bus for your barangay.</p>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('admin.buses.store') }}" method="POST">
                @csrf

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

                    <div class="col-md-6">
                        <label for="capacity" class="form-label">Capacity</label>
                        <input
                            type="number"
                            name="capacity"
                            id="capacity"
                            class="form-control @error('capacity') is-invalid @enderror"
                            value="{{ old('capacity') }}"
                            min="1"
                        >
                        @error('capacity')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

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

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-success">Save Bus</button>
                    <a href="{{ route('admin.buses.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
