@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="mb-3">
        <h1 class="mb-1">Edit Pickup Point</h1>
        <p class="text-muted mb-0">Update pickup point details for your barangay.</p>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('admin.pickup-points.update', $pickupPoint) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="pickup_point_name" class="form-label">Pickup Point Name</label>
                        <input
                            type="text"
                            name="pickup_point_name"
                            id="pickup_point_name"
                            class="form-control @error('pickup_point_name') is-invalid @enderror"
                            value="{{ old('pickup_point_name', $pickupPoint->pickup_point_name) }}"
                            required
                        >
                        @error('pickup_point_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="route_model_id" class="form-label">Route</label>
                        <select
                            name="route_model_id"
                            id="route_model_id"
                            class="form-select @error('route_model_id') is-invalid @enderror"
                            required
                        >
                            <option value="">Select Route</option>
                            @foreach ($routes as $route)
                                <option value="{{ $route->id }}" {{ old('route_model_id', $pickupPoint->route_model_id) == $route->id ? 'selected' : '' }}>
                                    {{ $route->route_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('route_model_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="pickup_point_description" class="form-label">Pickup Point Description</label>
                        <textarea
                            name="pickup_point_description"
                            id="pickup_point_description"
                            rows="4"
                            class="form-control @error('pickup_point_description') is-invalid @enderror"
                        >{{ old('pickup_point_description', $pickupPoint->pickup_point_description) }}</textarea>
                        @error('pickup_point_description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-success">Update Pickup Point</button>
                    <a href="{{ route('admin.pickup-points.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection