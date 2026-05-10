<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Management</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="{{ route('admin.dashboard') }}">School Service Monitoring</a>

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

        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <strong>Please fix the following errors:</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3">
                    <div>
                        <h1 class="h3 fw-bold mb-3">Student Management</h1>
                        <p class="text-muted mb-0">
                            Review and manage student registration requests in your barangay.
                        </p>
                    </div>
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary ms-md-auto">
                        Back to Dashboard
                    </a>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-4">Student Registration Requests</h2>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Contact Number</th>
                                <th style="min-width: 180px;">School Info</th>
                                <th style="min-width: 170px;">Student ID File</th>
                                <th>Status</th>
                                <th>Rejection Reason</th>
                                <th style="min-width: 260px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($students as $student)
                                <tr>
                                    <td>{{ $student->id }}</td>
                                    <td>{{ \Illuminate\Support\Str::title($student->full_name) }}</td>
                                    <td>{{ $student->email ?? 'N/A' }}</td>
                                    <td>{{ $student->contact_number ?? 'N/A' }}</td>
                                    <td>
                                        <div class="fw-semibold">ID: {{ $student->student_id_number }}</div>
                                        <div class="small text-muted">
                                            {{ $student->course ?? 'N/A' }}
                                            @if ($student->course || $student->year_level)
                                                &middot;
                                            @endif
                                            {{ $student->year_level ?? 'N/A' }}
                                        </div>
                                    </td>
                                    <td>
                                        @if ($student->student_id_photo)
                                            <div class="mb-1">
                                                <small class="text-muted d-block text-truncate" style="max-width: 150px;" title="{{ basename($student->student_id_photo) }}">
                                                    {{ basename($student->student_id_photo) }}
                                                </small>
                                            </div>
                                            <a href="{{ route('files.student-id', $student->id) }}?v={{ urlencode($student->updated_at) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                                                View File
                                            </a>
                                        @else
                                            <span class="text-muted">No file uploaded</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($student->status === 'approved')
                                            <span class="badge bg-success">Approved</span>
                                        @elseif ($student->status === 'rejected')
                                            <span class="badge bg-danger">Rejected</span>
                                        @else
                                            <span class="badge bg-warning text-dark">Pending</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $student->rejection_reason ?? 'N/A' }}
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column gap-2">
                                            @if ($student->status !== 'approved')
                                                <form method="POST" action="{{ route('admin.students.approve', $student->id) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-primary btn-sm w-100">
                                                        Approve
                                                    </button>
                                                </form>
                                            @endif

                                            @if ($student->status !== 'rejected')
                                                <button
                                                    class="btn btn-danger btn-sm w-100"
                                                    type="button"
                                                    data-bs-toggle="collapse"
                                                    data-bs-target="#rejectStudent{{ $student->id }}"
                                                    aria-expanded="false"
                                                    aria-controls="rejectStudent{{ $student->id }}"
                                                >
                                                    Reject
                                                </button>

                                                <div class="collapse mt-2" id="rejectStudent{{ $student->id }}">
                                                    <form method="POST" action="{{ route('admin.students.reject', $student->id) }}">
                                                        @csrf
                                                        <div class="mb-2">
                                                            <textarea
                                                                name="rejection_reason"
                                                                class="form-control form-control-sm"
                                                                rows="2"
                                                                placeholder="Enter rejection reason"
                                                                required
                                                            ></textarea>
                                                        </div>
                                                        <button type="submit" class="btn btn-danger btn-sm w-100">
                                                            Confirm Reject
                                                        </button>
                                                    </form>
                                                </div>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center">No students found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 d-flex gap-2">
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
                        Back to Dashboard
                    </a>
                    <a href="{{ route('admin.trip-history.index') }}" class="btn btn-outline-primary">
                        View Trip History
                    </a>
                </div>
            </div>
        </div>

    </div>

</body>
</html>
