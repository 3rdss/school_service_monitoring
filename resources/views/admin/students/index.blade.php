@extends('layouts.app')

@section('content')
@php
    $studentTotal = $students->count();
    $studentPending = $students->filter(fn ($student) => ! in_array($student->status, ['approved', 'rejected'], true))->count();
    $studentApproved = $students->where('status', 'approved')->count();
    $studentRejected = $students->where('status', 'rejected')->count();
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
                        @include('partials.admin-dashboard-icon', ['name' => 'students'])
                    </div>
                    <div>
                        <div class="text-uppercase small fw-bold text-success mb-1">Registration Review</div>
                        <h1 class="h3 fw-bold mb-2">Student Management</h1>
                        <p class="text-muted mb-0">Review student registrations and supporting school information for your Company.</p>
                    </div>
                </div>
                <div class="d-flex flex-column flex-sm-row gap-2">
                    <a href="{{ route('admin.trip-history.index') }}" class="btn btn-outline-success">Trip History</a>
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">Back to Dashboard</a>
                </div>
            </div>
        </div>
    </div>

    <div class="registration-review-summary mb-4" aria-label="Student registration totals">
        <div class="registration-review-stat">
            <div class="registration-review-stat-label">Total</div>
            <div class="registration-review-stat-value">{{ $studentTotal }}</div>
        </div>
        <div class="registration-review-stat">
            <div class="registration-review-stat-label">Pending</div>
            <div class="registration-review-stat-value text-warning">{{ $studentPending }}</div>
        </div>
        <div class="registration-review-stat">
            <div class="registration-review-stat-label">Approved</div>
            <div class="registration-review-stat-value text-success">{{ $studentApproved }}</div>
        </div>
        <div class="registration-review-stat">
            <div class="registration-review-stat-label">Rejected</div>
            <div class="registration-review-stat-value text-danger">{{ $studentRejected }}</div>
        </div>
    </div>

    <div class="registration-review-panel card">
        <div class="card-body p-4">
            <div class="mb-4">
                <h2 class="h5 fw-bold mb-1">Student Registration Requests</h2>
                <p class="small text-muted mb-0">Newest records are shown first. Open the protected school proof and confirm that the full name and Student ID number match before deciding.</p>
            </div>

            <div class="registration-review-table-wrap">
                <table class="registration-review-table table align-middle">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Contact</th>
                            <th>School Information</th>
                            <th>School Proof</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($students as $student)
                            <tr>
                                <td data-label="Student">
                                    <div>
                                        <div class="fw-bold">{{ $student->full_name }}</div>
                                        <div class="small text-muted">Record #{{ $student->id }}</div>
                                    </div>
                                </td>
                                <td data-label="Contact">
                                    <div>
                                        <div class="small fw-semibold text-break">{{ $student->email ?? 'N/A' }}</div>
                                        <div class="small text-muted mt-1">{{ $student->contact_number ?? 'N/A' }}</div>
                                    </div>
                                </td>
                                <td data-label="School Info">
                                    <div>
                                        <div class="fw-semibold">ID: {{ $student->student_id_number }}</div>
                                        <div class="small text-muted">
                                            @if ($student->isHighSchool())
                                                High School &middot; {{ $student->grade_level ?? 'N/A' }}
                                            @else
                                                {{ $student->course ?? 'N/A' }}
                                                @if ($student->course || $student->year_level)&middot;@endif
                                                {{ $student->year_level ?? 'N/A' }}
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td data-label="School Proof">
                                    <div class="registration-review-file">
                                        @if ($student->student_id_photo)
                                            <div class="registration-review-file-name small text-muted mb-2" title="{{ basename($student->student_id_photo) }}">
                                                {{ basename($student->student_id_photo) }}
                                            </div>
                                            <a href="{{ route('files.student-id', $student->id) }}?v={{ urlencode($student->updated_at) }}" target="_blank" rel="noopener" class="btn btn-outline-success btn-sm registration-review-proof-btn"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h9l3 3v15H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/></svg><span>View School Proof</span></a>
                                        @else
                                            <span class="small text-muted">No file uploaded</span>
                                        @endif
                                    </div>
                                </td>
                                <td data-label="Status">
                                    <div class="registration-review-status-stack">
                                        @if ($student->status === 'approved')
                                            <span class="registration-review-status bg-success-subtle text-success">Approved</span>
                                        @elseif ($student->status === 'rejected')
                                            <span class="registration-review-status bg-danger-subtle text-danger">Rejected</span>
                                        @else
                                            <span class="registration-review-status bg-warning-subtle text-warning-emphasis">Pending</span>
                                        @endif
                                        @if ($student->status === 'approved' && $student->user)
                                            @if ($student->user->is_active)
                                                <span class="registration-review-status registration-review-account-status text-bg-success">Account Active</span>
                                            @else
                                                <span class="registration-review-status registration-review-account-status text-bg-secondary">Account Inactive</span>
                                            @endif
                                        @elseif ($student->status === 'approved')
                                            <span class="registration-review-status registration-review-account-status text-bg-secondary">Account Unavailable</span>
                                        @endif
                                    </div>
                                    @if ($student->rejection_reason)
                                        <div class="registration-review-reason mt-2"><span class="fw-semibold">Reason:</span> {{ $student->rejection_reason }}</div>
                                    @endif
                                </td>
                                <td data-label="Actions">
                                    <div class="registration-review-actions">
                                        <a href="{{ route('admin.students.show', $student) }}" class="btn btn-outline-success btn-sm registration-review-action-btn registration-review-action-primary"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12a8 8 0 1 0 2.3-5.7L4 8.6M4 4v4.6h4.6"/><path d="M12 8v4l3 2"/></svg><span>View Activity</span></a>

                                        @if ($student->status !== 'approved')
                                            <form method="POST" action="{{ route('admin.students.approve', $student->id) }}" data-submit-guard="true" class="{{ $student->status === 'rejected' ? 'registration-review-action-primary' : '' }}">
                                                @csrf
                                                <button type="submit" class="btn btn-success btn-sm registration-review-action-btn"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg><span>Approve</span></button>
                                            </form>
                                        @endif

                                        @if ($student->status !== 'rejected')
                                            <button class="btn btn-outline-danger btn-sm registration-review-action-btn {{ !$student->user ? 'registration-review-action-primary' : '' }}" type="button" data-bs-toggle="modal" data-bs-target="#rejectStudent{{ $student->id }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg><span>Reject</span></button>
                                        @endif

                                        @if ($student->status === 'approved')
                                            @if ($student->user)
                                                @if ($student->user->is_active)
                                                    <button class="btn btn-outline-secondary btn-sm registration-review-action-btn" type="button" data-bs-toggle="modal" data-bs-target="#deactivateStudent{{ $student->id }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 3v9M6.3 6.3a8 8 0 1 0 11.4 0"/></svg><span>Deactivate</span></button>
                                                @else
                                                    <button class="btn btn-outline-success btn-sm registration-review-action-btn" type="button" data-bs-toggle="modal" data-bs-target="#reactivateStudent{{ $student->id }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 3v9M6.3 6.3a8 8 0 1 0 11.4 0"/></svg><span>Reactivate</span></button>
                                                @endif
                                            @else
                                                <span class="small text-danger">Account access cannot be managed because its login account is unavailable.</span>
                                            @endif
                                        @elseif ($student->status === 'rejected')
                                            <span class="registration-review-action-helper registration-review-action-primary">Approve to restore account access.</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="registration-review-empty">No student registrations found for this Company.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @foreach ($students as $student)
                @if ($student->status !== 'rejected')
                    <div class="modal fade" id="rejectStudent{{ $student->id }}" tabindex="-1" aria-labelledby="rejectStudentTitle{{ $student->id }}" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                            <div class="modal-content">
                                <form method="POST" action="{{ route('admin.students.reject', $student->id) }}" data-submit-guard="true">
                                    @csrf
                                    <div class="modal-header">
                                        <div>
                                            <div class="small text-danger fw-bold text-uppercase mb-1">Reject Registration</div>
                                            <h2 class="modal-title h5 fw-bold" id="rejectStudentTitle{{ $student->id }}">{{ $student->full_name }}</h2>
                                        </div>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <p class="text-muted small">Provide a clear reason. The student will be notified and account access will be rejected.</p>
                                        <label for="studentRejectionReason{{ $student->id }}" class="form-label fw-semibold">Rejection reason</label>
                                        <textarea id="studentRejectionReason{{ $student->id }}" name="rejection_reason" class="form-control" rows="4" maxlength="1000" placeholder="Explain why this registration is rejected" required></textarea>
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

                @if ($student->status === 'approved' && $student->user)
                    @if ($student->user->is_active)
                        <div class="modal fade" id="deactivateStudent{{ $student->id }}" tabindex="-1" aria-labelledby="deactivateStudentTitle{{ $student->id }}" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <form method="POST" action="{{ route('admin.students.deactivate', $student->id) }}" data-submit-guard="true">
                                        @csrf
                                        <div class="modal-header">
                                            <h2 class="modal-title h5 fw-bold" id="deactivateStudentTitle{{ $student->id }}">Deactivate Student Account</h2>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p class="mb-2">Deactivate <strong>{{ $student->full_name }}</strong>?</p>
                                            <p class="small text-muted mb-0">Login access, active QR tokens, device notifications, and current waiting actions will stop. Registration and historical records will remain.</p>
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
                        <div class="modal fade" id="reactivateStudent{{ $student->id }}" tabindex="-1" aria-labelledby="reactivateStudentTitle{{ $student->id }}" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <form method="POST" action="{{ route('admin.students.reactivate', $student->id) }}" data-submit-guard="true">
                                        @csrf
                                        <div class="modal-header">
                                            <h2 class="modal-title h5 fw-bold" id="reactivateStudentTitle{{ $student->id }}">Reactivate Student Account</h2>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p class="mb-2">Restore login access for <strong>{{ $student->full_name }}</strong>?</p>
                                            <p class="small text-muted mb-0">The Student can log in again. A new session, device registration, QR token, or waiting action must be created normally.</p>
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
