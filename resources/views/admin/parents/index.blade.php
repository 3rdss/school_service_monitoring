@extends('layouts.app')

@section('content')
@php
    $parentTotal = $parents->count();
    $parentPending = $parents->filter(fn ($parent) => ! in_array($parent->status, ['approved', 'rejected'], true))->count();
    $parentApproved = $parents->where('status', 'approved')->count();
    $parentRejected = $parents->where('status', 'rejected')->count();
@endphp

@include('partials.admin-registration-review-styles')

<div class="registration-review container py-4 py-lg-5">
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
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

    <div class="registration-review-header card mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                <div class="d-flex align-items-start gap-3">
                    <div class="registration-review-heading-icon" aria-hidden="true">
                        @include('partials.admin-dashboard-icon', ['name' => 'parents'])
                    </div>
                    <div>
                        <div class="text-uppercase small fw-bold text-success mb-1">Registration Review</div>
                        <h1 class="h3 fw-bold mb-2">Parent Management</h1>
                        <p class="text-muted mb-0">Review parent registrations, linked student information, and protected student school proof for your Company.</p>
                    </div>
                </div>
                <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">Back to Dashboard</a>
            </div>
        </div>
    </div>

    <div class="registration-review-summary mb-4" aria-label="Parent registration totals">
        <div class="registration-review-stat">
            <div class="registration-review-stat-label">Total</div>
            <div class="registration-review-stat-value">{{ $parentTotal }}</div>
        </div>
        <div class="registration-review-stat">
            <div class="registration-review-stat-label">Pending</div>
            <div class="registration-review-stat-value text-warning">{{ $parentPending }}</div>
        </div>
        <div class="registration-review-stat">
            <div class="registration-review-stat-label">Approved</div>
            <div class="registration-review-stat-value text-success">{{ $parentApproved }}</div>
        </div>
        <div class="registration-review-stat">
            <div class="registration-review-stat-label">Rejected</div>
            <div class="registration-review-stat-value text-danger">{{ $parentRejected }}</div>
        </div>
    </div>

    <div class="registration-review-panel card">
        <div class="card-body p-4">
            <div class="mb-4">
                <h2 class="h5 fw-bold mb-1">Parent Registration Requests</h2>
                <p class="small text-muted mb-0">Newest records are shown first. Confirm that the protected Student ID or cropped COR matches the linked student's name and Student ID number.</p>
            </div>

            <div class="registration-review-table-wrap">
                <table class="registration-review-table table align-middle">
                    <thead>
                        <tr>
                            <th>Parent</th>
                            <th>Contact</th>
                            <th>Linked Student</th>
                            <th>Proof File</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($parents as $parent)
                            <tr>
                                <td data-label="Parent">
                                    <div>
                                        <div class="fw-bold">{{ $parent->full_name }}</div>
                                        <div class="small text-muted">Record #{{ $parent->id }}</div>
                                    </div>
                                </td>
                                <td data-label="Contact">
                                    <div>
                                        <div class="small fw-semibold text-break">{{ $parent->email ?? 'N/A' }}</div>
                                        <div class="small text-muted mt-1">{{ $parent->contact_number ?? 'N/A' }}</div>
                                    </div>
                                </td>
                                <td data-label="Linked Student">
                                    <div>
                                        <div class="fw-semibold">ID: {{ $parent->student_id_number }}</div>
                                        <div class="small text-muted">Relationship: {{ $parent->relationship ?? 'N/A' }}</div>
                                    </div>
                                </td>
                                <td data-label="Proof File">
                                    <div class="registration-review-file">
                                        @if ($parent->proof_document)
                                            <div class="registration-review-file-name small text-muted mb-2" title="{{ basename($parent->proof_document) }}">
                                                {{ basename($parent->proof_document) }}
                                            </div>
                                            <a href="{{ route('files.parent-proof', $parent->id) }}?v={{ urlencode($parent->updated_at) }}" target="_blank" rel="noopener" class="btn btn-outline-success btn-sm d-inline-flex align-items-center"><svg class="me-1" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h9l3 3v15H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/></svg>View School Proof</a>
                                        @else
                                            <span class="small text-muted">No file uploaded</span>
                                        @endif
                                    </div>
                                </td>
                                <td data-label="Status">
                                    @if ($parent->status === 'approved')
                                        <span class="registration-review-status bg-success-subtle text-success">Approved</span>
                                    @elseif ($parent->status === 'rejected')
                                        <span class="registration-review-status bg-danger-subtle text-danger">Rejected</span>
                                    @else
                                        <span class="registration-review-status bg-warning-subtle text-warning-emphasis">Pending</span>
                                    @endif
                                    @if ($parent->rejection_reason)
                                        <div class="registration-review-reason mt-2"><span class="fw-semibold">Reason:</span> {{ $parent->rejection_reason }}</div>
                                    @endif
                                    @if ($parent->status === 'approved' && $parent->user)
                                        <div class="mt-2">
                                            @if ($parent->user->is_active)
                                                <span class="badge text-bg-success">Account Active</span>
                                            @else
                                                <span class="badge text-bg-secondary">Account Inactive</span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td data-label="Actions">
                                    <div class="registration-review-actions d-flex flex-column gap-2">
                                        @if ($parent->status !== 'approved')
                                            <form method="POST" action="{{ route('admin.parents.approve', $parent->id) }}" data-submit-guard="true">
                                                @csrf
                                                <button type="submit" class="btn btn-success btn-sm w-100">Approve</button>
                                            </form>
                                        @endif

                                        @if ($parent->status !== 'rejected')
                                            <button class="btn btn-outline-danger btn-sm w-100" type="button" data-bs-toggle="modal" data-bs-target="#rejectParent{{ $parent->id }}">Reject</button>
                                        @endif

                                        @if ($parent->status === 'approved')
                                            @if ($parent->user)
                                                @if ($parent->user->is_active)
                                                    <button class="btn btn-outline-secondary btn-sm w-100" type="button" data-bs-toggle="modal" data-bs-target="#deactivateParent{{ $parent->id }}">Deactivate Account</button>
                                                @else
                                                    <button class="btn btn-outline-success btn-sm w-100" type="button" data-bs-toggle="modal" data-bs-target="#reactivateParent{{ $parent->id }}">Reactivate Account</button>
                                                @endif
                                            @else
                                                <span class="small text-danger">No linked login account.</span>
                                            @endif
                                        @elseif ($parent->status === 'rejected')
                                            <span class="small text-muted">Approve to restore account access.</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="registration-review-empty">No parent registrations found for this Company.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @foreach ($parents as $parent)
                @if ($parent->status !== 'rejected')
                    <div class="modal fade" id="rejectParent{{ $parent->id }}" tabindex="-1" aria-labelledby="rejectParentTitle{{ $parent->id }}" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                            <div class="modal-content">
                                <form method="POST" action="{{ route('admin.parents.reject', $parent->id) }}" data-submit-guard="true">
                                    @csrf
                                    <div class="modal-header">
                                        <div>
                                            <div class="small text-danger fw-bold text-uppercase mb-1">Reject Registration</div>
                                            <h2 class="modal-title h5 fw-bold" id="rejectParentTitle{{ $parent->id }}">{{ $parent->full_name }}</h2>
                                        </div>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <p class="text-muted small">Provide a clear reason. The parent will be notified and account access will be rejected.</p>
                                        <label for="parentRejectionReason{{ $parent->id }}" class="form-label fw-semibold">Rejection reason</label>
                                        <textarea id="parentRejectionReason{{ $parent->id }}" name="rejection_reason" class="form-control" rows="4" maxlength="1000" placeholder="Explain why this registration is rejected" required></textarea>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-danger" data-submitting-text="Rejecting...">Confirm Reject</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif

                @if ($parent->status === 'approved' && $parent->user)
                    @if ($parent->user->is_active)
                        <div class="modal fade" id="deactivateParent{{ $parent->id }}" tabindex="-1" aria-labelledby="deactivateParentTitle{{ $parent->id }}" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <form method="POST" action="{{ route('admin.parents.deactivate', $parent->id) }}" data-submit-guard="true">
                                        @csrf
                                        <div class="modal-header">
                                            <h2 class="modal-title h5 fw-bold" id="deactivateParentTitle{{ $parent->id }}">Deactivate Parent Account</h2>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p class="mb-2">Deactivate <strong>{{ $parent->full_name }}</strong>?</p>
                                            <p class="small text-muted mb-0">Login access, active app sessions, and device notifications will stop. Registration and historical records will remain.</p>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-secondary" data-submitting-text="Deactivating...">Confirm Deactivate</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="modal fade" id="reactivateParent{{ $parent->id }}" tabindex="-1" aria-labelledby="reactivateParentTitle{{ $parent->id }}" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <form method="POST" action="{{ route('admin.parents.reactivate', $parent->id) }}" data-submit-guard="true">
                                        @csrf
                                        <div class="modal-header">
                                            <h2 class="modal-title h5 fw-bold" id="reactivateParentTitle{{ $parent->id }}">Reactivate Parent Account</h2>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p class="mb-2">Restore login access for <strong>{{ $parent->full_name }}</strong>?</p>
                                            <p class="small text-muted mb-0">The Parent can log in again and register the current device normally.</p>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-success" data-submitting-text="Reactivating...">Confirm Reactivate</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif
                @endif
            @endforeach
        </div>
    </div>
</div>
@endsection
