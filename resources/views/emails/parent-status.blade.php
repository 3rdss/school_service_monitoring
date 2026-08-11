@extends('layouts.email')

@section('email_title')
Parent Registration Status Update
@endsection

@section('email_body')

@if ($statusText === 'approved')

    <h2 class="email-heading">Registration Approved</h2>
    <p>Hello {{ $parent->full_name }},</p>
    <p>
        Your parent registration has been approved and your account is now active.
        You may now sign in and use the available School Service Monitoring features.
    </p>

    <div class="email-btn-wrap">
        <a href="{{ route('login') }}" class="email-btn">Log In to Your Account</a>
    </div>

@elseif ($statusText === 'rejected')

    <h2 class="email-heading">Registration Needs Update</h2>
    <p>Hello {{ $parent->full_name }},</p>
    <p>
        We could not approve your parent registration at this time. Please review the reason below,
        update your registration information, and resubmit it for review.
    </p>

    <p><strong>Reason:</strong></p>
    <div class="reason-block">
        <p>{{ $parent->rejection_reason ?? 'No specific reason was provided. Please contact the administrator for further assistance.' }}</p>
    </div>

@else

    <h2 class="email-heading">Parent Registration Status Update</h2>
    <p>Hello {{ $parent->full_name }},</p>
    <p>Your parent registration status is now: <strong>{{ strtoupper($statusText) }}</strong></p>

@endif

@endsection