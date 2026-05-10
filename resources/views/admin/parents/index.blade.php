<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parent Management</title>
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
                        <h1 class="h3 fw-bold mb-3">Parent Management</h1>
                        <p class="text-muted mb-0">
                            Review parent registration requests in your barangay.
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
                <h2 class="h5 fw-bold mb-4">List of Parents</h2>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Contact Number</th>
                                <th>Student ID Number</th>
                                <th>Relationship</th>
                                <th>Proof File</th>
                                <th>Status</th>
                                <th>Rejection Reason</th>
                                <th style="min-width: 260px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($parents as $parent)
                                <tr>
                                    <td>{{ $parent->id }}</td>
                                    <td>{{ $parent->full_name }}</td>
                                    <td>{{ $parent->email ?? 'N/A' }}</td>
                                    <td>{{ $parent->contact_number ?? 'N/A' }}</td>
                                    <td>{{ $parent->student_id_number }}</td>
                                    <td>{{ $parent->relationship ?? 'N/A' }}</td>
                                    <td>
                                        @if ($parent->proof_document)
                                            <div class="mb-1">
                                                <small class="text-muted d-block">{{ basename($parent->proof_document) }}</small>
                                            </div>
                                            <a href="{{ route('files.parent-proof', $parent->id) }}?v={{ urlencode($parent->updated_at) }}" target="_blank" class="btn btn-outline-success btn-sm">
                                                View File
                                            </a>
                                        @else
                                            <span class="text-muted">No file uploaded</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($parent->status === 'approved')
                                            <span class="badge bg-success">Approved</span>
                                        @elseif ($parent->status === 'rejected')
                                            <span class="badge bg-danger">Rejected</span>
                                        @else
                                            <span class="badge bg-warning text-dark">Pending</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $parent->rejection_reason ?? 'N/A' }}
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column gap-2">
                                            @if ($parent->status !== 'approved')
                                                <form method="POST" action="{{ route('admin.parents.approve', $parent->id) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-success btn-sm w-100">
                                                        Approve
                                                    </button>
                                                </form>
                                            @endif

                                            @if ($parent->status !== 'rejected')
                                                <button
                                                    class="btn btn-danger btn-sm w-100"
                                                    type="button"
                                                    data-bs-toggle="collapse"
                                                    data-bs-target="#rejectParent{{ $parent->id }}"
                                                    aria-expanded="false"
                                                    aria-controls="rejectParent{{ $parent->id }}"
                                                >
                                                    Reject
                                                </button>

                                                <div class="collapse mt-2" id="rejectParent{{ $parent->id }}">
                                                    <form method="POST" action="{{ route('admin.parents.reject', $parent->id) }}">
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
                                    <td colspan="10" class="text-center">No parents found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
                        Back to Dashboard
                    </a>
                </div>
            </div>
        </div>

    </div>

</body>
</html>
