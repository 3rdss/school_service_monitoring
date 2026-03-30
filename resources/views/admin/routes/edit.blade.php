@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="mb-3">
        <h1 class="mb-1">Edit Route</h1>
        <p class="text-muted mb-0">Update route details for your barangay.</p>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('admin.routes.update', $route) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-12">
                        <label for="route_name" class="form-label">Route Name</label>
                        <input
                            type="text"
                            name="route_name"
                            id="route_name"
                            class="form-control @error('route_name') is-invalid @enderror"
                            value="{{ old('route_name', $route->route_name) }}"
                            required
                        >
                        @error('route_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="route_description" class="form-label">Route Description</label>
                        <textarea
                            name="route_description"
                            id="route_description"
                            rows="5"
                            class="form-control @error('route_description') is-invalid @enderror"
                        >{{ old('route_description', $route->route_description) }}</textarea>
                        @error('route_description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-success">Update Route</button>
                    <a href="{{ route('admin.routes.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection