<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Notifications</title>
    @include('partials.brand-head')
    @vite('resources/js/app.js')
    @if (auth()->user()->role === 'super_admin')
        {{-- Super Admin shell styles are emitted with its navigation partial. --}}
    @elseif (auth()->user()->role === 'student')
        @include('student.partials.navigation-styles')
    @elseif (auth()->user()->role === 'driver')
        @include('driver.partials.navigation-styles')
    @elseif (auth()->user()->role === 'parent')
        @include('parent.partials.navigation-styles')
    @elseif (auth()->user()->role === 'admin')
        @include('admin.partials.navigation-styles')
    @endif
    <style>
        body {
            min-height: 100vh;
            color: #111827;
            background:
                radial-gradient(circle at top left, rgba(15, 23, 42, .05), transparent 30rem),
                #f8fafc;
        }

        .notifications-navbar {
            background: linear-gradient(90deg, #17472d, #1f5f3b);
        }

        .notifications-navbar-inner,
        .notifications-shell {
            max-width: 1320px;
        }

        .notifications-navbar-inner {
            min-height: 56px;
        }

        .notifications-navbar .navbar-brand {
            font-size: 1.2rem;
            line-height: 1.05;
            letter-spacing: 0;
        }

        .notifications-page .btn-outline-light,
        .notifications-page .btn-light,
        .notifications-page .page-action-btn {
            border-radius: 999px;
            padding-left: .95rem;
            padding-right: .95rem;
        }

        .notifications-page main.container {
            padding-top: 2rem !important;
            padding-bottom: 2.5rem !important;
        }

        .notifications-panel,
        .notification-card {
            border: 1px solid rgba(15, 23, 42, .08);
            border-radius: 14px;
            box-shadow: 0 .75rem 1.5rem rgba(15, 23, 42, .06);
        }

        .notification-card {
            box-shadow: 0 .35rem 1rem rgba(15, 23, 42, .05);
        }

        .notification-title,
        .notification-body {
            overflow-wrap: anywhere;
            word-break: normal;
        }

        .notification-body {
            color: #374151;
            line-height: 1.45;
        }

        .notification-type-badge {
            color: #374151;
            background: #f8fafc;
            border: 1px solid #e5e7eb;
            font-weight: 700;
        }

        .notification-readiness-panel {
            border: 1px solid rgba(23, 95, 59, .18);
            border-left: 4px solid #1f8f5f;
            border-radius: 12px;
            background: #ffffff;
        }

        .notification-readiness-status {
            overflow-wrap: anywhere;
        }

        .remove-inbox-btn {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            border-radius: 999px;
            color: #4b5563;
            border-color: #d1d5db;
            background: #ffffff;
            white-space: nowrap;
        }

        .remove-inbox-btn:hover,
        .remove-inbox-btn:focus {
            color: #1f2937;
            border-color: #9ca3af;
            background: #f9fafb;
            box-shadow: none;
        }

        .remove-inbox-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 1rem;
            height: 1rem;
            font-size: 1rem;
            line-height: 1;
        }

        @media (max-width: 767.98px) {
            .notifications-navbar .container {
                align-items: flex-start;
                gap: .75rem;
            }

            .notifications-navbar .navbar-brand {
                max-width: 100%;
                line-height: 1.1;
            }

            .notifications-navbar .ms-auto {
                width: 100%;
                justify-content: flex-end;
                flex-wrap: wrap;
                margin-left: 0 !important;
            }

            .notifications-page main.container {
                padding-top: 1rem !important;
                padding-bottom: 1.5rem !important;
            }

            .notifications-panel,
            .notification-card {
                border-radius: 12px;
            }

            .remove-inbox-btn {
                white-space: normal;
            }
        }
    </style>
