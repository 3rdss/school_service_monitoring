<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Email</title>
    @include('partials.brand-head')
    @vite('resources/js/app.js')
</head>
<body class="bg-light">

    <div class="container py-5">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-lg-6 col-md-8">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-4">
                            <div class="mb-3">
                                @include('partials.brand-logo', ['size' => 80, 'class' => 'mx-auto'])
                            </div>
                            <h1 class="h2 fw-bold mb-2">Verify Your Email</h1>
                            <p class="text-muted mb-0">
                                Before continuing, please verify your email address using the link we sent to you.
                            </p>
                        </div>

                        @if (session('status') === 'verification-link-sent')
                            <div class="alert alert-success" role="alert">
                                A new verification link has been sent to your email address.
                            </div>
                        @endif

                        <div class="alert alert-info" role="alert">
                            If you did not receive the email, you may request another verification link below.
                        </div>

                        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-2">
                            <form method="POST" action="{{ route('verification.send') }}" class="mb-0" data-submit-guard="true">
                                @csrf
                                <button type="submit" class="btn btn-primary" data-submitting-text="Sending...">
                                    Resend Verification Email
                                </button>
                            </form>

                            <form method="POST" action="{{ route('logout') }}" class="mb-0" data-submit-guard="true">
                                @csrf
                                <button type="submit" class="btn btn-outline-secondary" data-submitting-text="Logging out...">
                                    Log Out
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('partials.toast-notifications')
    @include('partials.fcm-init')
    @include('partials.submit-guard')
</body>
</html>
