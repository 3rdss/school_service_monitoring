@extends('layouts.email')

@section('email_title', 'Confirm Your Email Address')

@section('email_body')

<h2 class="email-heading">Confirm Your Company Admin Email Address</h2>
<p>Hello {{ $recipientName }},</p>
<p>
    Please confirm that this email address belongs to you so you can keep using your
    Company Admin account for <strong>{{ $companyName }}</strong> in School Service Monitoring.
</p>

@include('emails.partials.confirm-email-action', ['verificationUrl' => $verificationUrl])

<p>After confirming, you may use the normal Log In page to access your account.</p>

@include('emails.partials.sign-in-action', ['signInUrl' => $signInUrl])

<p>If you did not expect this email, contact the authorized system owner for assistance.</p>

@endsection
