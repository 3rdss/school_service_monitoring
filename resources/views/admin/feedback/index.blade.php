@extends('layouts.app')

@section('content')
<style>
    .feedback-admin-page { --feedback-green:#17653b; --feedback-soft:#e7f3eb; --feedback-line:#d7e4dc; --feedback-ink:#13221a; }
    .feedback-admin-header,.feedback-admin-panel { border:1px solid var(--feedback-line)!important; border-radius:1rem; box-shadow:none!important; }
    .feedback-admin-header { border-left:6px solid var(--feedback-green)!important; }
    .feedback-admin-heading { display:flex; align-items:flex-start; gap:1rem; }
    .feedback-admin-icon { width:3.35rem; height:3.35rem; display:grid; place-items:center; flex:0 0 auto; color:var(--feedback-green); background:var(--feedback-soft); border-radius:.9rem; }
    .feedback-admin-icon svg { width:1.8rem; height:1.8rem; }
    .feedback-admin-eyebrow { color:#087f48; font-size:.78rem; font-weight:800; letter-spacing:.08em; text-transform:uppercase; }
    .feedback-admin-summary { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); overflow:hidden; border:1px solid var(--feedback-line); border-radius:.9rem; background:#fff; }
    .feedback-admin-summary-item { padding:1rem; min-width:0; }
    .feedback-admin-summary-item + .feedback-admin-summary-item { border-left:1px solid var(--feedback-line); }
    .feedback-admin-summary-label { color:#627068; font-size:.72rem; font-weight:800; letter-spacing:.05em; text-transform:uppercase; }
    .feedback-admin-summary-value { color:var(--feedback-ink); font-size:1.55rem; font-weight:800; }
    .feedback-admin-page .form-control,.feedback-admin-page .form-select,.feedback-admin-page .btn { min-height:44px; }
    .feedback-admin-page .btn { display:inline-flex; align-items:center; justify-content:center; font-weight:600; text-align:center; transition:transform .14s ease,box-shadow .14s ease,filter .14s ease; }
    .feedback-admin-table .btn { font-weight:700; }
    .feedback-admin-page .btn:not(:disabled):active { transform:translateY(1px) scale(.98); box-shadow:inset 0 .15rem .35rem rgba(19,34,26,.16); filter:saturate(1.08); }
    .feedback-admin-message { min-width:260px; max-width:34rem; white-space:normal; overflow-wrap:anywhere; }
    .feedback-admin-status { display:inline-flex; align-items:center; gap:.4rem; width:max-content; max-width:100%; padding:.35rem .7rem; border-radius:999px; color:#fff; font-size:.78rem; font-weight:700; }
    .feedback-admin-status::before { content:""; width:.45rem; height:.45rem; border-radius:50%; background:currentColor; }
    .feedback-admin-status.submitted { color:#4f5c55; background:#e6ebe8; }
    .feedback-admin-status.in-progress { background:#0d6efd; }
    .feedback-admin-status.resolved { background:#198754; }
    .feedback-admin-status.dismissed { background:#b8323a; }
    .feedback-admin-shown-count { color:#516159; font-size:.88rem; font-weight:600; }
    .feedback-admin-shown-count strong { color:var(--feedback-green); font-size:1rem; font-weight:800; }
    @media (hover:hover) and (pointer:fine) { .feedback-admin-page .btn:hover { transform:translateY(-2px); box-shadow:0 .45rem 1rem rgba(20,70,43,.12); } }
    @media (max-width:991.98px) { .feedback-admin-summary { grid-template-columns:repeat(2,minmax(0,1fr)); } .feedback-admin-summary-item + .feedback-admin-summary-item { border-left:0; border-top:1px solid var(--feedback-line); } }
    @media (max-width:767.98px) {
        .feedback-admin-page { padding-top:1.4rem!important; }
        .feedback-admin-header,.feedback-admin-panel { border-radius:.85rem; }
        .feedback-admin-heading { gap:.8rem; }
        .feedback-admin-icon { width:3rem; height:3rem; }
        .feedback-admin-header .btn { width:100%; }
        .feedback-admin-summary { grid-template-columns:1fr 1fr; }
        .feedback-admin-table,.feedback-admin-table thead,.feedback-admin-table tbody,.feedback-admin-table tr,.feedback-admin-table th,.feedback-admin-table td { display:block; width:100%; }
        .feedback-admin-table thead { position:absolute; width:1px; height:1px; overflow:hidden; clip:rect(0 0 0 0); }
        .feedback-admin-table tbody tr { overflow:hidden; margin-bottom:.9rem; border:1px solid var(--feedback-line); border-radius:.8rem; background:#fff; }
        .feedback-admin-table tbody tr:last-child { margin-bottom:0; }
        .feedback-admin-table td { display:grid; grid-template-columns:minmax(7.2rem,36%) minmax(0,1fr); gap:.75rem; align-items:start; padding:.72rem .85rem; border-width:0 0 1px; overflow-wrap:anywhere; }
        .feedback-admin-table td:last-child { border-bottom:0; }
        .feedback-admin-table td::before { color:#607066; font-size:.7rem; font-weight:800; letter-spacing:.05em; text-transform:uppercase; }
        .feedback-admin-active-table td:nth-child(1)::before { content:"Student"; }
        .feedback-admin-active-table td:nth-child(2)::before { content:"Student ID"; }
        .feedback-admin-active-table td:nth-child(3)::before { content:"Category"; }
        .feedback-admin-active-table td:nth-child(4)::before { content:"Subject"; }
        .feedback-admin-active-table td:nth-child(5)::before { content:"Message"; }
        .feedback-admin-active-table td:nth-child(6)::before { content:"Status"; }
        .feedback-admin-active-table td:nth-child(7)::before { content:"Submitted"; }
        .feedback-admin-active-table td:nth-child(8)::before { content:"Action"; }
        .feedback-admin-archived-table td:nth-child(1)::before { content:"Student"; }
        .feedback-admin-archived-table td:nth-child(2)::before { content:"Student ID"; }
        .feedback-admin-archived-table td:nth-child(3)::before { content:"Category"; }
        .feedback-admin-archived-table td:nth-child(4)::before { content:"Subject"; }
        .feedback-admin-archived-table td:nth-child(5)::before { content:"Message"; }
        .feedback-admin-archived-table td:nth-child(6)::before { content:"Archived"; }
        .feedback-admin-archived-table td:nth-child(7)::before { content:"Actions"; }
        .feedback-admin-message { min-width:0; max-width:none; }
    }
    @media (max-width:390px) { .feedback-admin-summary { grid-template-columns:1fr; } .feedback-admin-table td { grid-template-columns:1fr; gap:.3rem; } }
    @media (prefers-reduced-motion:reduce) { .feedback-admin-page .btn { transition:none!important; } .feedback-admin-page .btn:not(:disabled):active { transform:none!important; } }
</style>

<div class="container py-5 feedback-admin-page">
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

    <div class="card feedback-admin-header mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                <div class="feedback-admin-heading">
                    <span class="feedback-admin-icon">@include('partials.admin-dashboard-icon', ['name' => 'feedback'])</span>
                    <div>
                        <div class="feedback-admin-eyebrow mb-1">Student Reports</div>
                        <h1 class="h2 fw-bold mb-1">Student Feedback</h1>
                        <p class="text-muted mb-0">Review and update feedback submitted within your barangay.</p>
                    </div>
                </div>

                <div>
                    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">
                        Back to Admin Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="feedback-admin-summary mb-4" aria-label="Feedback totals">
        <div class="feedback-admin-summary-item"><div class="feedback-admin-summary-label">Submitted</div><div class="feedback-admin-summary-value">{{ $feedbacks->where('status', 'submitted')->count() }}</div></div>
        <div class="feedback-admin-summary-item"><div class="feedback-admin-summary-label">In Progress</div><div class="feedback-admin-summary-value">{{ $feedbacks->where('status', 'in_progress')->count() }}</div></div>
        <div class="feedback-admin-summary-item"><div class="feedback-admin-summary-label">Resolved</div><div class="feedback-admin-summary-value">{{ $feedbacks->where('status', 'resolved')->count() }}</div></div>
        <div class="feedback-admin-summary-item"><div class="feedback-admin-summary-label">Dismissed</div><div class="feedback-admin-summary-value">{{ $feedbacks->where('status', 'dismissed')->count() }}</div></div>
        <div class="feedback-admin-summary-item"><div class="feedback-admin-summary-label">Archived</div><div class="feedback-admin-summary-value">{{ $deletedFeedbacks->count() }}</div></div>
    </div>

    <div class="card feedback-admin-panel mb-4">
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
                        <button type="submit" class="btn btn-success">Apply Filters</button>
                        <a href="{{ route('admin.feedback.index') }}" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card feedback-admin-panel mb-4">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <strong>Active Feedback</strong>
            <span class="feedback-admin-shown-count"><strong>{{ $feedbacks->count() }}</strong> {{ Str::plural('record', $feedbacks->count()) }} shown</span>
        </div>
        <div class="card-body p-4">
            @if ($feedbacks->isEmpty())
                <div class="text-muted">No active student feedback submissions found.</div>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0 feedback-admin-table feedback-admin-active-table">
                        <thead class="table-light">
                            <tr>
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
                                    <td>{{ $feedback->student?->full_name ?? '—' }}</td>
                                    <td>{{ $feedback->student?->student_id_number ?? '—' }}</td>
                                    <td>{{ ucwords(str_replace('_', ' ', $feedback->category)) }}</td>
                                    <td>{{ $feedback->subject }}</td>
                                    <td class="feedback-admin-message">{{ $feedback->message }}</td>
                                    <td>
                                        <div class="d-grid gap-2">
                                            <span class="feedback-admin-status {{ str_replace('_', '-', $feedback->status) }}">
                                                {{ ucwords(str_replace('_', ' ', $feedback->status)) }}
                                            </span>

                                            <form action="{{ route('admin.feedback.updateStatus', $feedback->id) }}" method="POST" data-submit-guard="true">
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
                                        <button type="button" class="btn btn-outline-warning w-100" data-bs-toggle="modal" data-bs-target="#archiveFeedbackModal{{ $feedback->id }}">Archive</button>
                                        <div class="modal fade" id="archiveFeedbackModal{{ $feedback->id }}" tabindex="-1" aria-labelledby="archiveFeedbackLabel{{ $feedback->id }}" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h2 class="modal-title fs-5" id="archiveFeedbackLabel{{ $feedback->id }}">Archive feedback?</h2>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <div class="modal-body">Archive “{{ $feedback->subject }}”? You can restore it later.</div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <form action="{{ route('admin.feedback.delete', $feedback->id) }}" method="POST" data-submit-guard="true">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-warning">Archive Feedback</button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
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

    <div class="card feedback-admin-panel">
        <div class="card-header bg-white">
            <strong>Archived Feedback</strong>
        </div>
        <div class="card-body p-4">
            @if ($deletedFeedbacks->isEmpty())
                <div class="text-muted">No archived feedback found.</div>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0 feedback-admin-table feedback-admin-archived-table">
                        <thead class="table-light">
                            <tr>
                                <th>Student</th>
                                <th>Student ID Number</th>
                                <th>Category</th>
                                <th>Subject</th>
                                <th>Message</th>
                                <th>Archived At</th>
                                <th style="width: 220px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($deletedFeedbacks as $fb)
                                <tr>
                                    <td>{{ $fb->student?->full_name ?? '—' }}</td>
                                    <td>{{ $fb->student?->student_id_number ?? '—' }}</td>
                                    <td>{{ ucwords(str_replace('_', ' ', $fb->category)) }}</td>
                                    <td>{{ $fb->subject }}</td>
                                    <td class="feedback-admin-message">{{ $fb->message }}</td>
                                    <td>{{ optional($fb->deleted_at)->format('Y-m-d h:i A') ?? '—' }}</td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <form action="{{ route('admin.feedback.restore', $fb->id) }}" method="POST" class="flex-fill" data-submit-guard="true">
                                                @csrf
                                                <button type="submit" class="btn btn-success btn-sm w-100">
                                                    Restore
                                                </button>
                                            </form>

                                            <button type="button" class="btn btn-outline-danger flex-fill" data-bs-toggle="modal" data-bs-target="#deleteFeedbackModal{{ $fb->id }}">Delete</button>
                                            <div class="modal fade" id="deleteFeedbackModal{{ $fb->id }}" tabindex="-1" aria-labelledby="deleteFeedbackLabel{{ $fb->id }}" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h2 class="modal-title fs-5" id="deleteFeedbackLabel{{ $fb->id }}">Permanently delete feedback?</h2>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body">This permanently deletes “{{ $fb->subject }}” and cannot be undone.</div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <form action="{{ route('admin.feedback.forceDelete', $fb->id) }}" method="POST" data-submit-guard="true">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="btn btn-danger">Permanently Delete</button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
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
