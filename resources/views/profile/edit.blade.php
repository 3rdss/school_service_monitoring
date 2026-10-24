<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Settings</title>
    @include('partials.brand-head')
    @vite('resources/js/app.js')
    @if (auth()->user()->role === 'student')
        @include('student.partials.navigation-styles')
    @elseif (auth()->user()->role === 'driver')
        @include('driver.partials.navigation-styles')
    @elseif (auth()->user()->role === 'parent')
        @include('parent.partials.navigation-styles')
    @elseif (auth()->user()->role === 'admin')
        @include('admin.partials.navigation-styles')
    @endif
    <style>
        .profile-page {
            min-height: 100vh;
            color: #111827;
            background:
                radial-gradient(circle at top left, rgba(15, 23, 42, .05), transparent 30rem),
                #f8fafc;
        }

        .profile-navbar {
            background: #202428;
        }

        .profile-navbar-inner,
        .profile-shell {
            max-width: 1320px;
        }

        .profile-navbar-inner {
            min-height: 56px;
            padding-right: .75rem;
            padding-left: .75rem;
        }

        .profile-navbar .navbar-brand {
            font-size: 1.35rem;
            line-height: 1.2;
            letter-spacing: 0;
        }

        .profile-navbar .navbar-brand > span {
            padding-bottom: .08rem;
            overflow: visible;
        }

        .profile-page .btn-outline-light {
            border-radius: 999px;
            padding-left: .95rem;
            padding-right: .95rem;
        }

        .profile-page main.container {
            padding-top: 2rem !important;
            padding-bottom: 2.5rem !important;
        }

        .profile-page-title {
            color: #111827;
        }

        .profile-card {
            border: 1px solid rgba(15, 23, 42, .08) !important;
            border-radius: 16px;
            box-shadow: 0 .75rem 1.5rem rgba(15, 23, 42, .08) !important;
            height: 100%;
        }

        .profile-card .card-body {
            padding: 1.5rem;
        }

        .profile-card-heading {
            letter-spacing: 0;
        }

        .profile-password-content {
            max-width: 760px;
        }

        .profile-page .form-label {
            font-weight: 600;
            color: #1f2937;
        }

        .profile-page .form-control {
            min-height: 46px;
            border-radius: 10px;
        }

        .profile-page .input-group .form-control {
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }

        .password-toggle {
            min-width: 54px;
            color: #5f6368;
            background: #ffffff;
            border-color: #dee2e6;
            border-left: 0;
            border-top-right-radius: 10px;
            border-bottom-right-radius: 10px;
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

        .profile-action-btn {
            border-radius: 999px;
            font-weight: 700;
            min-height: 44px;
            padding-left: 1.1rem;
            padding-right: 1.1rem;
        }

        @media (max-width: 767.98px) {
            .profile-navbar .container {
                align-items: flex-start;
                gap: .75rem;
            }

            .profile-navbar .navbar-brand {
                max-width: 100%;
                line-height: 1.1;
            }

            .profile-navbar .ms-auto {
                width: 100%;
                justify-content: flex-end;
                flex-wrap: wrap;
                margin-left: 0 !important;
            }

            .profile-page main.container {
                padding-top: 1rem !important;
                padding-bottom: 1.5rem !important;
            }

            .profile-card {
                border-radius: 14px;
            }

            .profile-card .card-body {
                padding: 1rem;
            }

            .profile-action-btn {
                width: 100%;
            }
        }
    </style>
</head>
<body class="bg-light profile-page {{ auth()->user()->role === 'student' ? 'student-authenticated-page' : (auth()->user()->role === 'driver' ? 'driver-authenticated-page' : (auth()->user()->role === 'parent' ? 'parent-authenticated-page' : (auth()->user()->role === 'admin' ? 'company-admin-authenticated-page' : ''))) }}">
    @if (auth()->user()->role === 'super_admin')
        @include('superadmin.partials.navigation', ['pageLabel' => 'Profile'])
    @elseif (auth()->user()->role === 'student')
        @include('student.partials.navigation', ['pageLabel' => 'Profile'])
    @elseif (auth()->user()->role === 'driver')
        @include('driver.partials.navigation', ['pageLabel' => 'Profile'])
    @elseif (auth()->user()->role === 'parent')
        @include('parent.partials.navigation', ['pageLabel' => 'Profile'])
    @elseif (auth()->user()->role === 'admin')
        @include('admin.partials.navigation', ['pageLabel' => 'Profile'])
    @endif

    @unless (in_array(auth()->user()->role, ['super_admin', 'student', 'driver', 'parent', 'admin'], true))
    <nav class="navbar navbar-expand-lg navbar-dark profile-navbar shadow-sm">
        <div class="container profile-navbar-inner">
            <a class="navbar-brand fw-semibold d-inline-flex align-items-center gap-2 min-w-0" href="{{ route('dashboard') }}">
                @include('partials.brand-logo', ['size' => 40, 'class' => 'flex-shrink-0', 'alt' => ''])
                <span class="text-truncate">School Service Monitoring</span>
            </a>

            <div class="ms-auto d-flex align-items-center gap-2">
                <a href="{{ route('dashboard') }}" class="btn btn-outline-light btn-sm">Dashboard</a>

                <form method="POST" action="{{ route('logout') }}" class="mb-0" data-submit-guard="true">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm" data-submitting-text="Logging out...">Log Out</button>
                </form>
            </div>
        </div>
    </nav>
    @endunless

    <main class="container py-5">
        <div class="profile-shell mx-auto">
            <div class="mb-4">
                <h1 class="h3 fw-bold mb-1 profile-page-title">Profile Settings</h1>
                <p class="text-muted mb-0">Manage your account information and password.</p>
            </div>

            @if (session('status') === 'profile-updated')
                <div class="alert alert-success shadow-sm">
                    Profile updated successfully.
                </div>
            @endif

            @if (session('status') === 'password-updated')
                <div class="alert alert-success shadow-sm">
                    Password updated successfully.
                </div>
            @endif

            <div class="row g-4 align-items-start">
                <div class="col-12">
                    <div class="card profile-card border-0">
                        <div class="card-body p-4">
                            <h2 class="h4 fw-bold mb-2 profile-card-heading">Update Profile Information</h2>
                            <p class="text-muted mb-4">Keep your name and email address current.</p>

                            @if ($errors->updateProfileInformation->any())
                                <div class="alert alert-danger">
                                    @if ($errors->updateProfileInformation->count() === 1)
                                        <div>{{ $errors->updateProfileInformation->first() }}</div>
                                    @else
                                        <ul class="mb-0">
                                            @foreach ($errors->updateProfileInformation->all() as $error)
                                                <li>{{ $error }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            @endif

                            @if (!$user->first_name || !$user->last_name)
                                <div class="alert alert-info" role="status">
                                    <strong>Current name:</strong> {{ $user->name }}
                                    <div class="small mt-1">Your existing name was not split automatically. Enter your First Name and Last Name below when saving your profile.</div>
                                </div>
                            @endif

                            <form method="post" action="{{ route('profile.update') }}" data-submit-guard="true" data-registration-form novalidate>
                                @csrf
                                @method('patch')

                                <div class="row g-3 mb-2">
                                    @php
                                        $profileNameFields = [
                                            ['name' => 'first_name', 'label' => 'First Name', 'autocomplete' => 'given-name', 'classes' => 'col-12 col-md-6 col-xl-4', 'required' => true],
                                            ['name' => 'middle_name', 'label' => 'Middle Name', 'autocomplete' => 'additional-name', 'classes' => 'col-12 col-md-6 col-xl-3', 'required' => false],
                                            ['name' => 'last_name', 'label' => 'Last Name', 'autocomplete' => 'family-name', 'classes' => 'col-12 col-md-8 col-xl-3', 'required' => true],
                                            ['name' => 'suffix', 'label' => 'Suffix', 'autocomplete' => 'honorific-suffix', 'classes' => 'col-12 col-md-4 col-xl-2', 'required' => false],
                                        ];
                                    @endphp

                                    @foreach ($profileNameFields as $field)
                                        <div class="{{ $field['classes'] }}">
                                            <label for="profile_{{ $field['name'] }}" class="form-label">
                                                {{ $field['label'] }}
                                                @if (!$field['required'])
                                                    <span class="fw-normal text-muted">(Optional)</span>
                                                @endif
                                            </label>
                                            <input
                                                id="profile_{{ $field['name'] }}"
                                                name="{{ $field['name'] }}"
                                                type="text"
                                                class="form-control {{ $errors->updateProfileInformation->has($field['name']) ? 'is-invalid' : '' }}"
                                                value="{{ old($field['name'], $user->{$field['name']}) }}"
                                                autocomplete="{{ $field['autocomplete'] }}"
                                                @if ($field['name'] === 'suffix') placeholder="Jr., Sr., II, III" @endif
                                                @if ($field['required']) required @endif
                                                aria-describedby="profile_{{ $field['name'] }}_error"
                                            >
                                            @if ($errors->updateProfileInformation->has($field['name']))
                                                <div id="profile_{{ $field['name'] }}_error" class="invalid-feedback">
                                                    {{ $errors->updateProfileInformation->first($field['name']) }}
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>

                                <p class="form-text mb-3"><strong>Name guidance:</strong> Middle Name may be your full middle name or an initial (for example, C.). Leave Middle Name and Suffix blank if not applicable.</p>

                                <div class="mb-4">
                                    <label for="email" class="form-label">Email</label>
                                    <input
                                        id="email"
                                        name="email"
                                        type="email"
                                        class="form-control {{ $errors->updateProfileInformation->has('email') ? 'is-invalid' : '' }}"
                                        value="{{ $user->role === 'admin' ? $user->email : old('email', $user->email) }}"
                                        data-email-availability-scope="account"
                                        data-current-email="{{ $user->email }}"
                                        autocomplete="email"
                                        required
                                        @if ($user->role === 'admin') readonly aria-describedby="profile_email_admin_note" @else aria-describedby="profile_email_error" @endif
                                    >
                                    @if ($user->role === 'admin')
                                        <div id="profile_email_admin_note" class="form-text">To change your email address, ask the Super Admin. A new confirmation email will be sent to the new address.</div>
                                    @endif
                                    @if ($errors->updateProfileInformation->has('email'))
                                        <div id="profile_email_error" class="invalid-feedback">
                                            {{ $errors->updateProfileInformation->first('email') }}
                                        </div>
                                    @endif
                                </div>

                                <button type="submit" class="btn btn-primary profile-action-btn">
                                    Save Profile
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <div class="card profile-card border-0">
                        <div class="card-body p-4">
                            <div class="profile-password-content">
                                <h2 class="h4 fw-bold mb-2 profile-card-heading">Update Password</h2>
                                <p class="text-muted mb-4">Use a strong password to keep your account secure.</p>

                                @if ($errors->updatePassword->any())
                                    <div class="alert alert-danger">
                                        @if ($errors->updatePassword->count() === 1)
                                            <div>{{ $errors->updatePassword->first() }}</div>
                                        @else
                                            <ul class="mb-0">
                                                @foreach ($errors->updatePassword->all() as $error)
                                                    <li>{{ $error }}</li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </div>
                                @endif

                                <form method="post" action="{{ route('password.update') }}" data-submit-guard="true">
                                @csrf
                                @method('put')

                                <div class="mb-3">
                                    <label for="update_password_current_password" class="form-label">Current Password</label>
                                    <div class="input-group">
                                        <input
                                            id="update_password_current_password"
                                            name="current_password"
                                            type="password"
                                            class="form-control"
                                            autocomplete="current-password"
                                        >
                                        <button
                                            class="btn password-toggle"
                                            type="button"
                                            data-password-toggle="update_password_current_password"
                                            aria-label="Show current password"
                                            aria-controls="update_password_current_password"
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

                                <div class="mb-3">
                                    <label for="update_password_password" class="form-label">New Password</label>
                                    <div class="input-group">
                                        <input
                                            id="update_password_password"
                                            name="password"
                                            type="password"
                                            class="form-control"
                                            minlength="12"
                                            autocomplete="new-password"
                                        >
                                        <button
                                            class="btn password-toggle"
                                            type="button"
                                            data-password-toggle="update_password_password"
                                            aria-label="Show new password"
                                            aria-controls="update_password_password"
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
                                    <label for="update_password_password_confirmation" class="form-label">Confirm New Password</label>
                                    <div class="input-group">
                                        <input
                                            id="update_password_password_confirmation"
                                            name="password_confirmation"
                                            type="password"
                                            class="form-control"
                                            minlength="12"
                                            autocomplete="new-password"
                                        >
                                        <button
                                            class="btn password-toggle"
                                            type="button"
                                            data-password-toggle="update_password_password_confirmation"
                                            aria-label="Show password confirmation"
                                            aria-controls="update_password_password_confirmation"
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

                                <button type="submit" class="btn btn-dark profile-action-btn" data-submitting-text="Changing...">
                                    Change Password
                                </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </main>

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
    @include('partials.toast-notifications')
    @include('partials.fcm-init')
    @include('partials.submit-guard')
    @include('partials.registration-client-validation')
</body>
</html>
