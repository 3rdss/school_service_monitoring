@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h1 class="mb-3">Barangay Admin Dashboard</h1>
            <p class="text-muted mb-0">
                Welcome, {{ auth()->user()->name }}. Manage students, parents, and drivers in your barangay.
            </p>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4 col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h3 class="h4 mb-3">Student Management</h3>
                    <p class="text-muted">
                        View, approve, and reject student registrations for your barangay.
                    </p>
                    <a href="{{ route('admin.students.index') }}" class="btn btn-primary">
                        Go to Student Management
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h3 class="h4 mb-3">Parent Management</h3>
                    <p class="text-muted">
                        View, approve, and reject parent registrations for your barangay.
                    </p>
                    <a href="{{ route('admin.parents.index') }}" class="btn btn-success">
                        Go to Parent Management
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h3 class="h4 mb-3">Driver Management</h3>
                    <p class="text-muted">
                        Create, edit, delete, and restore driver accounts for your barangay.
                    </p>
                    <a href="{{ route('admin.drivers.index') }}" class="btn" style="background-color: #f59e0b; color: #ffffff;">
                        Go to Driver Management
                    </a>
                </div>
            </div>
        </div>
    
        <div class="col-lg-4 col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h3 class="h4 mb-3">Bus Management</h3>
                    <p class="text-muted">
                        Create, edit, delete, restore, and manage bus records for your barangay.
                    </p>
                    <a href="{{ route('admin.buses.index') }}" class="btn btn-success">
                        Go to Bus Management
                    </a>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4 col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h3 class="h4 mb-3">Route Management</h3>
                    <p class="text-muted">
                        Create, edit, delete, restore, and manage route records for your barangay.
                    </p>
                    <a href="{{ route('admin.routes.index') }}" class="btn btn-success">
                        Go to Route Management
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h3 class="h4 mb-3">Schedule Management</h3>
                    <p class="text-muted">
                        Create, edit, delete, restore, and manage route schedules for your barangay.
                    </p>
                    <a href="{{ route('admin.schedules.index') }}" class="btn btn-success">
                        Go to Schedule Management
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h3 class="h4 mb-3">Pickup Point Management</h3>
                    <p class="text-muted">
                        Create, edit, delete, restore, and manage pickup points for your barangay routes.
                    </p>
                    <a href="{{ route('admin.pickup-points.index') }}" class="btn btn-success">
                        Go to Pickup Point Management
                    </a>
                </div>
            </div>
        </div>

         <div class="col-lg-4 col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h3 class="h4 mb-3">Manage Announcements</h3>
                    <p class="text-muted">
                        Create, edit, delete, restore, and manage announcements for your barangay.
                    </p>
                    <a href="{{ route('admin.announcements.index') }}" class="btn btn-success">
                        Go to Announcement Management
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
@endsection