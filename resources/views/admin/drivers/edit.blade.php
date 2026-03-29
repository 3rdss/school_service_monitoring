@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="mb-3">
        <h1 class="mb-1">Edit Driver</h1>
        <p class="text-muted mb-0">Update driver account details.</p>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('admin.drivers.update', $driver) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="full_name" class="form-label">Full Name</label>
                        <input
                            type="text"
                            name="full_name"
                            id="full_name"
                            class="form-control @error('full_name') is-invalid @enderror"
                            value="{{ old('full_name', $driver->full_name) }}"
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
                            value="{{ old('email', $driver->email) }}"
                            required
                        >
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="contact_number" class="form-label">Contact Number</label>
                        <input
                            type="text"
                            name="contact_number"
                            id="contact_number"
                            maxlength="11"
                            inputmode="numeric"
                            pattern="09[0-9]{9}"
                            class="form-control @error('contact_number') is-invalid @enderror"
                            value="{{ old('contact_number', $driver->contact_number) }}"
                            placeholder="09XXXXXXXXX"
                            required
                            oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11)"
                        >
                        @error('contact_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="text-muted">Must start with 09 and be exactly 11 digits.</small>
                    </div>

                    <div class="col-md-6">
                        <label for="license_number" class="form-label">License Number</label>
                        <input
                            type="text"
                            name="license_number"
                            id="license_number"
                            maxlength="13"
                            class="form-control @error('license_number') is-invalid @enderror"
                            value="{{ old('license_number', $driver->license_number) }}"
                            placeholder="A01-00-XXXXXX"
                            required
                            oninput="this.value = this.value.toUpperCase().replace(/[^A-Z0-9-]/g, '').slice(0, 13)"
                        >
                        @error('license_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="text-muted">Format: A01-00-XXXXXX</small>
                    </div>

                    <div class="col-md-6">
                        <label for="password" class="form-label">New Password</label>
                        <input
                            type="password"
                            name="password"
                            id="password"
                            class="form-control @error('password') is-invalid @enderror"
                        >
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="text-muted">Leave blank if you do not want to change the password.</small>
                    </div>

                    <div class="col-md-6">
                        <label for="password_confirmation" class="form-label">Confirm New Password</label>
                        <input
                            type="password"
                            name="password_confirmation"
                            id="password_confirmation"
                            class="form-control"
                        >
                    </div>

                    <div class="col-md-6">
                        <label for="is_active" class="form-label">Account Status</label>
                        <select
                            name="is_active"
                            id="is_active"
                            class="form-select @error('is_active') is-invalid @enderror"
                            required
                        >
                            <option value="1" {{ old('is_active', $driver->is_active ? '1' : '0') == '1' ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ old('is_active', $driver->is_active ? '1' : '0') == '0' ? 'selected' : '' }}>Inactive</option>
                        </select>
                        @error('is_active')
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
                        >{{ old('notes', $driver->notes) }}</textarea>
                        @error('notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn" style="background-color: #f59e0b; color: #ffffff;">
                        Update Driver
                    </button>
                    <a href="{{ route('admin.drivers.index') }}" class="btn btn-secondary">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection