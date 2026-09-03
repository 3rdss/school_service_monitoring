<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    @include('partials.brand-head')
    @vite('resources/js/app.js')
    <style>
        .password-toggle {
            min-width: 54px;
            color: #5f6368;
            background: #ffffff;
            border-color: #dee2e6;
            border-left: 0;
        }

        .password-toggle:hover,
        .password-toggle:focus {
            color: #202428;
            background: #f8fafc;
            border-color: #dee2e6;
            box-shadow: none;
        }

        .password-toggle-icon {
            display: inline-flex;
            width: 22px;
            height: 22px;
            align-items: center;
            justify-content: center;
        }

        .password-toggle-icon svg {
            width: 20px;
            height: 20px;
        }

        .password-toggle .icon-visible {
            display: none;
        }

        .password-toggle.is-visible .icon-hidden {
            display: none;
        }

        .password-toggle.is-visible .icon-visible {
            display: inline-flex;
        }
    </style>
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
                                <div class="input-group">
                                    <input
                                        id="password"
                                        type="password"
                                        name="password"
                                        class="form-control"
                                        minlength="12"
                                        autocomplete="new-password"
                                        required
                                    >
                                    <button
                                        class="btn password-toggle"
                                        type="button"
                                        data-password-toggle="password"
                                        aria-label="Show new password"
                                        aria-controls="password"
                                    >
                                        <span class="password-toggle-icon icon-hidden" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" fill="none">
                                                <path d="M3 3L21 21" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                                <path d="M10.6 10.7A2 2 0 0 0 13.3 13.4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                                <path d="M9.9 5.2A8.8 8.8 0 0 1 12 5C17 5 20.5 9 22 12C21.5 13 20.6 14.3 19.4 15.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                <path d="M6.2 6.7C4.2 8.1 2.8 10.1 2 12C3.5 15 7 19 12 19C13.5 19 14.9 18.6 16.1 17.9" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                        </span>
                                        <span class="password-toggle-icon icon-visible" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" fill="none">
                                                <path d="M2 12C3.5 9 7 5 12 5C17 5 20.5 9 22 12C20.5 15 17 19 12 19C7 19 3.5 15 2 12Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                                                <path d="M12 15A3 3 0 1 0 12 9A3 3 0 0 0 12 15Z" stroke="currentColor" stroke-width="2"/>
                                            </svg>
                                        </span>
                                    </button>
                                </div>
                                <div class="form-text">Use 12+ characters with uppercase, lowercase, a number, and a symbol.</div>
                            </div>

                            <div class="mb-4">
                                <label for="password_confirmation" class="form-label">Confirm New Password</label>
                                <div class="input-group">
                                    <input
                                        id="password_confirmation"
                                        type="password"
                                        name="password_confirmation"
                                        class="form-control"
                                        minlength="12"
                                        autocomplete="new-password"
                                        required
                                    >
                                    <button
                                        class="btn password-toggle"
                                        type="button"
                                        data-password-toggle="password_confirmation"
                                        aria-label="Show password confirmation"
                                        aria-controls="password_confirmation"
                                    >
                                        <span class="password-toggle-icon icon-hidden" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" fill="none">
                                                <path d="M3 3L21 21" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                                <path d="M10.6 10.7A2 2 0 0 0 13.3 13.4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                                <path d="M9.9 5.2A8.8 8.8 0 0 1 12 5C17 5 20.5 9 22 12C21.5 13 20.6 14.3 19.4 15.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                <path d="M6.2 6.7C4.2 8.1 2.8 10.1 2 12C3.5 15 7 19 12 19C13.5 19 14.9 18.6 16.1 17.9" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                        </span>
                                        <span class="password-toggle-icon icon-visible" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" fill="none">
                                                <path d="M2 12C3.5 9 7 5 12 5C17 5 20.5 9 22 12C20.5 15 17 19 12 19C7 19 3.5 15 2 12Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                                                <path d="M12 15A3 3 0 1 0 12 9A3 3 0 0 0 12 15Z" stroke="currentColor" stroke-width="2"/>
                                            </svg>
                                        </span>
                                    </button>
                                </div>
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
    <script>
        document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
            button.addEventListener('click', function () {
                var input = document.getElementById(button.getAttribute('data-password-toggle'));

                if (!input) {
                    return;
                }

                var showPassword = input.type === 'password';
                input.type = showPassword ? 'text' : 'password';
                button.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
                button.classList.toggle('is-visible', showPassword);
            });
        });
    </script>
    @include('partials.submit-guard')
</body>
</html>
