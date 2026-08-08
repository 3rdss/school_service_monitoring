@extends('layouts.app')

@section('content')
@include('partials.admin-driver-management-styles')

<div class="driver-management container py-4 py-lg-5">
    <div class="driver-management-header card mb-4">
        <div class="card-body p-4">
            <div class="d-flex align-items-start gap-3">
                <div class="driver-management-icon" aria-hidden="true">@include('partials.admin-dashboard-icon', ['name' => 'driver'])</div>
                <div><div class="text-uppercase small fw-bold text-success mb-1">New Driver Account</div><h1 class="h3 fw-bold mb-2">Create Driver</h1><p class="text-muted mb-0">Add the driver’s account, credentials, and optional bus assignment for your barangay.</p></div>
            </div>
        </div>
    </div>

    <div class="driver-management-panel card">
        <div class="card-body p-4">
            <form action="{{ route('admin.drivers.store') }}" method="POST" data-submit-guard="true">
                @csrf

                <div class="row g-3">
                    <div class="col-12"><div class="driver-form-section-title">Account Information</div><div class="driver-form-section-rule"></div></div>
                    <div class="col-md-6">
                        <label for="full_name" class="form-label">Full Name</label>
                        <input
                            type="text"
                            name="full_name"
                            id="full_name"
                            class="form-control @error('full_name') is-invalid @enderror"
                            value="{{ old('full_name') }}"
                            placeholder="Example: Juan Dela Cruz"
                            required
                        >
                        @error('full_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="email" class="form-label">Email</label>
                        <input
                            type="email"
                            name="email"
                            id="email"
                            class="form-control @error('email') is-invalid @enderror"
                            value="{{ old('email') }}"
                            placeholder="Example: juan@example.com"
                            required
                        >
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12"><div class="driver-form-section-title">Driver Credentials</div><div class="driver-form-section-rule"></div></div>

                    <div class="col-md-6">
                        <label for="contact_number" class="form-label">Contact Number</label>
                        <input
                            type="text"
                            name="contact_number"
                            id="contact_number"
                            class="form-control @error('contact_number') is-invalid @enderror"
                            value="{{ old('contact_number') }}"
                            placeholder="Example: 09XXXXXXXXX"
                            inputmode="numeric"
                            maxlength="11"
                            required
                        >
                        @error('contact_number')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @else
                            <div class="form-text">Must start with 09 and be exactly 11 digits.</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="license_number" class="form-label">License Number</label>
                        <input
                            type="text"
                            name="license_number"
                            id="license_number"
                            class="form-control @error('license_number') is-invalid @enderror"
                            value="{{ old('license_number') }}"
                            placeholder="Example: A01-00-123456"
                            maxlength="13"
                            required
                        >
                        @error('license_number')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @else
                            <div class="form-text">Required format: A01-00-123456.</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="password" class="form-label">Password</label>
                        <div class="driver-password-field">
                            <input
                                type="password"
                                name="password"
                                id="password"
                                class="form-control @error('password') is-invalid @enderror"
                                minlength="12"
                                autocomplete="new-password"
                                required
                            >
                            <button
                                type="button"
                                class="btn driver-password-toggle"
                                data-password-toggle="password"
                                aria-label="Show password"
                                aria-controls="password"
                            >
                                <span class="icon-hidden" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M9.88 9.88A3 3 0 0 0 14.12 14.12"></path>
                                        <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.5 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"></path>
                                        <path d="M6.61 6.61A13.53 13.53 0 0 0 2 12s3.5 7 10 7a10.76 10.76 0 0 0 5.39-1.61"></path>
                                        <path d="m2 2 20 20"></path>
                                    </svg>
                                </span>
                                <span class="icon-visible" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </span>
                            </button>
                        </div>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Use 12+ characters with uppercase, lowercase, a number, and a symbol.</div>
                    </div>

                    <div class="col-md-6">
                        <label for="password_confirmation" class="form-label">Confirm Password</label>
                        <div class="driver-password-field">
                            <input
                                type="password"
                                name="password_confirmation"
                                id="password_confirmation"
                                class="form-control"
                                minlength="12"
                                autocomplete="new-password"
                                required
                            >
                            <button
                                type="button"
                                class="btn driver-password-toggle"
                                data-password-toggle="password_confirmation"
                                aria-label="Show password confirmation"
                                aria-controls="password_confirmation"
                            >
                                <span class="icon-hidden" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M9.88 9.88A3 3 0 0 0 14.12 14.12"></path>
                                        <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.5 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"></path>
                                        <path d="M6.61 6.61A13.53 13.53 0 0 0 2 12s3.5 7 10 7a10.76 10.76 0 0 0 5.39-1.61"></path>
                                        <path d="m2 2 20 20"></path>
                                    </svg>
                                </span>
                                <span class="icon-visible" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </span>
                            </button>
                        </div>
                    </div>

                    <div class="col-12"><div class="driver-form-section-title">Assignment and Status</div><div class="driver-form-section-rule"></div></div>

                    <div class="col-md-6">
                        <label for="bus_id" class="form-label">Assigned Bus</label>
                        <select
                            name="bus_id"
                            id="bus_id"
                            class="form-select @error('bus_id') is-invalid @enderror"
                        >
                            <option value="">No Bus Assigned Yet</option>
                            @foreach ($buses as $bus)
                                <option value="{{ $bus->id }}" {{ old('bus_id') == $bus->id ? 'selected' : '' }}>
                                    {{ $bus->bus_name }}
                                    @if ($bus->route)
                                        — Route: {{ $bus->route->route_name }}
                                    @else
                                        — No Route
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        @error('bus_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @else
                            <div class="form-text text-secondary">
                                <span aria-hidden="true">Info:</span>
                                You can create the driver now and <span class="fw-semibold">assign a bus later</span>.
                                A driver needs an assigned bus <span class="fw-semibold">before starting trips</span>.
                            </div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="is_active" class="form-label">Account Status</label>
                        <select
                            name="is_active"
                            id="is_active"
                            class="form-select @error('is_active') is-invalid @enderror"
                            required
                        >
                            <option value="1" {{ old('is_active', '1') == '1' ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ old('is_active') == '0' ? 'selected' : '' }}>Inactive</option>
                        </select>
                        @error('is_active')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12"><div class="driver-form-section-title">Administrative Notes</div><div class="driver-form-section-rule"></div></div>

                    <div class="col-12">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea
                            name="notes"
                            id="notes"
                            rows="4"
                            class="form-control @error('notes') is-invalid @enderror"
                            placeholder="Optional notes"
                        >{{ old('notes') }}</textarea>
                        @error('notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="driver-form-actions mt-4">
                    <button type="submit" class="btn btn-success" data-submitting-text="Saving...">Save Driver</button>
                    <a href="{{ route('admin.drivers.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

@include('partials.admin-driver-form-behavior')
@endsection
