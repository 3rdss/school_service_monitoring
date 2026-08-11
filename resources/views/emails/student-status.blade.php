@extends('layouts.email')

@section('email_title')
Student Registration Status Update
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

@else

    <h2 class="email-heading">Student Registration Status Update</h2>
    <p>Hello {{ $student->full_name }},</p>
    <p>Your student registration status is now: <strong>{{ strtoupper($statusText) }}</strong></p>

@endif

@endsection