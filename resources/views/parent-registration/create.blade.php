<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parent Registration</title>
    @include('partials.brand-head')
    @vite('resources/js/app.js')
    <style>
        :root {
            --site-green: #14532d;
            --site-green-mid: #1f6b43;
            --site-green-soft: #ecfdf5;
            --site-gold: #f4c542;
            --site-blue: #2563eb;
            --site-blue-soft: #eff6ff;
            --site-line: #dfe8e3;
        }

        body {
            background:
                linear-gradient(135deg, rgba(236, 253, 245, .94), rgba(248, 250, 252, .96)),
                #f5f8f6;
            color: #17211b;
        }

        .registration-shell {
            max-width: 1040px;
        }

        .site-nav,
        .registration-hero,
        .registration-card {
            border: 0;
            border-radius: 1rem;
            box-shadow: 0 14px 34px rgba(20, 83, 45, .10);
        }

        .site-nav {
            background: #ffffff;
        }

        .brand-mark {
            width: 52px;
            height: 52px;
        }

        .registration-hero {
            border-left: 8px solid var(--site-green);
            background:
                linear-gradient(135deg, rgba(236, 253, 245, .98), rgba(255, 255, 255, .96)),
                #ffffff;
        }

        .section-title {
            color: var(--site-green);
            font-size: .82rem;
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        .section-panel {
            border: 1px solid var(--site-line);
            border-radius: 1rem;
            background: #ffffff;
        }

        .accent-badge {
            color: #664b00;
            background: rgba(244, 197, 66, .22);
            border: 1px solid rgba(244, 197, 66, .42);
        }

        .info-badge {
            color: #174ea6;
            background: var(--site-blue-soft);
            border: 1px solid rgba(37, 99, 235, .18);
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

        .guidance-panel {
            height: 100%;
            background: linear-gradient(135deg, rgba(236, 253, 245, .95), rgba(239, 246, 255, .70));
            border: 1px solid var(--site-line);
            border-radius: .9rem;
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

        @media (max-width: 767.98px) {
            .registration-shell {
                padding-top: 1rem !important;
                padding-bottom: 1.5rem !important;
            }

            .site-nav,
            .registration-hero,
            .registration-card,
            .section-panel,
            .guidance-panel {
                border-radius: 14px;
            }

            .site-nav {
                padding: 1rem !important;
                align-items: stretch !important;
            }

            .site-nav .d-flex.align-items-center {
                align-items: flex-start !important;
            }

            .site-nav .btn {
                width: 100%;
                min-height: 42px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }

            .brand-mark {
                width: 52px;
                height: 52px;
                flex: 0 0 52px;
            }

            .registration-hero {
                padding: 1rem !important;
                border-left-width: 6px;
                margin-bottom: 1rem !important;
            }

            .registration-hero .display-6 {
                font-size: 1.75rem;
                line-height: 1.15;
            }

            .registration-card .card-body,
            .registration-card .card-body.p-4,
            .registration-card .card-body.p-md-5 {
                padding: 1rem !important;
            }

            .section-panel {
                padding: 1rem !important;
                margin-bottom: 1rem !important;
            }

            .guidance-panel {
                padding: 1rem !important;
            }

            .row.g-3 {
                --bs-gutter-y: .9rem;
                --bs-gutter-x: .9rem;
            }

            .form-control-lg,
            .form-select-lg,
            .input-group-lg > .form-control,
            .input-group-lg > .btn {
                min-height: 46px;
                font-size: 1rem;
            }

            .password-toggle {
                min-width: 50px;
            }

            .form-text,
            .form-label,
            .guidance-panel {
                overflow-wrap: anywhere;
            }

            .d-grid .btn {
                min-height: 46px;
            }

            h1,
            .fw-bold,
            .fw-semibold {
                overflow-wrap: anywhere;
            }
        }
    </style>
</head>
<body>
    <div class="container registration-shell py-4 py-lg-5">
        <nav class="site-nav px-4 py-3 mb-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                @include('partials.brand-logo', ['size' => 52, 'class' => 'brand-mark', 'alt' => ''])
                <div>
                    <div class="fw-bold">School Service Monitoring</div>
                    <div class="small text-muted">Company transport registration</div>
                </div>
            </div>
            <a href="{{ url('/') }}" class="btn btn-outline-success rounded-pill px-4">
                Back to Home
            </a>
        </nav>

        <section class="registration-hero p-4 p-lg-5 mb-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                <div>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <span class="badge rounded-pill accent-badge px-3 py-2">Guardian Access Request</span>
                        <span class="badge rounded-pill info-badge px-3 py-2">Linked Student Monitoring</span>
                    </div>
                    <h1 class="display-6 fw-bold mb-2">Parent Registration</h1>
                    <p class="text-muted mb-0">
                        Request guardian access to view read-only transport updates for your linked student.
                    </p>
                </div>
            </div>
        </section>

        <div class="card registration-card">
            <div class="card-body p-4 p-md-5">
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        @if ($errors->count() === 1)
                            <div>{{ $errors->first() }}</div>
                        @else
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        @endif
                        <div class="small mt-2">
                            Your other details were kept. For security, please enter the password again and reselect the proof document.
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('parent.register.store') }}" enctype="multipart/form-data" data-registration-form data-submit-guard="true" novalidate>
                    @csrf

                    <section class="section-panel p-4 mb-4">
                        <div class="section-title mb-3">Parent Information</div>
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="barangay_id" class="form-label fw-semibold">Company</label>
                                <select name="barangay_id" id="barangay_id" class="form-select form-select-lg" required>
                                    <option value="">-- Select Company --</option>
                                    @foreach ($barangays as $barangay)
                                        <option value="{{ $barangay->id }}" {{ old('barangay_id') == $barangay->id ? 'selected' : '' }}>
                                            {{ $barangay->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12 col-md-6 col-xl-4">
                                <label for="first_name" class="form-label fw-semibold">First Name</label>
                                <input
                                    type="text"
                                    name="first_name"
                                    id="first_name"
                                    class="form-control form-control-lg @error('first_name') is-invalid @enderror"
                                    value="{{ old('first_name') }}"
                                    autocomplete="given-name"
                                    aria-describedby="first_name_error"
                                    required
                                >
                                @error('first_name')
                                    <div id="first_name_error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 col-md-6 col-xl-3">
                                <label for="middle_name" class="form-label fw-semibold">Middle Name <span class="text-muted fw-normal">(Optional)</span></label>
                                <input
                                    type="text"
                                    name="middle_name"
                                    id="middle_name"
                                    class="form-control form-control-lg @error('middle_name') is-invalid @enderror"
                                    value="{{ old('middle_name') }}"
                                    autocomplete="additional-name"
                                    aria-describedby="middle_name_help middle_name_error"
                                >
                                @error('middle_name')
                                    <div id="middle_name_error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div id="middle_name_help" class="form-text">Full middle name or initial, for example C.</div>
                            </div>

                            <div class="col-12 col-md-8 col-xl-3">
                                <label for="last_name" class="form-label fw-semibold">Last Name</label>
                                <input
                                    type="text"
                                    name="last_name"
                                    id="last_name"
                                    class="form-control form-control-lg @error('last_name') is-invalid @enderror"
                                    value="{{ old('last_name') }}"
                                    autocomplete="family-name"
                                    aria-describedby="last_name_error"
                                    required
                                >
                                @error('last_name')
                                    <div id="last_name_error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 col-md-4 col-xl-2">
                                <label for="suffix" class="form-label fw-semibold">Suffix <span class="text-muted fw-normal">(Optional)</span></label>
                                <input
                                    type="text"
                                    name="suffix"
                                    id="suffix"
                                    class="form-control form-control-lg @error('suffix') is-invalid @enderror"
                                    value="{{ old('suffix') }}"
                                    placeholder="Jr., Sr., II, III"
                                    autocomplete="honorific-suffix"
                                    aria-describedby="suffix_error"
                                >
                                @error('suffix')
                                    <div id="suffix_error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12">
                                <label for="contact_number" class="form-label fw-semibold">Contact Number</label>
                                <input
                                    type="text"
                                    name="contact_number"
                                    id="contact_number"
                                    class="form-control form-control-lg"
                                    value="{{ old('contact_number') }}"
                                    placeholder="09XXXXXXXXX"
                                    pattern="09[0-9]{9}"
                                    maxlength="20"
                                    inputmode="tel"
                                    required
                                >
                                <div class="form-text">Must start with 09 and be exactly 11 digits.</div>
                            </div>

                            <div class="col-md-6">
                                <div class="guidance-panel p-3 p-lg-4">
                                    <div class="fw-bold text-success mb-2">Guardian Access</div>
                                    <p class="small text-muted mb-2">
                                        This account will be linked to a registered student and reviewed by the Company Admin.
                                    </p>
                                    <ul class="small text-muted mb-0 ps-3">
                                        <li>Select the same Company as the linked student.</li>
                                        <li>Make sure the student ID number matches the student record.</li>
                                        <li>Approved parent accounts receive read-only transport updates.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="section-panel p-4 mb-4">
                        <div class="section-title mb-3">Account Information</div>
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="email" class="form-label fw-semibold">Email Address</label>
                                <input
                                    type="email"
                                    name="email"
                                    id="email"
                                    class="form-control form-control-lg @error('email') is-invalid @enderror"
                                    value="{{ old('email') }}"
                                    placeholder="juan@example.com"
                                    data-email-availability-scope="parent"
                                    maxlength="255"
                                    autocomplete="email"
                                    aria-describedby="email_error"
                                    required
                                >
                                @error('email')
                                    <div id="email_error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="password" class="form-label fw-semibold">Password</label>
                                <div class="input-group input-group-lg">
                                    <input
                                        type="password"
                                        name="password"
                                        id="password"
                                        class="form-control"
                                        minlength="12"
                                        aria-describedby="passwordHelp passwordClientError"
                                        required
                                    >
                                    <button
                                        class="btn password-toggle"
                                        type="button"
                                        data-password-toggle="password"
                                        aria-label="Show password"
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
                                <div class="form-text" id="passwordHelp">Use 12 or more characters with uppercase, lowercase, a number, and a symbol.</div>
                                <div class="small text-danger mt-1 d-none" id="passwordClientError" role="alert">
                                    Use 12 or more characters with uppercase, lowercase, a number, and a symbol.
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="password_confirmation" class="form-label fw-semibold">Confirm Password</label>
                                <div class="input-group input-group-lg">
                                    <input
                                        type="password"
                                        name="password_confirmation"
                                        id="password_confirmation"
                                        class="form-control"
                                        minlength="12"
                                        aria-describedby="passwordConfirmationClientError"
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
                                <div class="small text-danger mt-1 d-none" id="passwordConfirmationClientError" role="alert">
                                    Passwords do not match.
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="section-panel p-4 mb-4">
                        <div class="section-title mb-3">Linked Student Information</div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="student_id_number" class="form-label fw-semibold">Student ID Number</label>
                                <input
                                    type="text"
                                    name="student_id_number"
                                    id="student_id_number"
                                    class="form-control form-control-lg"
                                    value="{{ old('student_id_number') }}"
                                    placeholder="Example: 202312345 or HS-2026-001"
                                    pattern="(?=.*[0-9])[A-Za-z0-9\-]{4,30}"
                                    minlength="4"
                                    maxlength="30"
                                    autocapitalize="characters"
                                    required
                                >
                                <div class="form-text">Enter your child's Student ID Number exactly as registered (for example 202312345 or HS-2026-001).</div>
                            </div>

                            <div class="col-md-6">
                                <label for="relationship" class="form-label fw-semibold">Relationship</label>
                                <input
                                    type="text"
                                    name="relationship"
                                    id="relationship"
                                    class="form-control form-control-lg"
                                    value="{{ old('relationship') }}"
                                    placeholder="Mother"
                                    required
                                >
                            </div>
                        </div>
                    </section>

                    <section class="section-panel p-4 mb-4">
                        <div class="section-title mb-3">Linked Student School Proof</div>
                        <label for="proof_document" class="form-label fw-semibold">Child's Student ID or Cropped COR</label>
                        <input
                            type="file"
                            name="proof_document"
                            id="proof_document"
                            class="form-control form-control-lg"
                            accept=".jpg,.jpeg,.png,.pdf"
                            data-private-file-preview data-private-file-label="linked Student school proof" data-private-file-theme="success"
                            required
                        >
                        <div class="form-text fs-6 lh-base">
                            Upload the child's <strong>Student ID</strong> or the <strong>Student General Information/header section of the COR</strong> showing the child's name and Student ID number. <strong>Crop or cover grades, subjects, units, schedules, payment details, and other unnecessary information.</strong> Allowed: JPG, JPEG, PNG, PDF. Maximum: 10MB.
                        </div>
                    </section>

                    <section class="section-panel p-4 mb-4">
                        <div class="form-check">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="privacy_terms_agreed"
                                id="privacy_terms_agreed"
                                value="1"
                                {{ old('privacy_terms_agreed') ? 'checked' : '' }}
                                required
                            >
                            <label class="form-check-label" for="privacy_terms_agreed">
                                I have read and agree to the
                            </label>
                            <button
                                type="button"
                                class="btn btn-link d-inline p-0 align-baseline"
                                data-bs-toggle="modal"
                                data-bs-target="#registrationPrivacyModal"
                            >
                                Privacy Notice & User Agreement
                            </button>.
                        </div>
                    </section>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-system-green btn-lg">
                            Submit Registration
                        </button>

                        <a href="{{ url('/') }}" class="btn btn-outline-secondary btn-lg">
                            Back to Home
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @include('privacy.partials.registration-modal')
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

        var passwordInput = document.getElementById('password');
        var passwordConfirmationInput = document.getElementById('password_confirmation');
        var passwordClientError = document.getElementById('passwordClientError');
        var passwordConfirmationClientError = document.getElementById('passwordConfirmationClientError');

        function validateMatchingPasswords() {
            if (!passwordInput || !passwordConfirmationInput) {
                return;
            }

            var passwordIsTooWeak = passwordInput.value.length > 0 && !(
                passwordInput.value.length >= 12
                && /[a-z]/.test(passwordInput.value)
                && /[A-Z]/.test(passwordInput.value)
                && /[0-9]/.test(passwordInput.value)
                && /[^A-Za-z0-9]/.test(passwordInput.value)
            );
            var passwordsDoNotMatch = passwordConfirmationInput.value.length > 0
                && passwordConfirmationInput.value !== passwordInput.value;

            passwordInput.classList.toggle('is-invalid', passwordIsTooWeak);
            passwordClientError?.classList.toggle('d-none', !passwordIsTooWeak);
            passwordConfirmationInput.classList.toggle('is-invalid', passwordsDoNotMatch);
            passwordConfirmationClientError?.classList.toggle('d-none', !passwordsDoNotMatch);
            passwordConfirmationInput.setCustomValidity(
                passwordsDoNotMatch
                    ? 'Passwords do not match.'
                    : ''
            );
        }

        passwordInput?.addEventListener('input', validateMatchingPasswords);
        passwordConfirmationInput?.addEventListener('input', validateMatchingPasswords);
    </script>
    @include('partials.submit-guard')
    @include('partials.registration-client-validation')
</body>
</html>
