<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay Admin Dashboard</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#">School Service Monitoring</a>

            <div class="ms-auto d-flex align-items-center gap-2">
                <span class="text-white small">{{ $user->name }}</span>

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
            <div class="col-lg-10">

                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-body p-4">
                        <h1 class="h3 fw-bold mb-2">Barangay Admin Dashboard</h1>
                        <p class="text-muted mb-0">
                            Welcome, {{ $user->name }}. Manage students and parents in your barangay.
                        </p>
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="card shadow-sm border-0 h-100">
                            <div class="card-body p-4">
                                <h2 class="h5 fw-bold mb-3">Student Management</h2>
                                <p class="text-muted">
                                    View, approve, and reject student registrations for your barangay.
                                </p>
                                <a href="{{ route('admin.students.index') }}" class="btn btn-primary">
                                    Go to Student Management
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card shadow-sm border-0 h-100">
                            <div class="card-body p-4">
                                <h2 class="h5 fw-bold mb-3">Parent Management</h2>
                                <p class="text-muted">
                                    View, approve, and reject parent registrations for your barangay.
                                </p>
                                <a href="{{ route('admin.parents.index') }}" class="btn btn-success">
                                    Go to Parent Management
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <a href="{{ url('/') }}" class="btn btn-outline-secondary">
                        Back to Home
                    </a>
                </div>

            </div>
        </div>
    </div>

</body>
</html>