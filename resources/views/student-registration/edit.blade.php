<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Student Registration</title>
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
                            <h1 class="h2 fw-bold mb-2">Edit Student Registration</h1>
                            <p class="text-muted mb-0">Update your registration details below.</p>
                        </div>

                        @if ($student->rejection_reason)
                            <div class="alert alert-danger">
                                <strong>Previous Rejection Reason:</strong><br>
                                {{ $student->rejection_reason }}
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

                        <form method="POST" action="{{ route('student.registration.update') }}" enctype="multipart/form-data" data-submit-guard="true">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label for="barangay_id" class="form-label">Barangay</label>
                                <select name="barangay_id" id="barangay_id" class="form-select" required>
                                    @foreach ($barangays as $barangay)
                                        <option value="{{ $barangay->id }}" {{ old('barangay_id', $student->barangay_id) == $barangay->id ? 'selected' : '' }}>
                                            {{ $barangay->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="full_name" class="form-label">Full Name</label>
                                <input type="text" name="full_name" id="full_name" class="form-control" value="{{ old('full_name', $student->full_name) }}" required>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" name="email" id="email" class="form-control" value="{{ old('email', $student->email) }}" required>
                            </div>

                            <div class="mb-3">
                                <label for="contact_number" class="form-label">Contact Number</label>
                                <input type="text" name="contact_number" id="contact_number" class="form-control" value="{{ old('contact_number', $student->contact_number) }}" placeholder="09XXXXXXXXX" pattern="09[0-9]{9}" maxlength="11" inputmode="numeric" required>
                                <div class="form-text">Must start with 09 and be exactly 11 digits.</div>
                            </div>

                            <div class="mb-3">
                                <label for="student_id_number" class="form-label">Student ID Number</label>
                                <input type="text" name="student_id_number" id="student_id_number" class="form-control" value="{{ old('student_id_number', $student->student_id_number) }}" placeholder="20XXXXXXX" pattern="20[0-9]{7,8}" minlength="9" maxlength="10" inputmode="numeric" required>
                                <div class="form-text">Must start with 20 and contain 9 or 10 digits.</div>
                            </div>

                            <div class="mb-3">
                                <label for="course" class="form-label">Course</label>
                                <input type="text" name="course" id="course" class="form-control" value="{{ old('course', $student->course) }}" required>
                            </div>

                            <div class="mb-3">
                                <label for="year_level" class="form-label">Year Level</label>
                                <select name="year_level" id="year_level" class="form-select" required>
                                    <option value="">-- Select Year Level --</option>
                                    @foreach (['1st Year', '2nd Year', '3rd Year', '4th Year', '5th Year'] as $yearLevel)
                                        <option value="{{ $yearLevel }}" {{ old('year_level', $student->year_level) === $yearLevel ? 'selected' : '' }}>
                                            {{ $yearLevel }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-2">
                                <label class="form-label">Current School Proof File</label>
                                <div>
                                    @if ($student->student_id_photo)
                                        <a href="{{ route('files.student-id', $student->id) }}?v={{ urlencode($student->updated_at) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                                            View Current File
                                        </a>
                                        <div class="mt-1">
                                            <small class="text-muted">{{ basename($student->student_id_photo) }}</small>
                                        </div>
                                    @else
                                        <span class="text-muted">No file uploaded</span>
                                    @endif
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="student_id_photo" class="form-label">
                                    {{ $student->student_id_photo ? 'Replace School Proof File (Optional)' : 'Student ID or Cropped COR' }}
                                </label>
                                <input type="file" name="student_id_photo" id="student_id_photo" class="form-control" accept=".jpg,.jpeg,.png,.pdf" @if (! $student->student_id_photo) required @endif>
                                <div class="form-text">
                                    Upload a new file only to replace the current one. Use the <strong>Student ID side showing your full name and Student ID number</strong>, or only the <strong>Student General Information/header section of your COR</strong>. <strong>Crop or cover grades, subjects, units, schedules, payment details, and other unnecessary information.</strong> Required if no current file exists. Allowed: <strong>JPG, JPEG, PNG, PDF</strong>. Maximum: <strong>5MB</strong>.
                                </div>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    Save Changes
                                </button>

                                <a href="{{ route('student.dashboard') }}" class="btn btn-outline-secondary">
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
