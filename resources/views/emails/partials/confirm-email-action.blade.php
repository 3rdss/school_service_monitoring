<div class="email-btn-wrap">
    <a href="{{ $verificationUrl }}" class="email-btn">Confirm Email &amp; Activate Account</a>
</div>

<div class="notice-block">
    <p>You must confirm this email address before you can log in. This link expires in {{ \App\Support\CompanyAdminEmailVerification::EXPIRES_IN_HOURS }} hours.</p>
    <p>If the Confirm Email button does not open, copy and paste this address into your browser:</p>
    <p style="overflow-wrap:anywhere;"><a href="{{ $verificationUrl }}">{{ $verificationUrl }}</a></p>
</div>
