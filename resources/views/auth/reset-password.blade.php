<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    @include('partials.brand-head')
    @vite('resources/js/app.js')
</head>
<body class="bg-light">

    <div class="container py-5">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-lg-5 col-md-7">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-4">
                            <div class="mb-3">
                                @include('partials.brand-logo', ['size' => 80, 'class' => 'mx-auto'])
                            </div>
                            <h1 class="h2 fw-bold mb-2">Reset Password</h1>
                            <p class="text-muted mb-0">
                                Enter your new password below.
                            </p>
                        </div>

                        @if ($errors->any())
                            <div class="alert alert-danger" role="alert">
                                <strong>Please fix the following errors:</strong>
                                <ul class="mb-0 mt-2">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('password.store') }}" data-submit-guard="true">
                            @csrf

                            <input type="hidden" name="token" value="{{ request()->route('token') }}">

                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input
                                    id="email"
                                    type="email"
                                    name="email"
                                    class="form-control"
                                    value="{{ old('email', request()->email) }}"
                                    required
                                    autofocus
                                >
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">New Password</label>
                                <input
                                    id="password"
                                    type="password"
                                    name="password"
                                    class="form-control"
                                    minlength="12"
                                    autocomplete="new-password"
                                    required
                                >
                                <div class="form-text">Use 12+ characters with uppercase, lowercase, a number, and a symbol.</div>
                            </div>

                            <div class="mb-4">
                                <label for="password_confirmation" class="form-label">Confirm New Password</label>
                                <input
                                    id="password_confirmation"
                                    type="password"
                                    name="password_confirmation"
                                    class="form-control"
                                    minlength="12"
                                    autocomplete="new-password"
                                    required
                                >
                            </div>

                            <div class="d-grid gap-2 mb-3">
                                <button type="submit" class="btn btn-dark btn-lg" data-submitting-text="Resetting...">
                                    Reset Password
                                </button>
                            </div>

                            <div class="d-flex justify-content-end">
                                <a href="{{ route('login') }}" class="btn btn-outline-secondary btn-sm">
                                    Back to Login
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @include('partials.submit-guard')
</body>
</html>