</head>
<body class="notifications-page {{ auth()->user()->role === 'student' ? 'student-authenticated-page' : (auth()->user()->role === 'driver' ? 'driver-authenticated-page' : (auth()->user()->role === 'parent' ? 'parent-authenticated-page' : (auth()->user()->role === 'admin' ? 'company-admin-authenticated-page' : ''))) }}">
    @if (auth()->user()->role === 'super_admin')
        @include('superadmin.partials.navigation', ['pageLabel' => 'Notifications'])
    @elseif (auth()->user()->role === 'student')
        @include('student.partials.navigation', ['pageLabel' => 'Notifications'])
    @elseif (auth()->user()->role === 'driver')
        @include('driver.partials.navigation', ['pageLabel' => 'Notifications'])
    @elseif (auth()->user()->role === 'parent')
        @include('parent.partials.navigation', ['pageLabel' => 'Notifications'])
    @elseif (auth()->user()->role === 'admin')
        @include('admin.partials.navigation', ['pageLabel' => 'Notifications'])
    @else
    <nav class="navbar navbar-expand-lg navbar-dark notifications-navbar shadow-sm">
        <div class="container notifications-navbar-inner">
            <span class="navbar-brand fw-semibold d-inline-flex align-items-center gap-2">
                @include('partials.brand-logo', ['size' => 40, 'class' => 'brand-logo-inline', 'alt' => ''])
                <span>School Service Monitoring</span>
            </span>

            <div class="ms-auto d-flex align-items-center gap-2">
                <a href="{{ route('dashboard') }}" class="btn btn-outline-light btn-sm">Dashboard</a>
                <a href="{{ route('notifications.index') }}" class="btn btn-light btn-sm">Notifications</a>

                <form method="POST" action="{{ route('logout') }}" class="mb-0" data-submit-guard="true">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm" data-submitting-text="Logging out...">Logout</button>
                </form>
            </div>
        </div>
    </nav>
    @endif

    <main class="container py-5">
        <div class="notifications-shell mx-auto">
            <div class="mb-4">
                <div>
                    <h1 class="h3 fw-bold mb-1">Notifications</h1>
                    <p class="text-muted mb-0">Recent alerts for your account.</p>
                </div>
            </div>

            @if (session('success'))
                <div class="alert alert-success shadow-sm">
                    {{ session('success') }}
                </div>
            @endif

            <section class="notification-readiness-panel p-3 mb-4" aria-labelledby="notificationReadinessTitle">
                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                    <div>
                        <h2 class="h6 fw-bold mb-1" id="notificationReadinessTitle">Browser notification readiness</h2>
                        <p class="small text-muted mb-1">Push alerts are device- and browser-specific. Your Notification Inbox remains available as the permanent fallback.</p>
                        <div class="small fw-semibold notification-readiness-status text-muted" id="notificationReadinessStatus" role="status" aria-live="polite">
                            Checking permission, service worker, and device registration...
                        </div>
                        <div class="small text-muted mt-1" id="notificationReadinessDetails"></div>
                    </div>
                    <button type="button" class="btn btn-outline-success flex-shrink-0" id="retryNotificationRegistrationButton" disabled>
                        Checking Device...
                    </button>
                </div>
            </section>

            <section class="notifications-panel bg-white p-3 p-md-4">
                @forelse ($notifications as $notification)
                    <article class="notification-card bg-white p-3 mb-3">
                        <div class="d-flex flex-column flex-md-row justify-content-between gap-3">
                            <div class="min-w-0 flex-grow-1">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                    <span class="badge notification-type-badge">
                                        {{ str($notification->type)->replace('_', ' ')->title() }}
                                    </span>
                                    <span class="small text-muted">
                                        {{ optional($notification->created_at)->format('M d, Y h:i A') }}
                                    </span>
                                </div>

                                <h2 class="h6 fw-bold mb-1 notification-title">{{ $notification->title }}</h2>
                                <p class="mb-0 notification-body">{{ $notification->body }}</p>
                            </div>

                            <button
                                type="button"
                                class="btn btn-sm remove-inbox-btn align-self-start flex-shrink-0"
                                data-bs-toggle="modal"
                                data-bs-target="#removeNotificationModal{{ $notification->id }}"
                                aria-label="Remove {{ $notification->title }} from inbox"
                            >
                                <span class="remove-inbox-icon" aria-hidden="true">&times;</span>
                                <span>Remove</span>
                            </button>
                        </div>
                    </article>

                    <div class="modal fade" id="removeNotificationModal{{ $notification->id }}" tabindex="-1" aria-labelledby="removeNotificationLabel{{ $notification->id }}" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h2 class="modal-title fs-5" id="removeNotificationLabel{{ $notification->id }}">Remove notification?</h2>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    This hides "{{ $notification->title }}" from your inbox only. It does not delete the official notification record.
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <form method="POST" action="{{ route('notifications.dismiss', $notification) }}" data-submit-guard="true">
                                        @csrf
                                        <button type="submit" class="btn btn-danger" data-submitting-text="Removing...">Remove</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-5">
                        <h2 class="h5 fw-bold text-dark mb-2">No notifications yet.</h2>
                        <p class="mb-0">New account alerts will appear here when they are available.</p>
                    </div>
                @endforelse
            </section>

            <div class="mt-4">
                {{ $notifications->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </main>

    @include('partials.submit-guard')
    @include('partials.toast-notifications')
    @include('partials.fcm-init')
    @include('partials.logout-freshness')
    <script>
        (function () {
            const statusElement = document.getElementById('notificationReadinessStatus');
            const detailsElement = document.getElementById('notificationReadinessDetails');
            const retryButton = document.getElementById('retryNotificationRegistrationButton');

            function renderReadiness(readiness) {
                if (!statusElement || !readiness) return;

                statusElement.textContent = readiness.message || 'Notification readiness is unavailable.';
                statusElement.className = `small fw-semibold notification-readiness-status ${
                    readiness.deviceRegistration === 'registered'
                        ? 'text-success'
                        : ['blocked', 'error', 'unsupported'].includes(readiness.deviceRegistration)
                            ? 'text-danger'
                            : 'text-muted'
                }`;

                if (detailsElement) {
                    detailsElement.textContent = `${readiness.browser || 'Browser'} · Permission: ${readiness.permission || 'unknown'} · Service worker: ${readiness.serviceWorker || 'unknown'} · Device: ${readiness.deviceRegistration || 'unknown'}`;
                }

                if (retryButton) {
                    const registration = readiness.deviceRegistration;
                    const isRegistered = registration === 'registered';
                    const isBlocked = registration === 'blocked' || readiness.permission === 'denied';
                    const isUnsupported = registration === 'unsupported' || readiness.permission === 'unsupported';
                    const isChecking = registration === 'pending' && readiness.serviceWorker === 'pending';

                    retryButton.disabled = isRegistered || isBlocked || isUnsupported || isChecking;
                    retryButton.textContent = isRegistered
                        ? '✓ Device Registered'
                        : isBlocked
                            ? 'Blocked — Check Settings'
                            : isUnsupported
                                ? 'Notifications Unsupported'
                                : isChecking
                                    ? 'Checking Device...'
                                    : readiness.permission === 'default'
                                        ? 'Enable Notifications'
                                        : 'Retry Device Registration';
                }
            }

            window.addEventListener('app-notification-readiness-changed', function (event) {
                renderReadiness(event.detail);
            });

            if (retryButton) {
                retryButton.addEventListener('click', function () {
                    retryButton.disabled = true;
                    statusElement.textContent = 'Retrying this browser registration...';

                    const retry = window.retryAppNotificationRegistration || window.requestAppNotificationPermission;

                    if (typeof retry !== 'function') {
                        renderReadiness({
                            browser: 'Browser',
                            permission: 'Notification' in window ? Notification.permission : 'unsupported',
                            serviceWorker: 'unavailable',
                            deviceRegistration: 'error',
                            message: 'Firebase Messaging did not load. Check browser Shields/privacy settings, then reload this page.'
                        });
                        return;
                    }

                    Promise.resolve(retry())
                        .catch(function () {})
                        .finally(function () {
                            renderReadiness(window.appNotificationReadiness);
                        });
                });
            }

            window.setTimeout(function () {
                if (window.appNotificationReadiness) {
                    renderReadiness(window.appNotificationReadiness);
                    return;
                }

                renderReadiness({
                    browser: 'Browser',
                    permission: 'Notification' in window ? Notification.permission : 'unsupported',
                    serviceWorker: 'unavailable',
                    deviceRegistration: 'error',
                    message: 'Firebase Messaging did not load. Check browser Shields/privacy settings, then reload this page.'
                });
            }, 4000);
        })();
    </script>
</body>
</html>
