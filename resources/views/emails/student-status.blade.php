@extends('layouts.email')

@section('email_title')
@if ($statusText === 'deactivated')
Student Account Deactivated
@elseif ($statusText === 'reactivated')
Student Account Reactivated
@else
Student Registration Status Update
@endif
@endsection

@section('email_body')

@if ($statusText === 'approved')

    <h2 class="email-heading">Registration Approved</h2>
    <p>Hello {{ $student->full_name }},</p>
    <p>
        Your student registration has been approved and your account is now active.
        You may now sign in and use the available School Service Monitoring features.
    </p>

    <div class="email-btn-wrap">
        <a href="{{ route('login') }}" class="email-btn">Log In to Your Account</a>
    </div>

@elseif ($statusText === 'rejected')

    <h2 class="email-heading">Registration Needs Update</h2>
    <p>Hello {{ $student->full_name }},</p>
    <p>
        We could not approve your student registration at this time. Please review the reason below,
        update your registration information, and resubmit it for review.
    </p>

    <p><strong>Reason:</strong></p>
    <div class="reason-block">
        <p>{{ $student->rejection_reason ?? 'No specific reason was provided. Please contact the administrator for further assistance.' }}</p>
    </div>

@elseif ($statusText === 'deactivated')

    <h2 class="email-heading">Account Deactivated</h2>
    <p>Hello {{ $student->full_name }},</p>
    <p>
        Your student account has been deactivated by your barangay administrator.
        You cannot log in or use transport features while the account is inactive.
    </p>
    <p>Please contact your barangay administrator if you need assistance or believe this was unexpected.</p>

@elseif ($statusText === 'reactivated')

    <h2 class="email-heading">Account Reactivated</h2>
    <p>Hello {{ $student->full_name }},</p>
    <p>Your student account has been reactivated. You may log in and use the available transport features again.</p>

    <div class="email-btn-wrap">
        <a href="{{ route('login') }}" class="email-btn">Log In to Your Account</a>
    </div>

@else

    <h2 class="email-heading">Student Registration Status Update</h2>
    <p>Hello {{ $student->full_name }},</p>
    <p>Your student registration status is now: <strong>{{ strtoupper($statusText) }}</strong></p>

@endif

@endsection
