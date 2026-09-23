<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    @include('partials.brand-head')
    @vite('resources/js/app.js')
    <style>
        body {
            background: #f4faf5;
        }

        .forgot-shell {
            min-height: 100dvh;
            display: flex;
            align-items: center;
            padding: 1.25rem 0;
        }

        .forgot-card {
            border-radius: 1rem;
        }

        .btn-school-green {
            color: #fff;
            background: #17633a;
            border-color: #17633a;
        }

        .btn-school-green:hover,
        .btn-school-green:focus {
            color: #fff;
            background: #124f2e;
            border-color: #124f2e;
        }

        .mobile-return-note {
            padding: .75rem 1rem;
            font-size: .925rem;
            line-height: 1.45;
        }
    </style>
</head>
<body>
    @php($isMobileSource = request()->query('source') === 'mobile')

    <main class="forgot-shell">
      <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-5 col-md-7">
                <div class="card forgot-card shadow-sm border-0">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-4">
                            <div class="mb-3">
                                @include('partials.brand-logo', ['size' => 80, 'class' => 'mx-auto'])
                            </div>
                            <h1 class="h2 fw-bold mb-2">Forgot Password</h1>
                            <p class="text-muted mb-0">
                                Enter your email address and we will send you a password reset link.
                            </p>
                        </div>

                        @if (session('status'))
                            <div class="alert alert-success" role="alert">
                                {{ session('status') }}
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger" role="alert">
                                @if ($errors->count() === 1)
                                    <div data-error-message>{{ $errors->first() }}</div>
                                @else
                                    <ul class="mb-0">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endif

                        <form method="POST" action="{{ route('password.email', $isMobileSource ? ['source' => 'mobile'] : []) }}" data-submit-guard="true" data-registration-form novalidate>
                            @csrf

                            <div class="mb-4">
                                <label for="email" class="form-label">Email</label>
                                <input
                                    id="email"
                                    type="email"
                                    name="email"
                                    class="form-control @error('email') is-invalid @enderror"
                                    value="{{ old('email') }}"
                                    maxlength="255"
                                    autocomplete="email"
                                    aria-describedby="email_error"
                                    required
                                    autofocus
                                >
                                @error('email')
                                    <div id="email_error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="d-grid gap-2 mb-3">
                                <button type="submit" class="btn btn-school-green btn-lg" data-submitting-text="Sending...">
                                    Email Password Reset Link
                                </button>
                            </div>

                            @if ($isMobileSource)
                                <div class="alert alert-success mobile-return-note mb-0" role="status">
                                    To return to the app, close this browser view or use Android Back or Recent Apps.
                                </div>
                            @else
                                <div class="d-flex justify-content-end">
                                    <a href="{{ route('login') }}" class="btn btn-outline-success btn-sm">
                                        Back to Login
                                    </a>
                                </div>
                            @endif
                        </form>
                    </div>
                </div>
            </div>
        </div>
      </div>
    </main>
    @include('partials.submit-guard')
    @include('partials.registration-client-validation')
</body>
</html>
