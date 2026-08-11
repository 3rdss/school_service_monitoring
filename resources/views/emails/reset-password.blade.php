@extends('layouts.email')

@section('email_title')
Reset Your Password
@endsection

@section('email_body')

<h2 class="email-heading">Reset Your Password</h2>
<p>Hello,</p>
<p>
    We received a request to reset the password associated with your School Service Monitoring account.
    Click the button below to proceed. This link will expire in
    <strong>{{ $expiresInMinutes }} {{ Str::plural('minute', $expiresInMinutes) }}</strong>.
</p>

<div class="email-btn-wrap">
    <a href="{{ $resetUrl }}" class="email-btn">Reset Password</a>
</div>

<div class="notice-block">
    <p>
        If you did not request a password reset, no action is needed. Your account remains secure
        and this link will expire automatically.
    </p>
</div>

@endsection
