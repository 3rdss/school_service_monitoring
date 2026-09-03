<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Management</title>
    @include('partials.brand-head')
    @vite('resources/js/app.js')
    <style>
        :root {
            --owner-navy: #0f172a;
            --owner-gold: #f4c542;
            --owner-line: #d8dee8;
        }

        body {
            min-height: 100vh;
            background: #f8fafc;
            color: #111827;
        }

        .owner-nav {
            background: rgba(15, 23, 42, .96);
            border-bottom: 1px solid rgba(244, 197, 66, .22);
        }

        .owner-mobile-header {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 73px;
            z-index: 1030;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 0 1rem;
            color: #ffffff;
            background: linear-gradient(135deg, #0f172a, #172033);
            box-shadow: 0 .75rem 1.5rem rgba(15, 23, 42, .22);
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
            position: relative;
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

        .owner-menu-link.section-active {
            color: #ffffff;
            background: rgba(244, 197, 66, .16);
        }

        .owner-menu-link.section-active::before {
            position: absolute;
            top: .7rem;
            bottom: .7rem;
            left: .35rem;
            width: 3px;
            border-radius: 999px;
            background: var(--owner-gold);
            content: "";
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

        #ownerManagementTop,
        #createRecords,
        #ownerBarangayManagement,
        #ownerBarangayAdminManagement,
        #activeRecords,
        #archivedRecords,
        #routeMaintenance {
            scroll-margin-top: 92px;
        }

        .owner-panel {
            border: 1px solid rgba(216, 222, 232, .78);
            border-radius: 1rem;
            box-shadow: 0 18px 44px rgba(0, 0, 0, .14);
        }

        .owner-hero {
            background: #ffffff;
            border-left: 8px solid var(--owner-gold);
        }

        .owner-badge {
            color: #5c4300;
            background: rgba(244, 197, 66, .22);
            border: 1px solid rgba(244, 197, 66, .72);
            font-weight: 700;
        }

        .owner-anchor {
            border: 1px solid var(--owner-line);
            border-radius: 999px;
            background: #ffffff;
        }

        .owner-section-title {
            color: #475569;
            font-size: .8rem;
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        .owner-table th {
            color: #475569;
            font-size: .82rem;
            text-transform: uppercase;
        }

        code {
            color: #111827;
            background: #f1f5f9;
            border: 1px solid #dbe3ee;
            border-radius: .55rem;
            display: inline-block;
            padding: .45rem .6rem;
        }

        .owner-password-field {
            position: relative;
        }

        .owner-password-field .form-control {
            padding-right: 3rem;
        }

        .owner-password-toggle {
            position: absolute;
            top: 50%;
            right: .65rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2rem;
            height: 2rem;
            padding: 0;
            color: #475569;
            border: 0;
            background: transparent;
            transform: translateY(-50%);
        }

        .owner-password-toggle:hover,
        .owner-password-toggle:focus {
            color: #0f172a;
            background: transparent;
            box-shadow: none;
        }

        .owner-password-toggle .icon-visible {
            display: none;
        }

        .owner-password-toggle.is-visible .icon-hidden {
            display: none;
        }

        .owner-password-toggle.is-visible .icon-visible {
            display: inline-flex;
        }

        @media (max-width: 767.98px) {
            body {
                padding-top: 73px !important;
            }

            .owner-nav {
                display: none !important;
            }

            .owner-mobile-header {
                display: flex;
            }

            #ownerManagementTop,
            #createRecords,
            #ownerBarangayManagement,
            #ownerBarangayAdminManagement,
            #activeRecords,
        #archivedRecords,
            #routeMaintenance {
                scroll-margin-top: 78px;
            }
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark owner-nav">
        <div class="container">
            <a class="navbar-brand d-inline-flex align-items-center gap-2" href="{{ route('superadmin.dashboard') }}">
                @include('partials.brand-logo', ['size' => 46, 'class' => 'flex-shrink-0', 'alt' => ''])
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
        <div class="d-flex align-items-center gap-3 min-w-0">
            <button
                class="btn owner-mobile-menu-toggle p-0"
                type="button"
                data-bs-toggle="offcanvas"
                data-bs-target="#ownerManagementMobileMenu"
                aria-controls="ownerManagementMobileMenu"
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
        <div class="owner-mobile-avatar" aria-hidden="true">
            {{ strtoupper(substr(auth()->user()->name ?? 'S', 0, 1)) }}
        </div>
    </header>

    <div
        class="offcanvas offcanvas-start owner-menu-offcanvas"
        tabindex="-1"
        id="ownerManagementMobileMenu"
        aria-labelledby="ownerManagementMobileMenuLabel"
    >
        <div class="offcanvas-header align-items-start">
            <div class="owner-menu-brand">
                @include('partials.brand-logo', ['size' => 52, 'class' => 'owner-menu-mark', 'alt' => ''])
                <div>
                    <h2 class="h5 fw-bold mb-1" id="ownerManagementMobileMenuLabel">School Service</h2>
                    <div class="owner-menu-muted small">Super Admin Console</div>
                </div>
            </div>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>

        <div class="offcanvas-body d-flex flex-column pt-3">
            <nav class="d-grid gap-2" aria-label="Super admin mobile navigation">
                <div class="owner-menu-section-label">Management</div>
                <a href="#ownerBarangayManagement" class="owner-menu-link">Create Barangay</a>
                <a href="#ownerBarangayAdminManagement" class="owner-menu-link">Create Barangay Admin</a>
                <a href="#activeRecords" class="owner-menu-link">Active Barangays & Admins</a>
                <a href="#archivedRecords" class="owner-menu-link">Archived / Restore</a>
                <a href="#routeMaintenance" class="owner-menu-link"> Maintenance</a>

                <div class="owner-menu-section-label">Modules</div>
                <a href="{{ route('superadmin.dashboard') }}" class="owner-menu-link">Dashboard</a>
                <a href="{{ route('superadmin.management') }}" class="owner-menu-link active">Management</a>
                <a href="{{ route('superadmin.contact-requests.index') }}" class="owner-menu-link">Contact Requests</a>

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

    <main class="container py-5" id="ownerManagementTop">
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

        @if ($errors->any())
            <div class="alert alert-danger">
                @if ($errors->count() === 1)
                    <div>{{ $errors->first() }}</div>
                @else
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif

        <section class="owner-panel owner-hero p-4 p-lg-5 mb-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-3">
                <div>
                    <span class="badge rounded-pill owner-badge px-3 py-2 mb-3">Owner Management</span>
                    <h1 class="display-6 fw-bold mb-3">Super Admin Management</h1>
                    <p class="text-muted mb-0">
                        Create barangays, create barangay admin accounts, and maintain owner-level records from one page.
                    </p>
                </div>
                <div class="align-self-lg-end">
                    <a href="{{ route('superadmin.dashboard') }}" class="btn btn-outline-secondary rounded-pill px-4">
                        Back to Dashboard
                    </a>
                </div>
            </div>
        </section>

        <div class="d-flex flex-wrap gap-2 mb-4">
            <a href="#createRecords" class="owner-anchor btn btn-sm px-3">Create Records</a>
            <a href="#activeRecords" class="owner-anchor btn btn-sm px-3">Active Records</a>
            <a href="#archivedRecords" class="owner-anchor btn btn-sm px-3">Archived Records</a>
            <a href="#routeMaintenance" class="owner-anchor btn btn-sm px-3">Route Maintenance</a>
        </div>

        <section id="createRecords" class="owner-panel bg-white p-4 p-lg-5 mb-4">
            <div class="mb-4">
                <div class="owner-section-title mb-2">Create Records</div>
                <h2 class="h4 fw-bold mb-1">Barangay and Admin Setup</h2>
                <p class="text-muted mb-0">Create the barangay first, then create the barangay admin account.</p>
            </div>

            <div class="row g-4">
                <div class="col-lg-6" id="ownerBarangayManagement">
                    <div class="border rounded-4 p-4 h-100">
                        <h3 class="h5 fw-bold mb-4">Create Barangay</h3>

                        <form method="POST" action="{{ route('superadmin.barangays.store') }}" data-submit-guard="true">
                            @csrf

                            <div class="mb-3">
                                <label for="name" class="form-label">Barangay Name</label>
                                <input type="text" name="name" id="name" class="form-control" value="{{ old('name') }}" required>
                            </div>

                            <div class="mb-3">
                                <label for="code" class="form-label">Code</label>
                                <input type="text" name="code" id="code" class="form-control" value="{{ old('code') }}">
                            </div>

                            <div class="mb-3">
                                <label for="contact_number" class="form-label">Contact Number</label>
                                <input
                                    type="text"
                                    name="contact_number"
                                    id="contact_number"
                                    class="form-control"
                                    value="{{ old('contact_number') }}"
                                    placeholder="Example: 09XXXXXXXXX"
                                    inputmode="numeric"
                                    maxlength="11"
                                    pattern="09[0-9]{9}"
                                    autocomplete="tel"
                                >
                            </div>

                            <div class="mb-4">
                                <label for="address" class="form-label">Address</label>
                                <input type="text" name="address" id="address" class="form-control" value="{{ old('address') }}">
                            </div>

                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" name="is_test" id="barangay_is_test" value="1"
                                    {{ old('is_test') ? 'checked' : '' }}>
                                <label class="form-check-label" for="barangay_is_test">
                                    Reviewer Test Barangay
                                </label>
                                <div class="form-text">
                                    For authorized app-review testing only. Hidden from public registration and excluded from official global totals.
                                </div>
                            </div>

                            <button type="submit" class="btn btn-dark rounded-pill px-4">
                                Create Barangay
                            </button>
                        </form>
                    </div>
                </div>

                <div class="col-lg-6" id="ownerBarangayAdminManagement">
                    <div class="border rounded-4 p-4 h-100">
                        <h3 class="h5 fw-bold mb-4">Create Barangay Admin</h3>

                        <form method="POST" action="{{ route('superadmin.admins.store') }}" data-submit-guard="true">
                            @csrf

                            <div class="mb-3">
                                <label for="admin_name" class="form-label">Full Name</label>
                                <input type="text" name="name" id="admin_name" class="form-control" value="{{ old('name') }}" required>
                            </div>

                            <div class="mb-3">
                                <label for="admin_email" class="form-label">Email</label>
                                <input type="email" name="email" id="admin_email" class="form-control" value="{{ old('email') }}" required>
                            </div>

                            <div class="mb-3">
                                <label for="admin_contact_number" class="form-label">Contact Number</label>
                                <input
                                    type="text"
                                    name="contact_number"
                                    id="admin_contact_number"
                                    class="form-control"
                                    value="{{ old('contact_number') }}"
                                    placeholder="Example: 09XXXXXXXXX"
                                    inputmode="numeric"
                                    maxlength="11"
                                    pattern="09[0-9]{9}"
                                    autocomplete="tel"
                                >
                            </div>

                            <div class="mb-3">
                                <label for="barangay_id" class="form-label">Assigned Barangay</label>
                                <select name="barangay_id" id="barangay_id" class="form-select" required>
                                    <option value="">-- Select Barangay --</option>
                                    @foreach ($activeBarangays as $barangay)
                                        <option value="{{ $barangay->id }}" {{ old('barangay_id') == $barangay->id ? 'selected' : '' }}>
                                            {{ $barangay->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="password" class="form-label">Password</label>
                                    <div class="owner-password-field">
                                        <input type="password" name="password" id="password" class="form-control" minlength="12" autocomplete="new-password" required>
                                        <button
                                            type="button"
                                            class="btn owner-password-toggle"
                                            data-password-toggle="password"
                                            aria-label="Show password"
                                            aria-controls="password"
                                        >
                                            <span class="icon-hidden" aria-hidden="true">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M9.88 9.88A3 3 0 0 0 14.12 14.12"></path>
                                                    <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.5 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"></path>
                                                    <path d="M6.61 6.61A13.53 13.53 0 0 0 2 12s3.5 7 10 7a10.76 10.76 0 0 0 5.39-1.61"></path>
                                                    <path d="m2 2 20 20"></path>
                                                </svg>
                                            </span>
                                            <span class="icon-visible" aria-hidden="true">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"></path>
                                                    <circle cx="12" cy="12" r="3"></circle>
                                                </svg>
                                            </span>
                                        </button>
                                    </div>
                                    <div class="form-text">Use 12+ characters with uppercase, lowercase, a number, and a symbol.</div>
                                </div>
                                <div class="col-md-6">
                                    <label for="password_confirmation" class="form-label">Confirm Password</label>
                                    <div class="owner-password-field">
                                        <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" minlength="12" autocomplete="new-password" required>
                                        <button
                                            type="button"
                                            class="btn owner-password-toggle"
                                            data-password-toggle="password_confirmation"
                                            aria-label="Show password confirmation"
                                            aria-controls="password_confirmation"
                                        >
                                            <span class="icon-hidden" aria-hidden="true">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M9.88 9.88A3 3 0 0 0 14.12 14.12"></path>
                                                    <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.5 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"></path>
                                                    <path d="M6.61 6.61A13.53 13.53 0 0 0 2 12s3.5 7 10 7a10.76 10.76 0 0 0 5.39-1.61"></path>
                                                    <path d="m2 2 20 20"></path>
                                                </svg>
                                            </span>
                                            <span class="icon-visible" aria-hidden="true">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"></path>
                                                    <circle cx="12" cy="12" r="3"></circle>
                                                </svg>
                                            </span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-dark rounded-pill px-4 mt-4">
                                Create Barangay Admin
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </section>

        <section id="activeRecords" class="owner-panel bg-white p-4 p-lg-5 mb-4">
            <div class="mb-4">
                <div class="owner-section-title mb-2">Active Records</div>
                <h2 class="h4 fw-bold mb-1">Barangays and Admins</h2>
                <p class="text-muted mb-0">Current barangay and barangay admin records.</p>
            </div>

            <div class="mb-5">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                    <h3 class="h5 fw-bold mb-0">List of Barangays</h3>
                    <span class="badge text-bg-light border">{{ $barangays->count() }} records</span>
                </div>

                <div class="table-responsive">
                    <table class="table owner-table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Barangay</th>
                                <th>Code</th>
                                <th>Contact</th>
                                <th>Address</th>
                                <th>Status</th>
                                <th style="min-width: 170px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($barangays as $barangay)
                                <tr>
                                    <td>{{ $barangay->id }}</td>
                                    <td class="fw-semibold">
                                        {{ $barangay->name }}
                                        @if ($barangay->is_test)
                                            <span class="badge bg-warning text-dark ms-1">TEST</span>
                                        @endif
                                    </td>
                                    <td>{{ $barangay->code ?? 'N/A' }}</td>
                                    <td>{{ $barangay->contact_number ?? 'N/A' }}</td>
                                    <td>{{ $barangay->address ?? 'N/A' }}</td>
                                    <td>
                                        @if ($barangay->is_active)
                                            <span class="badge bg-success">Active</span>
                                        @else
                                            <span class="badge bg-secondary">Inactive</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-2">
                                            <a href="{{ route('superadmin.barangays.edit', $barangay->id) }}" class="btn btn-warning btn-sm">
                                                Edit
                                            </a>

                                            <form method="POST" action="{{ route('superadmin.barangays.destroy', $barangay->id) }}" data-submit-guard="true">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm"
                                                    onclick="return confirm('Archive this barangay? You can restore it later.')">
                                                    Archive
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">No barangays found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div>
                <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                    <h3 class="h5 fw-bold mb-0">List of Barangay Admins</h3>
                    <span class="badge text-bg-light border">{{ $admins->count() }} records</span>
                </div>

                <div class="table-responsive">
                    <table class="table owner-table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Barangay</th>
                                <th>Contact</th>
                                <th>Status</th>
                                <th style="min-width: 170px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($admins as $admin)
                                <tr>
                                    <td>{{ $admin->id }}</td>
                                    <td class="fw-semibold">{{ $admin->name }}</td>
                                    <td>{{ $admin->email }}</td>
                                    <td>{{ $admin->barangay->name ?? 'No Barangay' }}</td>
                                    <td>{{ $admin->contact_number ?? 'N/A' }}</td>
                                    <td>
                                        @if ($admin->is_active)
                                            <span class="badge bg-success">Active</span>
                                        @else
                                            <span class="badge bg-secondary">Inactive</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-2">
                                            <a href="{{ route('superadmin.admins.edit', $admin->id) }}" class="btn btn-warning btn-sm">
                                                Edit
                                            </a>

                                            <form method="POST" action="{{ route('superadmin.admins.destroy', $admin->id) }}" data-submit-guard="true">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm"
                                                    onclick="return confirm('Archive this admin? You can restore it later.')">
                                                    Archive
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">No admins found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section id="archivedRecords" class="owner-panel bg-white p-4 p-lg-5 mb-4">
            <div class="mb-4">
                <div class="owner-section-title mb-2">Archived Records</div>
                <h2 class="h4 fw-bold mb-1">Restore or Permanently Delete</h2>
                <p class="text-muted mb-0">Archived records are kept here for recovery or final cleanup.</p>
            </div>

            <div class="row g-4">
                <div class="col-xl-6">
                    <div class="border rounded-4 p-4 h-100">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                            <h3 class="h5 fw-bold mb-0">Archived Barangays</h3>
                            <span class="badge text-bg-light border">{{ $deletedBarangays->count() }} records</span>
                        </div>

                        <div class="table-responsive">
                            <table class="table owner-table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Barangay</th>
                                        <th style="min-width: 220px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($deletedBarangays as $barangay)
                                        <tr>
                                            <td>{{ $barangay->id }}</td>
                                            <td class="fw-semibold">{{ $barangay->name }}</td>
                                            <td>
                                                <div class="d-flex flex-wrap gap-2">
                                                    <form method="POST" action="{{ route('superadmin.barangays.restore', $barangay->id) }}" data-submit-guard="true">
                                                        @csrf
                                                        <button type="submit" class="btn btn-primary btn-sm">
                                                            Restore
                                                        </button>
                                                    </form>

                                                    <form method="POST" action="{{ route('superadmin.barangays.forceDelete', $barangay->id) }}" data-submit-guard="true">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-danger btn-sm"
                                                            onclick="return confirm('Are you sure you want to permanently delete this barangay? This cannot be undone.')">
                                                            Permanently Delete
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-muted py-4">No archived barangays found.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-xl-6">
                    <div class="border rounded-4 p-4 h-100">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                            <h3 class="h5 fw-bold mb-0">Archived Barangay Admins</h3>
                            <span class="badge text-bg-light border">{{ $deletedAdmins->count() }} records</span>
                        </div>

                        <div class="table-responsive">
                            <table class="table owner-table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th style="min-width: 220px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($deletedAdmins as $admin)
                                        <tr>
                                            <td>{{ $admin->id }}</td>
                                            <td class="fw-semibold">{{ $admin->name }}</td>
                                            <td>{{ $admin->email }}</td>
                                            <td>
                                                <div class="d-flex flex-wrap gap-2">
                                                    <form method="POST" action="{{ route('superadmin.admins.restore', $admin->id) }}" data-submit-guard="true">
                                                        @csrf
                                                        <button type="submit" class="btn btn-primary btn-sm">
                                                            Restore
                                                        </button>
                                                    </form>

                                                    <form method="POST" action="{{ route('superadmin.admins.forceDelete', $admin->id) }}" data-submit-guard="true">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-danger btn-sm"
                                                            onclick="return confirm('Are you sure you want to permanently delete this admin? This cannot be undone.')">
                                                            Permanently Delete
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-4">No archived admins found.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="routeMaintenance" class="owner-panel bg-white p-4 p-lg-5 mb-4">
            <div class="mb-4">
                <div class="owner-section-title mb-2">Maintenance</div>
                <h2 class="h4 fw-bold mb-1">FCM Token Maintenance</h2>
                <p class="text-muted mb-0">
                    These notes are for safe system-level web notification token review. Barangay admins do not need database access for normal notification use.
                </p>
            </div>

            <div class="alert alert-secondary mb-4">
                <div><strong>Why stale tokens happen:</strong> old web FCM tokens can remain after closed browsers, cleared sessions, incognito/private windows, account switching, or logout from a different browser session.</div>
                <div class="mt-2"><strong>How to review safely:</strong> run <code>php artisan fcm:tokens</code>. Full tokens must never be printed or shared; use token IDs, previews, and hashes only.</div>
                <div class="mt-2"><strong>Manual cleanup:</strong> if a token is clearly stale, remove only that token ID. Deleting a stale token does not break the user account; a valid browser can register again when the user visits the dashboard.</div>
            </div>

            <div class="row g-3 mb-5">
                <div class="col-lg-4">
                    <div class="border rounded-4 p-3 h-100 bg-light">
                        <div class="fw-semibold mb-2">Review Current Tokens</div>
                        <div class="small text-muted mb-2">
                            Use this to inspect token counts and safe token diagnostics.
                        </div>
                        <code>php artisan fcm:tokens</code>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="border rounded-4 p-3 h-100 bg-light">
                        <div class="fw-semibold mb-2">Review One User</div>
                        <div class="small text-muted mb-2">
                            Use this when one account has suspicious or old tokens.
                        </div>
                        <code>php artisan fcm:tokens 18</code>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="border rounded-4 p-3 h-100 bg-light">
                        <div class="fw-semibold mb-2">Future Pruning Rule</div>
                        <div class="small text-muted mb-2">
                            If a stale-token prune command is added later, always run dry-run first. Use 7 days for development and 30 to 60 days for production.
                        </div>
                        <code>dry-run first, then delete</code>
                    </div>
                </div>
            </div>

            <div class="mb-4">
                <div class="owner-section-title mb-2">Maintenance</div>
                <h2 class="h4 fw-bold mb-1">Route Path Maintenance</h2>
                <p class="text-muted mb-0">
                    These commands are for system-level route path backfill or regeneration. Barangay admins do not need terminal commands for normal route management.
                </p>
            </div>

            <div class="alert alert-secondary mb-4">
                <div><strong>When to run this:</strong> run these commands when a route shows <strong>Straight Fallback Only</strong>, or after Google Routes API issues were fixed and you want to save the road-following path later.</div>
                <div class="mt-2"><strong>What Straight Fallback Only means:</strong> the route already has complete start and end coordinates, so the maps still work, but no saved road-following polyline is stored yet.</div>
                <div class="mt-2"><strong>When to use --force:</strong> use it when you want to regenerate an existing saved route path on purpose, such as after changing route coordinates or after correcting route path data.</div>
            </div>

            <div class="row g-3">
                <div class="col-lg-4">
                    <div class="border rounded-4 p-3 h-100 bg-light">
                        <div class="fw-semibold mb-2">Backfill Missing Paths Only</div>
                        <div class="small text-muted mb-2">
                            Use this for routes that still need their first saved road-following path.
                        </div>
                        <code>php artisan routes:backfill-polylines</code>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="border rounded-4 p-3 h-100 bg-light">
                        <div class="fw-semibold mb-2">Regenerate One Route</div>
                        <div class="small text-muted mb-2">
                            Use this when you want to refresh one specific route by ID.
                        </div>
                        <code>php artisan routes:backfill-polylines 12 --force</code>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="border rounded-4 p-3 h-100 bg-light">
                        <div class="fw-semibold mb-2">Regenerate All Eligible Routes</div>
                        <div class="small text-muted mb-2">
                            Use this carefully when you want to rebuild saved paths for all eligible routes.
                        </div>
                        <code>php artisan routes:backfill-polylines --force</code>
                    </div>
                </div>
            </div>
        </section>

        <div class="text-center">
            <a href="{{ route('superadmin.dashboard') }}" class="btn btn-outline-secondary rounded-pill px-4">
                Back to Dashboard
            </a>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const offcanvasElement = document.getElementById('ownerManagementMobileMenu');

            if (offcanvasElement && window.registerDashboardMobileMenuNavigation) {
                window.registerDashboardMobileMenuNavigation({
                    menuSelector: '#ownerManagementMobileMenu',
                    linkSelector: '.owner-menu-link[href^="#"]',
                    headerSelector: '.owner-mobile-header',
                    topTarget: '#ownerManagementTop',
                });
            }

            document.querySelectorAll('#contact_number, #admin_contact_number').forEach(function (input) {
                input.addEventListener('input', function () {
                    this.value = this.value.replace(/\D/g, '').slice(0, 11);
                });

                input.addEventListener('paste', function (event) {
                    event.preventDefault();

                    const pastedText = (event.clipboardData || window.clipboardData).getData('text');
                    this.value = pastedText.replace(/\D/g, '').slice(0, 11);
                });
            });

            document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
                const input = document.getElementById(button.getAttribute('data-password-toggle'));

                if (!input) {
                    return;
                }

                button.addEventListener('click', function () {
                    const showPassword = input.type === 'password';
                    input.type = showPassword ? 'text' : 'password';
                    button.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
                    button.classList.toggle('is-visible', showPassword);
                });
            });
        });
    </script>

    @include('partials.submit-guard')
    @include('partials.toast-notifications')
    @include('partials.fcm-init')
</body>
</html>
