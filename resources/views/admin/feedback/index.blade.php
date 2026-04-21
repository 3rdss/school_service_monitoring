@extends('layouts.app')

@section('content')
<div class="container py-5">
    @if (session('success'))
        <div class="alert alert-success shadow-sm">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger shadow-sm">
            {{ session('error') }}
        </div>
    @endif

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                <div>
                    <h1 class="mb-2">Student Feedback Reports</h1>
                    <p class="text-muted mb-0">
                        Review submitted student feedback for your barangay only.
                    </p>
                </div>

                <div>
                    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">
                        Back to Admin Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-4">
            <form method="GET" action="{{ route('admin.feedback.index') }}" class="row g-3">
                <div class="col-md-3">
                    <label for="category" class="form-label">Category</label>
                    <select name="category" id="category" class="form-select">
                        <option value="">All Categories</option>
                        <option value="bus_delay" {{ request('category') === 'bus_delay' ? 'selected' : '' }}>Bus Delay</option>
                        <option value="driver_behavior" {{ request('category') === 'driver_behavior' ? 'selected' : '' }}>Driver Behavior</option>
                        <option value="safety_concern" {{ request('category') === 'safety_concern' ? 'selected' : '' }}>Safety Concern</option>
                        <option value="service_suggestion" {{ request('category') === 'service_suggestion' ? 'selected' : '' }}>Service Suggestion</option>
                        <option value="other" {{ request('category') === 'other' ? 'selected' : '' }}>Other</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="status" class="form-label">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="submitted" {{ request('status') === 'submitted' ? 'selected' : '' }}>Submitted</option>
                        <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                        <option value="resolved" {{ request('status') === 'resolved' ? 'selected' : '' }}>Resolved</option>
                        <option value="dismissed" {{ request('status') === 'dismissed' ? 'selected' : '' }}>Dismissed</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label for="search" class="form-label">Search</label>
                    <input
                        type="text"
                        name="search"
                        id="search"
                        class="form-control"
                        value="{{ request('search') }}"
                        placeholder="Search subject or message"
                    >
                </div>

                <div class="col-md-2 d-flex align-items-end">
                    <div class="d-grid gap-2 w-100">
                        <button type="submit" class="btn btn-primary">Apply Filters</button>
                        <a href="{{ route('admin.feedback.index') }}" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white">
            <strong>Active Feedback</strong>
        </div>
        <div class="card-body p-4">
            @if ($feedbacks->isEmpty())
                <div class="text-muted">No active student feedback submissions found.</div>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Student</th>
                                <th>Student ID Number</th>
                                <th>Category</th>
                                <th>Subject</th>
                                <th>Message</th>
                                <th style="width: 220px;">Status</th>
                                <th>Submitted At</th>
                                <th style="width: 140px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($feedbacks as $feedback)
                                <tr>
                                    <td>{{ $feedback->id }}</td>
                                    <td>{{ $feedback->student?->full_name ?? '—' }}</td>
                                    <td>{{ $feedback->student?->student_id_number ?? '—' }}</td>
                                    <td>{{ ucwords(str_replace('_', ' ', $feedback->category)) }}</td>
                                    <td>{{ $feedback->subject }}</td>
                                    <td style="min-width: 260px;">{{ $feedback->message }}</td>
                                    <td>
                                        @php
                                            $statusBadgeClass = match ($feedback->status) {
                                                'in_progress' => 'bg-primary',
                                                'resolved' => 'bg-success',
                                                'dismissed' => 'bg-danger',
                                                default => 'bg-secondary',
                                            };
                                        @endphp

                                        <div class="d-grid gap-2">
                                            <span class="badge {{ $statusBadgeClass }} align-self-start">
                                                {{ ucwords(str_replace('_', ' ', $feedback->status)) }}
                                            </span>

                                            <form action="{{ route('admin.feedback.updateStatus', $feedback->id) }}" method="POST">
                                                @csrf
                                                @method('PUT')

                                                <div class="input-group input-group-sm">
                                                    <select name="status" class="form-select" required>
                                                        <option value="submitted" {{ $feedback->status === 'submitted' ? 'selected' : '' }}>Submitted</option>
                                                        <option value="in_progress" {{ $feedback->status === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                                                        <option value="resolved" {{ $feedback->status === 'resolved' ? 'selected' : '' }}>Resolved</option>
                                                        <option value="dismissed" {{ $feedback->status === 'dismissed' ? 'selected' : '' }}>Dismissed</option>
                                                    </select>
                                                    <button type="submit" class="btn btn-outline-primary">Update</button>
                                                </div>
                                            </form>
                                        </div>
                                    </td>
                                    <td>{{ optional($feedback->submitted_at)->format('Y-m-d h:i A') ?? '—' }}</td>
                                    <td>
                                        <form action="{{ route('admin.feedback.delete', $feedback->id) }}" method="POST" onsubmit="return confirm('Move this feedback to trash?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-warning w-100">
                                                Soft Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white">
            <strong>Deleted Feedback (Trash)</strong>
        </div>
        <div class="card-body p-4">
            @if ($deletedFeedbacks->isEmpty())
                <div class="text-muted">No deleted feedback found.</div>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Student</th>
                                <th>Student ID Number</th>
                                <th>Category</th>
                                <th>Subject</th>
                                <th>Message</th>
                                <th>Deleted At</th>
                                <th style="width: 220px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($deletedFeedbacks as $fb)
                                <tr>
                                    <td>{{ $fb->id }}</td>
                                    <td>{{ $fb->student?->full_name ?? '—' }}</td>
                                    <td>{{ $fb->student?->student_id_number ?? '—' }}</td>
                                    <td>{{ ucwords(str_replace('_', ' ', $fb->category)) }}</td>
                                    <td>{{ $fb->subject }}</td>
                                    <td style="min-width: 260px;">{{ $fb->message }}</td>
                                    <td>{{ optional($fb->deleted_at)->format('Y-m-d h:i A') ?? '—' }}</td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <form action="{{ route('admin.feedback.restore', $fb->id) }}" method="POST" class="flex-fill" onsubmit="return confirm('Restore this feedback?');">
                                                @csrf
                                                <button type="submit" class="btn btn-success btn-sm w-100">
                                                    Restore
                                                </button>
                                            </form>

                                            <form action="{{ route('admin.feedback.forceDelete', $fb->id) }}" method="POST" class="flex-fill" onsubmit="return confirm('Permanently delete this feedback? This cannot be undone.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm w-100">
                                                    Permanent Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection