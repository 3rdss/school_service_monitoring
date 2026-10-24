@extends('layouts.app')

@section('content')
@include('partials.admin-driver-management-styles')

<div class="driver-management driver-management-form-wide container py-4 py-lg-5">
    <div class="driver-management-header card mb-4">
        <div class="card-body p-4">
            <div class="d-flex align-items-start gap-3">
                <div class="driver-management-icon" aria-hidden="true">@include('partials.admin-dashboard-icon', ['name' => 'driver'])</div>
                <div><div class="text-uppercase small fw-bold text-success mb-1">Driver Record</div><h1 class="h3 fw-bold mb-2">Edit Driver</h1><p class="text-muted mb-0">Update {{ $driver->full_name }}’s account, credentials, assignment, or availability.</p></div>
            </div>
        </div>
    </div>

    <div class="driver-management-panel card">
        <div class="card-body p-4">
            <form action="{{ route('admin.drivers.update', $driver) }}" method="POST" enctype="multipart/form-data" data-submit-guard="true" data-registration-form novalidate>
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-12"><div class="driver-form-section-title">Account Information</div><div class="driver-form-section-rule"></div></div>
                    @if (! $driver->user?->personalName())
                        <div class="col-12"><div class="alert alert-info mb-0" role="status"><div class="fw-semibold">Existing Driver name</div><div>{{ $driver->full_name }}</div><div class="small mt-1">Enter the name in the separate fields below. The existing name was not split automatically.</div></div></div>
                    @endif

                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="first_name" class="form-label">First Name</label>
                        <input type="text" name="first_name" id="first_name" class="form-control @error('first_name') is-invalid @enderror" value="{{ old('first_name', $driver->user?->first_name) }}" autocomplete="given-name" aria-describedby="first_name_error" required>
                        @error('first_name')<div id="first_name_error" class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-md-6 col-xl-3">
                        <label for="middle_name" class="form-label">Middle Name <span class="text-muted">(Optional)</span></label>
                        <input type="text" name="middle_name" id="middle_name" class="form-control @error('middle_name') is-invalid @enderror" value="{{ old('middle_name', $driver->user?->middle_name) }}" autocomplete="additional-name" aria-describedby="middle_name_help middle_name_error">
                        @error('middle_name')<div id="middle_name_error" class="invalid-feedback">{{ $message }}</div>@enderror
                        <div id="middle_name_help" class="form-text">Full middle name or initial, for example C.</div>
                    </div>

                    <div class="col-12 col-md-8 col-xl-3">
                        <label for="last_name" class="form-label">Last Name</label>
                        <input type="text" name="last_name" id="last_name" class="form-control @error('last_name') is-invalid @enderror" value="{{ old('last_name', $driver->user?->last_name) }}" autocomplete="family-name" aria-describedby="last_name_error" required>
                        @error('last_name')<div id="last_name_error" class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-md-4 col-xl-2">
                        <label for="suffix" class="form-label">Suffix <span class="text-muted">(Optional)</span></label>
                        <input type="text" name="suffix" id="suffix" class="form-control @error('suffix') is-invalid @enderror" value="{{ old('suffix', $driver->user?->suffix) }}" placeholder="Jr., Sr., II, III" autocomplete="honorific-suffix" aria-describedby="suffix_error">
                        @error('suffix')<div id="suffix_error" class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label for="email" class="form-label">Email</label>
                        <input
                            type="email"
                            name="email"
                            id="email"
                            class="form-control @error('email') is-invalid @enderror"
                            value="{{ old('email', $driver->email) }}"
                            data-email-availability-scope="driver"
                            data-current-email="{{ $driver->email }}"
                            placeholder="Example: juan@example.com"
                            required
                        >
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12"><div class="driver-form-section-title">Driver Credentials</div><div class="driver-form-section-rule"></div></div>

                    <div class="col-12">
                        <label for="contact_number" class="form-label">Contact Number</label>
                        <input
                            type="text"
                            name="contact_number"
                            id="contact_number"
                            class="form-control @error('contact_number') is-invalid @enderror"
                            value="{{ old('contact_number', $driver->contact_number) }}"
                            placeholder="Example: 09XXXXXXXXX"
                            inputmode="tel"
                            maxlength="20"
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
                            value="{{ old('license_number', $driver->license_number) }}"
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
                        <label for="license_expiry_date" class="form-label">License Expiry Date</label>
                        @if ($driver->hasExpiredLicense())
                            <div class="alert alert-danger py-2 px-3 small mb-2" role="alert" data-license-expired-notice>The recorded license expired on {{ $driver->license_expiry_date->format('M d, Y') }}. Upload the renewed license and update this date.</div>
                        @endif
                        <input
                            type="date"
                            name="license_expiry_date"
                            id="license_expiry_date"
                            class="form-control @error('license_expiry_date') is-invalid @enderror"
                            value="{{ old('license_expiry_date', $driver->license_expiry_date?->format('Y-m-d')) }}"
                            data-license-expiry
                            data-stored-expiry="{{ $driver->license_expiry_date?->format('Y-m-d') }}"
                            data-today="{{ now()->toDateString() }}"
                        >
                        @error('license_expiry_date')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @else
                            <div class="form-text">{{ $driver->license_expiry_date ? 'A new or changed date must not be expired.' : 'Not recorded yet. Add it when the license is next updated; it must not be expired.' }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="license_document" class="form-label">Driver License Document</label>
                        @if ($driver->license_document)
                            <div class="mb-2"><a href="{{ route('files.driver-license', $driver) }}?v={{ urlencode($driver->updated_at) }}" target="_blank" rel="noopener" class="btn btn-outline-success btn-sm"><svg class="driver-inline-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h9l3 3v15H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/></svg>View License</a></div>
                        @endif
                        <input type="file" name="license_document" id="license_document" class="form-control @error('license_document') is-invalid @enderror" accept=".jpg,.jpeg,.png,.pdf" data-private-file-preview data-private-file-label="Driver License replacement" data-private-file-theme="success">
                        @error('license_document')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @else
                            <div class="form-text">{{ $driver->license_document ? 'Upload only to replace the current private file.' : 'No license document is stored yet. Upload a clear image or PDF when available.' }} Allowed: <strong>JPG, JPEG, PNG, or PDF</strong> · Maximum: <strong>10MB</strong>.</div>
                        @enderror
                        @include('partials.driver-license-ocr')
                    </div>

                    <div class="col-md-6">
                        <label for="address" class="form-label">Address</label>
                        <input type="text" name="address" id="address" class="form-control @error('address') is-invalid @enderror" value="{{ old('address', $driver->address) }}" maxlength="255" autocomplete="street-address" placeholder="House No., Street, Barangay, City/Municipality, Province">
                        @error('address')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @else
                            <div class="form-text">{{ $driver->address ? "Use the address printed on the Driver's license." : 'Not recorded yet. Add it from the Driver license when available.' }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="password" class="form-label">Reset Password (Optional)</label>
                        <div class="driver-password-field">
                            <input
                                type="password"
                                name="password"
                                id="password"
                                class="form-control @error('password') is-invalid @enderror"
                                minlength="12"
                                autocomplete="new-password"
                            >
                            <button
                                type="button"
                                class="btn driver-password-toggle"
                                data-password-toggle="password"
                                aria-label="Show reset password"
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
                        <div class="form-text">Leave blank to keep the current password. For a reset, use 12+ characters with uppercase, lowercase, a number, and a symbol.</div>
                    </div>

                    <div class="col-md-6">
                        <label for="password_confirmation" class="form-label">Confirm Reset Password</label>
                        <div class="driver-password-field">
                            <input
                                type="password"
                                name="password_confirmation"
                                id="password_confirmation"
                                class="form-control"
                                minlength="12"
                                autocomplete="new-password"
                            >
                            <button
                                type="button"
                                class="btn driver-password-toggle"
                                data-password-toggle="password_confirmation"
                                aria-label="Show reset password confirmation"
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
                            @if ($buses->isEmpty())
                                <option value="" disabled>No buses are available for this Company</option>
                            @endif
                            @foreach ($buses as $bus)
                                @php($busTakenBy = $bus->driver && $bus->driver->id !== $driver->id ? $bus->driver : null)
                                <option value="{{ $bus->id }}" {{ old('bus_id', $driver->bus_id) == $bus->id && !$busTakenBy ? 'selected' : '' }} @disabled($busTakenBy)>
                                    {{ $bus->bus_name }} ({{ $bus->plate_number }})
                                    @if ($bus->route)
                                        — Route: {{ $bus->route->route_name }}
                                    @else
                                        — No Route
                                    @endif
                                    @if ($busTakenBy)
                                        — Assigned to {{ $busTakenBy->full_name }}
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        @error('bus_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @else
                            <div class="form-text">Buses that already have another Driver are greyed out.</div>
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
                            <option value="1" {{ old('is_active', $driver->is_active ? '1' : '0') == '1' ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ old('is_active', $driver->is_active ? '1' : '0') == '0' ? 'selected' : '' }}>Deactivated</option>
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
                        >{{ old('notes', $driver->notes) }}</textarea>
                        @error('notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="driver-form-actions mt-4">
                    <button type="submit" class="btn btn-success" data-submitting-text="Saving Changes...">Save Driver Changes</button>
                    <a href="{{ route('admin.drivers.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

@include('partials.admin-driver-form-behavior')
@include('partials.registration-client-validation')
@endsection
