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
            <div class="col-lg-7 col-md-9">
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

                        <form method="POST" action="{{ route('parent.registration.update') }}" enctype="multipart/form-data" data-submit-guard="true">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label for="barangay_id" class="form-label">Barangay</label>
                                <select name="barangay_id" id="barangay_id" class="form-select" required>
                                    @foreach ($barangays as $barangay)
                                        <option value="{{ $barangay->id }}" {{ old('barangay_id', $parent->barangay_id) == $barangay->id ? 'selected' : '' }}>
                                            {{ $barangay->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="full_name" class="form-label">Full Name</label>
                                <input
                                    type="text"
                                    name="full_name"
                                    id="full_name"
                                    class="form-control"
                                    value="{{ old('full_name', $parent->full_name) }}"
                                    required
                                >
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <input
                                    type="email"
                                    name="email"
                                    id="email"
                                    class="form-control"
                                    value="{{ old('email', $parent->email) }}"
                                    required
                                >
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
                                    maxlength="11"
                                    inputmode="numeric"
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
                                    placeholder="20XXXXXXX"
                                    pattern="20[0-9]{7,8}"
                                    minlength="9"
                                    maxlength="10"
                                    inputmode="numeric"
                                    required
                                >
                                <div class="form-text">Must start with 20 and contain 9 or 10 digits.</div>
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
                                        <a href="{{ route('files.parent-proof', $parent->id) }}?v={{ urlencode($parent->updated_at) }}" target="_blank" class="btn btn-outline-success btn-sm">
                                            View Current File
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
                                    @if (! $parent->proof_document) required @endif
                                >
                                <div class="form-text fs-6 lh-base">
                                    Upload the child's <strong>Student ID</strong> or cropped <strong>COR Student General Information/header section</strong>. <strong>Crop or cover grades, subjects, units, schedules, payment details, and other unnecessary information.</strong> Upload only when replacing the current file. Allowed: JPG, JPEG, PNG, PDF. Maximum: 5MB.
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
    @include('partials.toast-notifications')
    @include('partials.fcm-init')
</body>
</html>
