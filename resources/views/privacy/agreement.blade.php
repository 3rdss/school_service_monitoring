<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy & User Agreement</title>
    @include('partials.brand-head')
    @vite('resources/js/app.js')
    @if ($useSuperAdminShell ?? false)
        {{-- Super Admin shell styles are emitted with its navigation partial. --}}
    @elseif ($useStudentShell ?? false)
        @include('student.partials.navigation-styles')
    @elseif ($useDriverShell ?? false)
        @include('driver.partials.navigation-styles')
    @elseif ($useParentShell ?? false)
        @include('parent.partials.navigation-styles')
    @elseif ($useCompanyAdminShell ?? false)
        @include('admin.partials.navigation-styles')
    @endif
    <style>
        :root {
            --site-green: #14532d;
            --site-green-mid: #1f6b43;
            --site-green-soft: #ecfdf5;
            --site-blue: #2563eb;
            --site-blue-soft: #eff6ff;
            --site-line: #dfe8e3;
            --site-ink: #17211b;
        }

        body {
            background:
                linear-gradient(135deg, rgba(236, 253, 245, .96), rgba(248, 250, 252, .98)),
                #f5f8f6;
            color: var(--site-ink);
        }

        .privacy-shell {
            max-width: 980px;
        }

        .privacy-topbar,
        .privacy-hero,
        .privacy-panel {
            border: 0;
            border-radius: 1rem;
            box-shadow: 0 14px 34px rgba(20, 83, 45, .10);
        }

        .privacy-topbar {
            background: #ffffff;
        }

        .brand-mark {
            width: 52px;
            height: 52px;
            flex: 0 0 52px;
        }

        .privacy-hero {
            border-left: 8px solid var(--site-green);
            background:
                linear-gradient(135deg, rgba(236, 253, 245, .98), rgba(255, 255, 255, .96)),
                #ffffff;
        }

        .privacy-version {
            color: #174ea6;
            background: var(--site-blue-soft);
            border: 1px solid rgba(37, 99, 235, .18);
        }

        .privacy-panel {
            background: #ffffff;
        }

        .privacy-section {
            border: 1px solid var(--site-line);
            border-radius: .9rem;
            padding: 1.25rem;
            background: #ffffff;
        }

        .privacy-section + .privacy-section {
            margin-top: 1rem;
        }

        .privacy-section-icon {
            width: 38px;
            height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: .75rem;
            color: var(--site-green);
            background: var(--site-green-soft);
            font-weight: 800;
            flex: 0 0 38px;
        }

        .privacy-section h2 {
            font-size: 1.08rem;
            color: var(--site-green);
        }

        .privacy-section p,
        .privacy-section li {
            color: #3f4b45;
            line-height: 1.7;
        }

        @media (max-width: 767.98px) {
            .privacy-shell {
                padding-top: 1rem !important;
                padding-bottom: 1.5rem !important;
            }

            .privacy-topbar,
            .privacy-hero,
            .privacy-panel,
            .privacy-section {
                border-radius: 14px;
            }

            .privacy-topbar {
                padding: 1rem !important;
                align-items: stretch !important;
            }

            .privacy-topbar .btn {
                width: 100%;
                min-height: 42px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }

            .privacy-hero {
                padding: 1.1rem !important;
                border-left-width: 6px;
            }

            .privacy-hero h1 {
                font-size: 1.85rem;
                line-height: 1.15;
                overflow-wrap: anywhere;
            }

            .privacy-panel .card-body {
                padding: 1rem !important;
            }

            .privacy-section {
                padding: 1rem;
            }
        }

        @media (max-width: 575.98px) {
            .privacy-section > .d-flex {
                display: grid !important;
                grid-template-columns: 34px minmax(0, 1fr);
                align-items: center;
                gap: .75rem !important;
            }

            .privacy-section > .d-flex > div {
                display: contents;
            }

            .privacy-section-icon {
                width: 34px;
                height: 34px;
                flex-basis: 34px;
            }

            .privacy-section h2 {
                grid-column: 2;
                line-height: 1.35;
                margin-bottom: 0 !important;
            }

            .privacy-section p,
            .privacy-section ul {
                grid-column: 1 / -1;
                margin-top: 0;
            }

            .privacy-section p,
            .privacy-section li {
                line-height: 1.65;
            }

            .privacy-section a {
                overflow-wrap: anywhere;
                word-break: break-word;
            }
        }
    </style>
