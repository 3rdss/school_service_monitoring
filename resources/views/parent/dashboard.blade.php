@extends('layouts.app')

@section('content')
<div class="container py-5">
    @if (!$parent)
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h1 class="h3 fw-bold mb-3">Parent Dashboard</h1>
                <div class="alert alert-warning mb-0">
                    No parent registration record was found for this account.
                </div>
            </div>
        </div>
    @elseif ($parent->status === 'pending')
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h1 class="h3 fw-bold mb-3">Parent Dashboard</h1>

                <p><strong>Full Name:</strong> {{ $parent->full_name }}</p>
                <p><strong>Email:</strong> {{ $parent->email }}</p>
                <p><strong>Student ID Number:</strong> {{ $parent->student_id_number }}</p>
                <p><strong>Status:</strong> <span class="badge bg-warning text-dark">Pending</span></p>

                <div class="alert alert-warning mb-4">
                    Your registration is currently pending approval. You cannot use parent features yet.
                </div>

                <a href="{{ route('parent.registration.edit') }}" class="btn btn-primary">
                    Edit Registration
                </a>
            </div>
        </div>
    @elseif ($parent->status === 'rejected')
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h1 class="h3 fw-bold mb-3">Parent Dashboard</h1>

                <p><strong>Full Name:</strong> {{ $parent->full_name }}</p>
                <p><strong>Email:</strong> {{ $parent->email }}</p>
                <p><strong>Student ID Number:</strong> {{ $parent->student_id_number }}</p>
                <p><strong>Status:</strong> <span class="badge bg-danger">Rejected</span></p>

                <div class="alert alert-danger mb-4">
                    <strong>Your registration was rejected.</strong><br>
                    Reason: {{ $parent->rejection_reason ?? 'No reason provided.' }}
                </div>

                <a href="{{ route('parent.registration.edit') }}" class="btn btn-primary">
                    Edit Registration
                </a>
            </div>
        </div>
    @else
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <h1 class="h3 fw-bold mb-1">Welcome, {{ $parent->full_name }}</h1>
                <p class="text-muted mb-0">
                    Parent read-only dashboard
                </p>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3">Barangay Announcements</h2>

                @if ($announcements->isEmpty())
                    <div class="text-muted">No announcements available right now.</div>
                @else
                    <div class="d-grid gap-3">
                        @foreach ($announcements as $announcement)
                            <div class="border rounded p-3 bg-white">
                                <h3 class="h6 fw-bold mb-1">{{ $announcement->title }}</h3>
                                <div class="text-muted small mb-2">
                                    {{ optional($announcement->published_at)->format('M d, Y h:i A') ?? '—' }}
                                </div>
                                <p class="mb-0">{{ $announcement->message }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection