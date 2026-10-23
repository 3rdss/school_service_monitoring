@extends('layouts.email')

@section('email_title', 'Confirm Your Email Address')

@section('email_body')

<h2 class="email-heading">{{ $purpose === 'registration' ? 'Thank You for Registering' : 'Confirm Your Email Address' }}</h2>
<p>Hello {{ $recipientName }},</p>

@if ($purpose === 'registration')
    <p>
        Your {{ $roleLabel }} registration with <strong>{{ $companyName }}</strong> in School Service Monitoring
        was received.
    </p>
    <p>
        Please confirm that this email address belongs to you. After you confirm, your registration will be
        sent to {{ $companyName }} for review. You will receive another email once it is approved, and then
        you can use all features of your account.
    </p>
@elseif ($purpose === 'driver_created')
    <p>
        A Driver account for <strong>{{ $companyName }}</strong> was created for you in School Service Monitoring.
        Please confirm that this email address belongs to you before your first login.
    </p>
@elseif ($purpose === 'email_changed')
    <p>
        The email address on your {{ $roleLabel }} account for <strong>{{ $companyName }}</strong> was changed to
        this address. Please confirm it before you log in again.
    </p>
@else
    <p>
        Please confirm that this email address belongs to you to continue using your {{ $roleLabel }} account
        for <strong>{{ $companyName }}</strong>.
    </p>
@endif

@include('emails.partials.confirm-email-action', ['verificationUrl' => $verificationUrl])

@if ($isRegistration)
    <p>After confirming, your registration stays under review until {{ $companyName }} approves it.</p>
@else
    <p>After confirming, you may use the normal Log In page to access your account.</p>
@endif

@include('emails.partials.sign-in-action', ['signInUrl' => $signInUrl])

<p>If you did not expect this email, you can ignore it or contact {{ $companyName }} for assistance.</p>

@endsection