</head>
<body class="{{ ($useStudentShell ?? false) ? 'student-authenticated-page' : (($useDriverShell ?? false) ? 'driver-authenticated-page' : (($useParentShell ?? false) ? 'parent-authenticated-page' : (($useCompanyAdminShell ?? false) ? 'company-admin-authenticated-page' : ''))) }}">
    @php
        $isMobileSource = request()->query('source') === 'mobile';
        $safeBackUrl = auth()->check() ? route('dashboard') : url('/');
    @endphp
    @if ($useSuperAdminShell ?? false)
        @include('superadmin.partials.navigation', ['pageLabel' => 'Privacy'])
    @elseif ($useStudentShell ?? false)
        @include('student.partials.navigation', ['pageLabel' => 'Privacy'])
    @elseif ($useDriverShell ?? false)
        @include('driver.partials.navigation', ['pageLabel' => 'Privacy'])
    @elseif ($useParentShell ?? false)
        @include('parent.partials.navigation', ['pageLabel' => 'Privacy'])
    @elseif ($useCompanyAdminShell ?? false)
        @include('admin.partials.navigation', ['pageLabel' => 'Privacy'])
    @endif
    <main class="container privacy-shell py-4 py-lg-5">
        @unless (($useSuperAdminShell ?? false) || ($useStudentShell ?? false) || ($useDriverShell ?? false) || ($useParentShell ?? false) || ($useCompanyAdminShell ?? false))
        <nav class="privacy-topbar px-4 py-3 mb-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                @include('partials.brand-logo', ['class' => 'brand-mark', 'size' => 52, 'alt' => ''])
                <div>
                    <div class="fw-bold">School Service Monitoring</div>
                    <div class="small text-muted">Privacy and agreement center</div>
                </div>
            </div>
            @if ($isMobileSource)
                <span class="small text-muted">Use Android Back or Recent Apps to return to the app.</span>
            @else
                <a href="{{ $safeBackUrl }}" class="btn btn-outline-success rounded-pill px-4">
                    {{ auth()->check() ? 'Back to Dashboard' : 'Back to Home' }}
                </a>
            @endif
        </nav>
        @endunless

        <section class="privacy-hero p-4 p-lg-5 mb-4">
            <div class="d-flex flex-column gap-3">
                <div>
                    <span class="badge rounded-pill privacy-version px-3 py-2">Version {{ $termsVersion }}</span>
                </div>
                <div>
                    <h1 class="display-6 fw-bold mb-3">Privacy Policy & User Agreement</h1>
                    <p class="text-muted fs-5 mb-0">
                        Please read this notice carefully. It explains how the School Service Monitoring System
                        handles registration data, transport activity, live tracking, notifications, and user responsibilities.
                    </p>
                </div>
            </div>
        </section>

        <div class="card privacy-panel">
            <div class="card-body p-4 p-md-5">
                @include('privacy.partials.agreement-content')

                <div class="mt-4">
                    @if ($isMobileSource)
                        <div class="alert alert-success mb-0" role="status">
                            To return to School Service Monitoring, close this browser view or use Android Back or Recent Apps.
                        </div>
                    @else
                        <a href="{{ $safeBackUrl }}" class="btn btn-outline-success rounded-pill px-4">
                            {{ auth()->check() ? 'Back to Dashboard' : 'Back to Home' }}
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </main>
    @if (($useSuperAdminShell ?? false) || ($useStudentShell ?? false) || ($useDriverShell ?? false) || ($useParentShell ?? false) || ($useCompanyAdminShell ?? false))
        @include('partials.toast-notifications')
        @include('partials.fcm-init')
    @endif
</body>
</html>
