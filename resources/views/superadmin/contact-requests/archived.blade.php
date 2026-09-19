<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Archived Contact Requests</title>
    @include('partials.brand-head')
    @vite('resources/js/app.js')
    <style>
        :root {
            --owner-navy: #111827;
            --owner-navy-soft: #1f2937;
            --owner-gold: #f4c542;
            --owner-line: #d8dee8;
        }

        body {
            min-height: 100vh;
            padding-top: 73px;
            background:
                radial-gradient(circle at top right, rgba(244, 197, 66, .12), transparent 32rem),
                linear-gradient(135deg, var(--owner-navy), var(--owner-navy-soft));
            color: #111827;
        }

        .owner-nav {
            display: none;
        }

        .owner-mobile-header {
            display: flex;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 73px;
            z-index: 1030;
            align-items: center;
            justify-content: center;
            gap: 1rem;
            padding: 0 1rem;
            color: #ffffff;
            background: linear-gradient(135deg, #0f172a, #172033);
            box-shadow: 0 .75rem 1.5rem rgba(15, 23, 42, .22);
        }

        .owner-header-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            max-width: 1320px;
            padding: 0 .75rem;
            margin: 0 auto;
        }

        .owner-mobile-menu-toggle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 auto;
            color: #ffffff;
            border: 0;
            background: transparent;
        }

        .owner-mobile-menu-toggle:hover,
        .owner-mobile-menu-toggle:focus {
            color: #ffffff;
            background: transparent;
            box-shadow: none;
        }

        .owner-mobile-title {
            font-weight: 800;
            line-height: 1.1;
        }

        .owner-mobile-subtitle {
            color: rgba(255, 255, 255, .74);
            font-size: .82rem;
            line-height: 1.1;
        }

        .owner-mobile-avatar {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            flex: 0 0 40px;
            border-radius: 50%;
            color: #111827;
            background: var(--owner-gold);
            font-weight: 800;
            text-decoration: none;
        }

        .owner-menu-offcanvas {
            width: 300px !important;
            color: #ffffff;
            background: #0f172a;
            background-image: linear-gradient(180deg, #0f172a, #172033);
        }

        .owner-menu-offcanvas .offcanvas-header,
        .owner-menu-offcanvas .offcanvas-body {
            background: transparent;
        }

        .owner-menu-brand {
            display: flex;
            align-items: center;
            gap: .85rem;
        }

        .owner-menu-mark {
            width: 52px;
            height: 52px;
            flex: 0 0 52px;
        }

        .owner-menu-muted {
            color: rgba(255, 255, 255, .72);
        }

        .owner-menu-link,
        .owner-menu-button {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            min-height: 48px;
            padding: .8rem 1rem;
            border: 0;
            border-radius: .75rem;
            color: #ffffff;
            background: transparent;
            font-weight: 700;
            text-align: left;
            text-decoration: none;
        }

        .owner-menu-link:hover,
        .owner-menu-link:focus,
        .owner-menu-button:hover,
        .owner-menu-button:focus {
            color: #ffffff;
            background: rgba(255, 255, 255, .12);
        }

        .owner-menu-link.active {
            background: rgba(244, 197, 66, .18);
        }

        .owner-menu-section-label {
            margin: .85rem 0 .35rem;
            color: rgba(255, 255, 255, .58);
            font-size: .72rem;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
        }

        .owner-hero {
            background: rgba(17, 24, 39, .92);
            border-left: 8px solid var(--owner-gold);
            border-radius: 1rem;
            box-shadow: 0 18px 40px rgba(17, 24, 39, .14);
        }

        .owner-card {
            border: 1px solid var(--owner-line);
            border-radius: 1rem;
            box-shadow: 0 18px 44px rgba(0, 0, 0, .22);
        }

        .owner-badge {
            color: #fff7d6;
            background: rgba(244, 197, 66, .18);
            border: 1px solid rgba(244, 197, 66, .75);
            font-weight: 700;
        }

        .message-box {
            white-space: pre-wrap;
            background: #f8fafc;
            border: 1px solid var(--owner-line);
            border-radius: .8rem;
        }

        .archive-link-btn {
            min-width: 150px;
        }

        @media (max-width: 767.98px) {
            .archive-link-btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark owner-nav">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ route('superadmin.dashboard') }}">
                @include('partials.brand-logo', ['class' => 'flex-shrink-0', 'size' => 46, 'alt' => ''])
                <span>School Service Monitoring</span>
            </a>

            <div class="ms-auto d-flex align-items-center gap-2">
                <span class="text-white small">Super Admin</span>
                <a href="{{ route('superadmin.dashboard') }}" class="btn btn-outline-light btn-sm">Dashboard</a>
                <a href="{{ route('profile.edit') }}" class="btn btn-outline-light btn-sm">Profile</a>
                <form method="POST" action="{{ route('logout') }}" class="mb-0" data-submit-guard="true">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm" data-submitting-text="Logging out...">Log Out</button>
                </form>
            </div>
        </div>
    </nav>

    <header class="owner-mobile-header">
        <div class="owner-header-inner">
        <div class="d-flex align-items-center gap-3 min-w-0">
            <button
                class="btn owner-mobile-menu-toggle p-0"
                type="button"
                data-bs-toggle="offcanvas"
                data-bs-target="#ownerArchivedContactMobileMenu"
                aria-controls="ownerArchivedContactMobileMenu"
                aria-label="Open super admin menu"
            >
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                    <path fill-rule="evenodd" d="M2.5 12a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5"/>
                </svg>
            </button>
            @include('partials.brand-logo', ['size' => 36, 'class' => 'flex-shrink-0', 'alt' => ''])
            <div class="min-w-0">
                <div class="owner-mobile-title text-truncate">School Service</div>
                <div class="owner-mobile-subtitle text-truncate">Super Admin</div>
            </div>
        </div>
        <a href="{{ route('profile.edit') }}" class="owner-mobile-avatar" aria-label="Open Profile Settings">
            {{ mb_strtoupper(mb_substr(auth()->user()->display_name ?? 'S', 0, 1)) }}
        </a>
        </div>
    </header>

    <div
        class="offcanvas offcanvas-start owner-menu-offcanvas"
        data-bs-scroll="true"
        tabindex="-1"
        id="ownerArchivedContactMobileMenu"
        aria-labelledby="ownerArchivedContactMobileMenuLabel"
    >
        <div class="offcanvas-header align-items-start">
            <div class="owner-menu-brand">
                @include('partials.brand-logo', ['class' => 'owner-menu-mark', 'size' => 52, 'alt' => ''])
                <div>
                    <h2 class="h5 fw-bold mb-1" id="ownerArchivedContactMobileMenuLabel">School Service</h2>
                    <div class="owner-menu-muted small">Super Admin Console</div>
                </div>
            </div>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>

        <div class="offcanvas-body d-flex flex-column pt-3">
            <nav class="d-grid gap-2" aria-label="Super admin navigation">
                <div class="owner-menu-section-label">Modules</div>
                <a href="{{ route('superadmin.dashboard') }}" class="owner-menu-link">Dashboard</a>
                <a href="{{ route('superadmin.management') }}" class="owner-menu-link">Management</a>
                <a href="{{ route('superadmin.contact-requests.index') }}" class="owner-menu-link">
                    <span>Contact Requests</span>
                    @if (($activeCount ?? 0) > 0)
                        <span class="badge text-bg-light">{{ $activeCount }}</span>
                    @endif
                </a>
                <a href="{{ route('superadmin.contact-requests.archived') }}" class="owner-menu-link active">
                    <span>Archived Contact Requests</span>
                    @if (($archivedCount ?? 0) > 0)
                        <span class="badge text-bg-warning">{{ $archivedCount }}</span>
                    @endif
                </a>

                <div class="owner-menu-section-label">Account</div>
                <a href="{{ route('profile.edit') }}" class="owner-menu-link">Profile</a>
                @if (Route::has('privacy.agreement'))
                    <a href="{{ route('privacy.agreement') }}" class="owner-menu-link">Privacy Notice & User Agreement</a>
                @endif
            </nav>

            <div class="mt-auto pt-4">
                <hr class="border-light opacity-25">
                <form method="POST" action="{{ route('logout') }}" class="mb-0" data-submit-guard="true">
                    @csrf
                    <button type="submit" class="owner-menu-button" data-submitting-text="Logging out...">Log Out</button>
                </form>
            </div>
        </div>
    </div>

    <main class="container py-5">
        <section class="owner-hero text-white p-4 p-lg-5 mb-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-3">
                <div>
                    <span class="badge rounded-pill owner-badge px-3 py-2 mb-3">Archived Requests</span>
                    <h1 class="fw-bold mb-2">Archived Contact Requests</h1>
                    <p class="text-white-50 mb-0">
                        Restore old contact requests or permanently delete archived junk records.
                    </p>
                </div>
                <div class="text-lg-end">
                    <div class="display-5 fw-bold">{{ $archivedCount }}</div>
                    <div class="text-white-50">Archived requests</div>
                </div>
            </div>
        </section>

        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger">
                {{ session('error') }}
            </div>
        @endif

        <section class="owner-card bg-white p-4">
            <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-4">
                <div>
                    <h2 class="h4 fw-bold mb-1">Archived Inbox</h2>
                    <p class="text-muted mb-0">Archived contact requests are hidden from the normal inbox.</p>
                </div>
                <div class="d-flex flex-wrap gap-2 align-self-md-start justify-content-md-end ms-md-auto">
                    <a href="{{ route('superadmin.contact-requests.index') }}" class="btn btn-outline-secondary archive-link-btn">
                        Back to Inbox
                    </a>
                </div>
            </div>

            @forelse ($contactRequests as $contactRequest)
                <div class="border rounded-4 p-4 mb-3">
                    <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-3">
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                <h3 class="h5 fw-bold mb-0">
                                    {{ $contactRequest->barangay_office_name ?: 'Unnamed Barangay / Office' }}
                                </h3>
                                <span class="badge text-bg-secondary">Archived</span>
                                @if ($contactRequest->status === 'unread')
                                    <span class="badge text-bg-warning">Unread</span>
                                @else
                                    <span class="badge text-bg-light border">Read</span>
                                @endif
                            </div>
                            <div class="text-muted">
                                Submitted {{ optional($contactRequest->created_at)->format('M d, Y h:i A') }}
                            </div>
                            <div class="text-muted">
                                Archived {{ optional($contactRequest->archived_at)->format('M d, Y h:i A') }}
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 align-self-lg-start">
                            <form method="POST" action="{{ route('superadmin.contact-requests.restore', $contactRequest) }}" class="mb-0" data-submit-guard="true">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-outline-secondary">
                                    Restore
                                </button>
                            </form>

                            <form
                                method="POST"
                                action="{{ route('superadmin.contact-requests.destroy', $contactRequest) }}"
                                class="mb-0"
                                onsubmit="return confirm('Delete this archived contact request permanently? This cannot be undone.');"
                                data-submit-guard="true"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger">
                                    Delete Permanently
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <div class="small text-muted">Contact Person</div>
                            <div class="fw-semibold">{{ $contactRequest->contact_person }}</div>
                        </div>
                        <div class="col-md-4">
                            <div class="small text-muted">Email</div>
                            <div class="fw-semibold">{{ $contactRequest->email ?: 'N/A' }}</div>
                        </div>
                        <div class="col-md-4">
                            <div class="small text-muted">Phone</div>
                            <div class="fw-semibold">{{ $contactRequest->phone ?: 'N/A' }}</div>
                        </div>
                    </div>

                    <div class="message-box p-3">{{ $contactRequest->message }}</div>
                </div>
            @empty
                <div class="text-center text-muted py-5">
                    No archived contact requests.
                </div>
            @endforelse

            <div class="mt-4">
                {{ $contactRequests->links('pagination::bootstrap-5') }}
            </div>
        </section>
    </main>

    @include('partials.submit-guard')
    @include('partials.toast-notifications')
    @include('partials.fcm-init')
</body>
</html>
