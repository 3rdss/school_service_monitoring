<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="{{ route('student.dashboard') }}">School Service Monitoring</a>

            <div class="ms-auto d-flex gap-2">
                <a href="{{ route('profile.edit') }}" class="btn btn-outline-light btn-sm">Profile</a>

                <form method="POST" action="{{ route('logout') }}" class="mb-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm">Log Out</button>
                </form>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">

                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">

                        @if (session('success'))
                            <div class="alert alert-success">
                                {{ session('success') }}
                            </div>
                        @endif

                        <h1 class="h3 fw-bold mb-3">Student Dashboard</h1>

                        @if (!$student)
                            <div class="alert alert-warning mb-0">
                                No student registration record was found for this account.
                            </div>
                        @else
                            <p><strong>Full Name:</strong> {{ $student->full_name }}</p>
                            <p><strong>Student ID Number:</strong> {{ $student->student_id_number }}</p>
                            <p><strong>Email:</strong> {{ $student->email }}</p>
                            <p><strong>Contact Number:</strong> {{ $student->contact_number ?? 'N/A' }}</p>
                            <p><strong>Status:</strong>
                                @if ($student->status === 'approved')
                                    <span class="badge bg-success">Approved</span>
                                @elseif ($student->status === 'rejected')
                                    <span class="badge bg-danger">Rejected</span>
                                @else
                                    <span class="badge bg-warning text-dark">Pending</span>
                                @endif
                            </p>

                            <p><strong>Student ID File:</strong>
                                @if ($student->student_id_photo)
                                    <a href="{{ route('files.student-id', $student->id) }}?v={{ urlencode($student->updated_at) }}" target="_blank" class="btn btn-outline-primary btn-sm ms-2">
                                        View Current File
                                    </a>
                                @else
                                    <span class="text-muted">No file uploaded</span>
                                @endif
                            </p>

                            @if ($student->status === 'pending')
                                <div class="alert alert-warning mt-3">
                                    Your registration is currently pending approval. You cannot use student features yet.
                                </div>

                                <a href="{{ route('student.registration.edit') }}" class="btn btn-primary">
                                    Edit Registration
                                </a>
                            @elseif ($student->status === 'rejected')
                                <div class="alert alert-danger mt-3">
                                    <strong>Your registration was rejected.</strong><br>
                                    Reason: {{ $student->rejection_reason ?? 'No reason provided.' }}
                                </div>

                                <a href="{{ route('student.registration.edit') }}" class="btn btn-primary">
                                    Edit Registration
                                </a>
                            @elseif ($student->status === 'approved')
                                <div class="alert alert-success mt-3 mb-0">
                                    Your account is approved. Student features will be connected in the next steps.
                                </div>
                            @endif
                        @endif

                    </div>
                </div>

            </div>
        </div>
    </div>

</body>
</html>