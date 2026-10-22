@extends('layouts.email')

@section('email_title', 'Company Admin Account Created')

@section('email_body')

<h2 class="email-heading">Your Company Admin Account Was Created</h2>
<p>Hello {{ $recipientName }},</p>
<p>
    A Company Admin account for <strong>{{ $companyName }}</strong> was created for you in
    School Service Monitoring.
</p>

@if ($verificationUrl)
    <p>Before your first login, please confirm that this email address belongs to you.</p>

    @include('emails.partials.confirm-email-action', ['verificationUrl' => $verificationUrl])

    <p>After confirming, you may use the normal Log In page to access your account.</p>
@else
    <p>You may use the normal Log In page to access your account.</p>
@endif

@include('emails.partials.sign-in-action', ['signInUrl' => $signInUrl])

<p>If you did not expect this account, contact the authorized system owner for assistance.</p>

@endsection
