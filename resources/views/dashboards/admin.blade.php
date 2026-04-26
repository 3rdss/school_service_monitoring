@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                <div>
                    <h1 class="mb-2">Barangay Admin Dashboard</h1>
                    <p class="text-muted mb-0">
                        Welcome, {{ auth()->user()->name }}. Manage operational records for your barangay only.
                    </p>
                </div>

                <div>
                    <span class="badge bg-dark fs-6 px-3 py-2">
                        {{ auth()->user()->barangay?->barangay_name ?? 'Barangay Admin' }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="mb-3">
        <h2 class="h4 fw-bold mb-1">Approval and Account Management</h2>
        <p class="text-muted mb-0">Review and manage people records within your barangay.</p>
    </div>

    <div class="row g-4 mb-5">
        <div class="col-lg-4 col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <h3 class="h5 fw-bold mb-3">Student Management</h3>
                    <p class="text-muted flex-grow-1">
                        View, approve, and manage student registrations for your barangay.
                    </p>
                    <a href="{{ route('admin.students.index') }}" class="btn btn-primary">
                        Open Student Management
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <h3 class="h5 fw-bold mb-3">Parent Management</h3>
                    <p class="text-muted flex-grow-1">
                        View, approve, and manage parent registrations for your barangay.
                    </p>
                    <a href="{{ route('admin.parents.index') }}" class="btn btn-primary">
                        Open Parent Management
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <h3 class="h5 fw-bold mb-3">Driver Management</h3>
                    <p class="text-muted flex-grow-1">
                        Create, edit, delete, and restore driver accounts for your barangay.
                    </p>
                    <a href="{{ route('admin.drivers.index') }}" class="btn" style="background-color: #f59e0b; color: #ffffff;">
                        Go to Driver Management
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="mb-3">
        <h2 class="h4 fw-bold mb-1">Transport Structure Management</h2>
        <p class="text-muted mb-0">Manage buses, routes, schedules, and pickup points.</p>
    </div>

    <div class="row g-4 mb-5">
        <div class="col-lg-3 col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <h3 class="h5 fw-bold mb-3">Bus Management</h3>
                    <p class="text-muted flex-grow-1">
                        Maintain bus records, route assignments, and statuses.
                    </p>
                    <a href="{{ route('admin.buses.index') }}" class="btn btn-success">
                        Open Bus Management
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <h3 class="h5 fw-bold mb-3">Route Management</h3>
                    <p class="text-muted flex-grow-1">
                        Maintain route records for your barangay.
                    </p>
                    <a href="{{ route('admin.routes.index') }}" class="btn btn-success">
                        Open Route Management
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <h3 class="h5 fw-bold mb-3">Schedule Management</h3>
                    <p class="text-muted flex-grow-1">
                        Maintain route schedules and active operating days.
                    </p>
                    <a href="{{ route('admin.schedules.index') }}" class="btn btn-success">
                        Open Schedule Management
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <h3 class="h5 fw-bold mb-3">Pickup Point Management</h3>
                    <p class="text-muted flex-grow-1">
                        Maintain route-linked pickup points for your barangay.
                    </p>
                    <a href="{{ route('admin.pickup-points.index') }}" class="btn btn-success">
                        Open Pickup Points
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="mb-3">
        <h2 class="h4 fw-bold mb-1">Communication and Monitoring</h2>
        <p class="text-muted mb-0">Review announcements, audit records, analytics, and live monitoring for your barangay.</p>
    </div>

    <div class="row g-4">
        <div class="col-lg-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <h3 class="h5 fw-bold mb-3">Announcement Management</h3>
                    <p class="text-muted flex-grow-1">
                        Post and manage barangay announcements for operational users.
                    </p>
                    <a href="{{ route('admin.announcements.index') }}" class="btn btn-dark">
                        Open Announcements
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <h3 class="h5 fw-bold mb-3">Audit Logs</h3>
                    <p class="text-muted flex-grow-1">
                        Review logged operational source records for your barangay.
                    </p>
                    <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-dark">
                        Open Audit Logs
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <h3 class="h5 fw-bold mb-3">Trip History</h3>
                    <p class="text-muted flex-grow-1">
                        Review detailed records of completed trips and student boarding logs.
                    </p>
                    <a href="{{ route('admin.trip-history.index') }}" class="btn btn-dark">
                        Open Trip History
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <h3 class="h5 fw-bold mb-3">Analytics</h3>
                    <p class="text-muted flex-grow-1">
                        View summary operational counts and recent audit activity for your barangay.
                    </p>
                    <a href="{{ route('admin.analytics.index') }}" class="btn btn-dark">
                        Open Analytics
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <h3 class="h5 fw-bold mb-3">Overspeed Monitoring</h3>
                    <p class="text-muted flex-grow-1">
                        Set the overspeed limit and review overspeed records for your barangay.
                    </p>
                    <a href="{{ route('admin.overspeed.index') }}" class="btn btn-dark">
                        Open Overspeed Monitoring
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <h3 class="h5 fw-bold mb-3">Live Monitoring</h3>
                    <p class="text-muted flex-grow-1">
                        View read-only live Firestore bus updates for your barangay.
                    </p>
                    <a href="{{ route('admin.live-monitoring.index') }}" class="btn btn-dark">
                        Open Live Monitoring
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <h3 class="h5 fw-bold mb-3">Student Feedback</h3>
                    <p class="text-muted flex-grow-1">
                        Review submitted student feedback and reports for your barangay.
                    </p>
                    <a href="{{ route('admin.feedback.index') }}" class="btn btn-dark">
                        Open Student Feedback
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
