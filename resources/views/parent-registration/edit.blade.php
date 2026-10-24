<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Parent Registration</title>
    @include('partials.brand-head')
    @vite('resources/js/app.js')
</head>
<body class="bg-light">

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-xl-10 col-lg-11">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-4">
                            <div class="mb-3">
                                @include('partials.brand-logo', ['size' => 80, 'class' => 'mx-auto'])
                            </div>
                            <h1 class="h2 fw-bold mb-2">Edit Parent Registration</h1>
                            <p class="text-muted mb-0">Update your registration details below.</p>
                        </div>

                        @if ($parent->rejection_reason)
                            <div class="alert alert-danger">
                                <strong>Previous Rejection Reason:</strong><br>
                                {{ $parent->rejection_reason }}
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger" role="alert">
                                @if ($errors->count() === 1)
                                    <div>{{ $errors->first() }}</div>
                                @else
                                    <ul class="mb-0">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endif

                        <form method="POST" action="{{ route('parent.registration.update') }}" enctype="multipart/form-data" data-submit-guard="true" data-registration-form novalidate>
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label for="barangay_id" class="form-label">Company</label>
                                <select name="barangay_id" id="barangay_id" class="form-select" required>
                                    @foreach ($barangays as $barangay)
                                        <option value="{{ $barangay->id }}" {{ old('barangay_id', $parent->barangay_id) == $barangay->id ? 'selected' : '' }}>
                                            {{ $barangay->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            @if (! $parent->user?->personalName())
                                <div class="alert alert-info" role="status">
                                    <div class="fw-semibold">Existing name on your registration</div>
                                    <div>{{ $parent->full_name }}</div>
                                    <div class="small mt-1">For accuracy, enter your name in the separate fields below. The existing name was not split automatically.</div>
                                </div>
                            @endif

                            <div class="row g-3 mb-3">
                                <div class="col-12 col-md-6 col-xl-4">
                                    <label for="first_name" class="form-label">First Name</label>
                                    <input type="text" name="first_name" id="first_name" class="form-control @error('first_name') is-invalid @enderror" value="{{ old('first_name', $parent->user?->first_name) }}" autocomplete="given-name" aria-describedby="first_name_error" required>
                                    @error('first_name')
                                        <div id="first_name_error" class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12 col-md-6 col-xl-3">
                                    <label for="middle_name" class="form-label">Middle Name <span class="text-muted">(Optional)</span></label>
                                    <input type="text" name="middle_name" id="middle_name" class="form-control @error('middle_name') is-invalid @enderror" value="{{ old('middle_name', $parent->user?->middle_name) }}" autocomplete="additional-name" aria-describedby="middle_name_help middle_name_error">
                                    @error('middle_name')
                                        <div id="middle_name_error" class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div id="middle_name_help" class="form-text">Full middle name or initial, for example C.</div>
                                </div>

                                <div class="col-12 col-md-8 col-xl-3">
                                    <label for="last_name" class="form-label">Last Name</label>
                                    <input type="text" name="last_name" id="last_name" class="form-control @error('last_name') is-invalid @enderror" value="{{ old('last_name', $parent->user?->last_name) }}" autocomplete="family-name" aria-describedby="last_name_error" required>
                                    @error('last_name')
                                        <div id="last_name_error" class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12 col-md-4 col-xl-2">
                                    <label for="suffix" class="form-label">Suffix <span class="text-muted">(Optional)</span></label>
                                    <input type="text" name="suffix" id="suffix" class="form-control @error('suffix') is-invalid @enderror" value="{{ old('suffix', $parent->user?->suffix) }}" placeholder="Jr., Sr., II, III" autocomplete="honorific-suffix" aria-describedby="suffix_error">
                                    @error('suffix')
                                        <div id="suffix_error" class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <input
                                    type="email"
                                    name="email"
                                    id="email"
                                    class="form-control @error('email') is-invalid @enderror"
                                    value="{{ old('email', $parent->email) }}"
                                    data-email-availability-scope="parent"
                                    data-current-email="{{ $parent->email }}"
                                    maxlength="255"
                                    autocomplete="email"
                                    aria-describedby="email_error"
                                    required
                                >
                                @error('email')
                                    <div id="email_error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="contact_number" class="form-label">Contact Number</label>
                                <input
                                    type="text"
                                    name="contact_number"
                                    id="contact_number"
                                    class="form-control"
                                    value="{{ old('contact_number', $parent->contact_number) }}"
                                    placeholder="09XXXXXXXXX"
                                    pattern="09[0-9]{9}"
                                    maxlength="20"
                                    inputmode="tel"
                                    required
                                >
                                <div class="form-text">Must start with 09 and be exactly 11 digits.</div>
                            </div>

                            <div class="mb-3">
                                <label for="student_id_number" class="form-label">Student ID Number</label>
                                <input
                                    type="text"
                                    name="student_id_number"
                                    id="student_id_number"
                                    class="form-control"
                                    value="{{ old('student_id_number', $parent->student_id_number) }}"
                                    placeholder="Example: 202312345 or HS-2026-001"
                                    pattern="(?=.*[0-9])[A-Za-z0-9\-]{4,30}"
                                    minlength="4"
                                    maxlength="30"
                                    autocapitalize="characters"
                                    required
                                >
                                <div class="form-text">Enter your child's Student ID Number exactly as registered (for example 202312345 or HS-2026-001).</div>
                            </div>

                            <div class="mb-3">
                                <label for="relationship" class="form-label">Relationship</label>
                                <input
                                    type="text"
                                    name="relationship"
                                    id="relationship"
                                    class="form-control"
                                    value="{{ old('relationship', $parent->relationship) }}"
                                    placeholder="Mother"
                                    required
                                >
                            </div>

                            <div class="mb-2">
                                <label class="form-label">Current Linked Student School Proof</label>
                                <div>
                                    @if ($parent->proof_document)
                                        <a href="{{ route('files.parent-proof', $parent->id) }}?v={{ urlencode($parent->updated_at) }}" target="_blank" rel="noopener" class="btn btn-outline-success btn-sm d-inline-flex align-items-center">
                                            <svg class="me-1" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h9l3 3v15H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/></svg>View Current School Proof
                                        </a>
                                        <div class="mt-1">
                                            <small class="text-muted">{{ basename($parent->proof_document) }}</small>
                                        </div>
                                    @else
                                        <span class="text-muted">No file uploaded</span>
                                    @endif
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="proof_document" class="form-label">
                                    {{ $parent->proof_document ? 'Replace Student ID/COR (Optional)' : "Child's Student ID or Cropped COR" }}
                                </label>
                                <input
                                    type="file"
                                    name="proof_document"
                                    id="proof_document"
                                    class="form-control"
                                    accept=".jpg,.jpeg,.png,.pdf"
                                    data-private-file-preview data-private-file-label="linked Student school proof replacement" data-private-file-theme="success"
                                    @if (! $parent->proof_document) required @endif
                                >
                                <div class="form-text fs-6 lh-base">
                                    Upload the child's <strong>Student ID</strong> or cropped <strong>COR Student General Information/header section</strong>. <strong>Crop or cover grades, subjects, units, schedules, payment details, and other unnecessary information.</strong> Upload only when replacing the current file. Allowed: JPG, JPEG, PNG, PDF. Maximum: 10MB.
                                </div>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-success btn-lg">
                                    Save Changes
                                </button>

                                <a href="{{ route('parent.dashboard') }}" class="btn btn-outline-secondary">
                                    Back to Dashboard
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('partials.submit-guard')
    @include('partials.registration-client-validation')
    @include('partials.toast-notifications')
    @include('partials.fcm-init')
</body>
</html>
