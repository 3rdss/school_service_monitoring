<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log In</title>
    @include('partials.brand-head')
    @vite('resources/js/app.js')
    <style>
        :root {
            --site-green: #14532d;
            --site-green-mid: #1f6b43;
            --site-green-soft: #ecfdf5;
            --site-gold: #f4c542;
            --site-blue: #2563eb;
            --site-line: #dfe8e3;
        }

        body {
            min-height: 100vh;
            background:
                linear-gradient(135deg, rgba(236, 253, 245, .96), rgba(248, 250, 252, .96)),
                #f5f8f6;
            color: #17211b;
        }

        .auth-shell {
            min-height: 100vh;
        }

        .identity-panel,
        .login-card {
            border: 0;
            border-radius: 1rem;
            box-shadow: 0 14px 34px rgba(20, 83, 45, .10);
        }

        .identity-panel {
            color: #ffffff;
            background:
                linear-gradient(135deg, rgba(20, 83, 45, .96), rgba(31, 107, 67, .94)),
                var(--site-green);
        }

        .gold-badge {
            color: #ffffff;
            background: rgba(244, 197, 66, .18);
            border: 1px solid rgba(244, 197, 66, .72);
        }

        .system-mark {
            width: 54px;
            height: 54px;
        }

        .btn-system-green {
            color: #ffffff;
            background: var(--site-green);
            border-color: var(--site-green);
        }

        .btn-system-green:hover {
            color: #ffffff;
            background: #0f3f23;
            border-color: #0f3f23;
        }

        .btn-system-green:disabled {
            color: #ffffff;
            background: var(--site-green);
            border-color: var(--site-green);
            opacity: .85;
            cursor: wait;
        }

        .password-toggle {
            min-width: 54px;
            color: #5f6368;
            background: #ffffff;
            border-color: #dee2e6;
            border-left: 0;
        }

        .password-toggle:hover,
        .password-toggle:focus {
            color: #14532d;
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

        .login-password-input::-ms-reveal,
        .login-password-input::-ms-clear {
            display: none;
        }

        @media (max-width: 767.98px) {
            .auth-shell {
                min-height: auto;
                padding-top: 1rem !important;
                padding-bottom: 1rem !important;
            }

            .identity-panel,
            .login-card {
                border-radius: 14px;
            }

            .identity-panel {
                padding: 1rem !important;
            }

            .identity-panel .display-6 {
                font-size: 1.75rem;
                line-height: 1.15;
            }

            .identity-panel .lead {
                font-size: 1rem;
            }

            .system-mark {
                width: 46px;
                height: 46px;
                margin-bottom: 1rem !important;
            }

            .identity-panel .mt-5 {
                margin-top: 1.25rem !important;
            }

            .login-card .card-body {
                padding: 1rem !important;
            }

            .login-card h2.h1 {
                font-size: 1.9rem;
            }

            .form-control-lg,
            .input-group-lg > .form-control,
            .input-group-lg > .btn {
                min-height: 46px;
                font-size: 1rem;
            }

            .password-toggle {
                min-width: 50px;
            }

            .d-flex.justify-content-between.align-items-center {
                align-items: stretch !important;
                flex-direction: column;
            }

            .d-flex.justify-content-between.align-items-center .btn {
                min-height: 42px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }

            h1,
            h2,
            .fw-bold {
                overflow-wrap: anywhere;
            }
        }
    </style>
</head>
<body>
    <main class="auth-shell d-flex align-items-center py-5">
        <div class="container">
            <div class="row justify-content-center align-items-stretch g-4">
                <div class="col-lg-5">
                    <section class="identity-panel h-100 p-4 p-lg-5 d-flex flex-column justify-content-between">
                        <div>
                            @include('partials.brand-logo', ['size' => 88, 'class' => 'system-mark mb-4'])
                            <span class="badge rounded-pill gold-badge px-3 py-2 mb-3">
                                Company School Transport
                            </span>
                            <h1 class="display-6 fw-bold mb-3">School Service Monitoring</h1>
                            <p class="lead opacity-75 mb-0">
                                Log in to access your assigned dashboard for transport monitoring, approvals, trips, boarding, or live tracking.
                            </p>
                        </div>

                        <div class="border-top border-white border-opacity-25 mt-5 pt-4 small opacity-75">
                            Use your approved account to access the dashboard and transport tools assigned to your role.
                        </div>
                    </section>
                </div>

                <div class="col-lg-5">
                    <div class="card login-card h-100">
                        <div class="card-body p-4 p-md-5">
                            <div class="mb-4">
                                <span class="badge rounded-pill text-bg-success px-3 py-2 mb-3">Secure Log In</span>
                                <h2 class="h1 fw-bold mb-2">Welcome Back</h2>
                                <p class="text-muted mb-0">Enter your account credentials to continue.</p>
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

                            @if (session('email_unconfirmed'))
                                {{-- Shown after a login is blocked for an unconfirmed email, or a confirmation link fails. --}}
                                <form method="POST" action="{{ route('account.verification.resend') }}" class="border rounded-3 p-3 mb-3 bg-light" data-submit-guard="true" data-resend-confirmation-form>
                                    @csrf
                                    <label for="resend_email" class="form-label fw-semibold small mb-1">Resend confirmation email</label>
                                    <div class="d-flex flex-column flex-sm-row gap-2">
                                        <input type="email" name="email" id="resend_email" class="form-control" value="{{ old('email') }}" autocomplete="email" required>
                                        <button type="submit" class="btn btn-outline-success flex-shrink-0" data-submitting-text="Sending...">Resend</button>
                                    </div>
                                    <div class="form-text">We will email a new Confirm Email link if this address still needs it.</div>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('login') }}" id="login-form" data-submit-guard="true">
                                @csrf

                                <div class="mb-3">
                                    <label for="email" class="form-label fw-semibold">Email</label>
                                    <input
                                        id="email"
                                        type="email"
                                        name="email"
                                        class="form-control form-control-lg"
                                        value="{{ old('email') }}"
                                        required
                                        autofocus
                                        autocomplete="username"
                                    >
                                </div>

                                <div class="mb-3">
                                    <label for="password" class="form-label fw-semibold">Password</label>
                                    <div class="input-group input-group-lg">
                                        <input
                                            id="password"
                                            type="password"
                                            name="password"
                                            class="form-control login-password-input"
                                            required
                                            autocomplete="current-password"
                                        >
                                        <button
                                            class="btn password-toggle d-none"
                                            type="button"
                                            data-password-toggle="password"
                                            aria-label="Show password"
                                            aria-controls="password"
                                            aria-hidden="true"
                                            tabindex="-1"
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
                                    <div class="form-text">
                                        For security, repeated failed login attempts are temporarily limited.
                                    </div>
                                </div>

                                <div class="form-check mb-4">
                                    <input
                                        class="form-check-input"
                                        type="checkbox"
                                        name="remember"
                                        id="remember_me"
                                    >
                                    <label class="form-check-label" for="remember_me">
                                        Remember me
                                    </label>
                                </div>

                                <div class="d-grid gap-2 mb-3">
                                    <button type="submit" id="login-submit-btn" class="btn btn-system-green btn-lg" data-submitting-text="Logging in...">
                                        Log In
                                    </button>
                                </div>

                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    @if (Route::has('password.request'))
                                        <a class="text-decoration-none" href="{{ route('password.request') }}">
                                            Forgot your password?
                                        </a>
                                    @endif

                                    <a href="{{ url('/') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                                        Back to Home
                                    </a>
                                </div>

                                <p class="small text-center text-muted mt-4 mb-0">
                                    <a href="{{ route('privacy.agreement') }}" class="link-primary text-decoration-underline">
                                        Privacy Notice & User Agreement
                                    </a>
                                </p>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    @include('partials.submit-guard')
    <script>
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                window.location.reload();
            }
        });

        /* Prevent repeated mobile taps from submitting the same login twice. */
        (function () {
            var form = document.getElementById('login-form');
            var emailInput = document.getElementById('email');
            var submitBtn = document.getElementById('login-submit-btn');
            var isSubmitting = false;

            if (!form || !submitBtn) {
                return;
            }

            function normalizeEmail() {
                if (emailInput) {
                    emailInput.value = emailInput.value.trim().toLowerCase();
                }
            }

            emailInput?.addEventListener('blur', normalizeEmail);

            form.addEventListener('submit', function (event) {
                normalizeEmail();

                if (isSubmitting) {
                    event.preventDefault();
                    return;
                }

                if (!form.checkValidity()) {
                    return;
                }

                isSubmitting = true;
                submitBtn.disabled = true;
                submitBtn.setAttribute('aria-busy', 'true');
                submitBtn.textContent = 'Logging in...';
            });
        })();

        /* ── Password visibility toggle (existing) ── */
        document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
            var input = document.getElementById(button.getAttribute('data-password-toggle'));

            function syncPasswordToggle() {
                if (!input) {
                    return;
                }

                var hasValue = input.value.length > 0;
                button.classList.toggle('d-none', !hasValue);
                button.setAttribute('aria-hidden', hasValue ? 'false' : 'true');
                button.tabIndex = hasValue ? 0 : -1;

                if (!hasValue) {
                    input.type = 'password';
                    button.classList.remove('is-visible');
                    button.setAttribute('aria-label', 'Show password');
                }
            }

            syncPasswordToggle();

            if (input) {
                input.addEventListener('input', syncPasswordToggle);
            }

            button.addEventListener('click', function () {
                if (!input) {
                    return;
                }

                var showPassword = input.type === 'password';
                input.type = showPassword ? 'text' : 'password';
                button.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
                button.classList.toggle('is-visible', showPassword);
            });
        });

        /* ── Live lockout countdown + button disable ── */
        (function () {
            var alertEl = document.querySelector('.alert-danger');
            if (!alertEl) return;

            var alertText = alertEl.textContent || '';
            var match = alertText.match(/try again in (\d+) second/i);
            if (!match) return;

            var remaining = parseInt(match[1], 10);
            if (isNaN(remaining) || remaining <= 0) return;

            // Find the visible element that contains the throttle message.
            var targetMessage = null;
            var items = alertEl.querySelectorAll('li');
            items.forEach(function (li) {
                if (/try again in \d+ seconds/i.test(li.textContent)) {
                    targetMessage = li;
                } else if (/try again in \d+ second/i.test(li.textContent)) {
                    targetMessage = li;
                }
            });

            if (!targetMessage) {
                var singleMessage = alertEl.querySelector('[data-error-message]');

                if (singleMessage && /try again in \d+ second/i.test(singleMessage.textContent)) {
                    targetMessage = singleMessage;
                }
            }

            if (!targetMessage) return;

            var submitBtn = document.getElementById('login-submit-btn');
            if (submitBtn) {
                submitBtn.disabled = true;
            }

            var timer = setInterval(function () {
                remaining--;

                if (remaining > 0) {
                    targetMessage.textContent = 'Too many login attempts. Please try again in ' + remaining + ' second' + (remaining === 1 ? '' : 's') + '.';
                } else {
                    clearInterval(timer);
                    targetMessage.textContent = 'The waiting period has ended. You may now attempt to log in.';
                    alertEl.classList.remove('alert-danger');
                    alertEl.classList.add('alert-info');

                    if (submitBtn) {
                        submitBtn.disabled = false;
                    }
                }
            }, 1000);
        })();
    </script>
</body>
</html>
