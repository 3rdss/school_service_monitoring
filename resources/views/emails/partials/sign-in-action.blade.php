<div class="email-btn-wrap">
    <a href="{{ $signInUrl }}" class="email-btn">{{ $buttonLabel ?? 'Log In' }}</a>
</div>

<div class="notice-block">
    <p>If the Log In button does not open, copy and paste this address into your browser:</p>
    <p style="overflow-wrap:anywhere;"><a href="{{ $signInUrl }}">{{ $signInUrl }}</a></p>
</div>
