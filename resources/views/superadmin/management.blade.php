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
            padding-top: 73px;
            background: #f8fafc;
            color: #111827;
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
            margin: 0 auto;
            padding: 0;
        }

        .owner-mobile-menu-toggle,
        .owner-mobile-notification {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            flex: 0 0 40px;
            border-radius: 50%;
            color: #ffffff;
            border: 0;
            background: transparent;
        }

        .owner-mobile-menu-toggle:hover,
        .owner-mobile-menu-toggle:focus-visible,
        .owner-mobile-notification:hover,
        .owner-mobile-notification:focus-visible {
            color: #ffffff;
            background: rgba(255,255,255,.14);
            box-shadow: none;
        }

        .owner-mobile-title {
            font-size: 1.05rem;
            font-weight: 800;
            line-height: 1.1;
        }

        .owner-mobile-subtitle {
            color: rgba(255, 255, 255, .74);
            font-size: .8rem;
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

        .owner-mobile-avatar:hover,
        .owner-mobile-avatar:focus-visible {
            color: #111827;
            box-shadow: 0 0 0 .25rem rgba(244, 197, 66, .3);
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

        .owner-menu-offcanvas .offcanvas-body {
            overflow-y: auto;
            overscroll-behavior: contain;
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
            min-height: 50px;
            padding: .85rem 1rem;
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

        /* Indented create destinations under their list link. */
        .owner-menu-link.owner-menu-sublink {
            min-height: 42px;
            padding: .55rem 1rem .55rem 2rem;
            color: rgba(255, 255, 255, .86);
            font-size: .92rem;
            font-weight: 600;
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
            background: linear-gradient(135deg, #fffdf4 0%, #ffffff 72%);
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

        .company-form-shell { width: 100%; max-width: 1120px; margin-right: auto; margin-left: auto; }
        .company-form-section { border: 1px solid var(--owner-line); border-radius: 1rem; background: #fff; }
        .company-form-section-title { color: var(--owner-navy); font-weight: 800; }
        .company-form-section-kicker { color: #8a6810; font-size: .76rem; font-weight: 800; letter-spacing: .045em; text-transform: uppercase; }
        .company-geography-kicker { margin-top: -.55rem; }
        .company-form-shell .form-label { font-weight: 700; }
        .company-form-shell .form-control,
        .company-form-shell .form-select { min-height: 46px; border-color: #cbd5e1; border-radius: .7rem; }
        .company-form-shell .form-control:focus,
        .company-form-shell .form-select:focus { border-color: #9a7412; box-shadow: 0 0 0 .22rem rgba(244, 197, 66, .2); }
        .company-form-classification { border-left: 4px solid rgba(244, 197, 66, .85); background: #fffdf5; }
        .company-form-actions { display: flex; flex-wrap: wrap; gap: .65rem; padding-top: 1.25rem; border-top: 1px solid var(--owner-line); }
        .company-primary-action { min-height: 46px; color: #fff; background: var(--owner-navy); border-color: var(--owner-navy); font-weight: 700; }
        .company-primary-action:hover,
        .company-primary-action:focus-visible { color: #fff; background: #1e293b; border-color: var(--owner-gold); box-shadow: inset 0 0 0 1px var(--owner-gold), 0 0 0 .22rem rgba(244, 197, 66, .28); }
        .company-address-cell { min-width: 280px; max-width: 430px; white-space: normal; overflow-wrap: anywhere; }
        .company-table-actions { min-width: 170px; }
        .owner-panel .table-responsive { border: 1px solid var(--owner-line); border-radius: .85rem; }
        .owner-table { min-width: 820px; margin-bottom: 0; }
        .owner-table thead th { padding: .85rem .75rem; background: #f6f8fb; border-bottom: 1px solid var(--owner-line); white-space: nowrap; }
        .owner-table tbody td { padding: .9rem .75rem; border-color: #e7ebf1; }
        .owner-table tbody tr:last-child td { border-bottom: 0; }
        .owner-table tbody tr { transition: background-color .16s ease; }
        .owner-table .badge { padding: .42rem .65rem; border-radius: 999px; font-weight: 800; }
        .owner-table .btn { display: inline-flex; align-items: center; justify-content: center; min-height: 38px; border-radius: 999px; padding-right: .85rem; padding-left: .85rem; font-weight: 700; line-height: 1.2; text-align: center; }
        .owner-table-actions { min-width: 190px; white-space: nowrap; }
        /* Compact square icon actions; the visible tooltip and aria-label keep each action clear. */
        .owner-table .btn.owner-icon-btn { width: 38px; min-width: 38px; height: 38px; padding: 0; border-radius: .75rem; }
        .owner-table .btn.owner-icon-btn svg { width: 18px; height: 18px; flex: 0 0 18px; }
        .owner-empty-state { padding: 2rem !important; color: #64748b !important; background: #fbfcfe; }
        .owner-archive-table th:last-child,
        .owner-archive-table td:last-child { width: 330px; text-align: right; }
        .owner-archive-table td:last-child .d-flex { justify-content: flex-end; }

        .owner-archive-actions form { margin: 0; }

        /* Match the established Company Admin/Student interaction language. */
        .owner-mobile-menu-toggle,
        .owner-mobile-notification,
        .owner-mobile-avatar,
        .owner-menu-link,
        .owner-menu-button,
        #ownerManagementTop .btn:not(.owner-password-toggle) {
            transition: transform .16s ease, box-shadow .16s ease, filter .16s ease, background-color .16s ease, border-color .16s ease;
        }

        .owner-mobile-menu-toggle:hover,
        .owner-mobile-menu-toggle:focus-visible,
        .owner-mobile-notification:hover,
        .owner-mobile-notification:focus-visible {
            box-shadow: 0 0 0 .18rem rgba(244, 197, 66, .18);
            transform: translateY(-1px);
        }

        .owner-mobile-menu-toggle:active,
        .owner-mobile-notification:active,
        .owner-mobile-avatar:active { transform: scale(.94); }

        .owner-mobile-avatar:hover,
        .owner-mobile-avatar:focus-visible { transform: translateY(-1px); }

        .owner-menu-link:hover,
        .owner-menu-link:focus,
        .owner-menu-button:hover,
        .owner-menu-button:focus { transform: translateX(.2rem); }

        .owner-menu-link:active,
        .owner-menu-button:active { transform: translateX(.2rem) scale(.98); }

        @media (hover: hover) and (pointer: fine) {
            #ownerManagementTop .btn:not(:disabled):not(.owner-password-toggle):hover { transform: translateY(-2px); box-shadow: 0 7px 15px rgba(15, 23, 42, .14); }
        }

        #ownerManagementTop .btn:not(:disabled):not(.owner-password-toggle):active { transform: scale(.97); box-shadow: none; filter: brightness(.96); }

        @media (hover: hover) and (pointer: fine) {
            .owner-table tbody tr:hover { background: #fffdf5; box-shadow: inset 4px 0 0 rgba(244, 197, 66, .8); }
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
            body > main#ownerManagementTop { padding-top: 1.5rem !important; }
            .owner-mobile-title { font-size: 0; }
            .owner-mobile-title::after { content: "Service Monitor"; font-size: .95rem; }
            .owner-mobile-subtitle { font-size: .72rem; }
            .company-form-section { padding: 1rem !important; }
            .company-geography-kicker { margin-top: -.25rem; }
            .company-form-actions { display: grid; grid-template-columns: 1fr; }
            .company-form-actions .btn { min-height: 44px; }
            .owner-archive-card { padding: 1rem !important; }
            .owner-archive-table { min-width: 0; }
            .owner-archive-table thead { display: none; }
            .owner-archive-table,
            .owner-archive-table tbody,
            .owner-archive-table tr,
            .owner-archive-table td { display: block; width: 100% !important; }
            .owner-archive-table tr { padding: .35rem 1rem; border-bottom: 1px solid var(--owner-line); }
            .owner-archive-table tbody tr:last-child { border-bottom: 0; }
            .owner-archive-table td {
                display: grid;
                grid-template-columns: minmax(6.5rem, 38%) minmax(0, 1fr);
                gap: .75rem;
                align-items: start;
                padding: .65rem 0;
                text-align: left !important;
                white-space: normal;
                border: 0;
                overflow-wrap: anywhere;
            }
            .owner-archive-table td::before {
                color: #475569;
                content: attr(data-label);
                font-size: .76rem;
                font-weight: 800;
                letter-spacing: .035em;
                text-transform: uppercase;
            }
            .owner-archive-table .owner-empty-state { display: block; }
            .owner-archive-table .owner-empty-state::before { content: none; }
            .owner-archive-actions { display: grid !important; grid-template-columns: 1fr; width: 100%; }
            .owner-archive-actions form,
            .owner-archive-actions .btn { width: 100%; }
            .owner-archive-actions .btn { min-height: 44px; }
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

        @media (prefers-reduced-motion: reduce) {
            .owner-mobile-menu-toggle,
            .owner-mobile-notification,
            .owner-mobile-avatar,
            .owner-menu-link,
            .owner-menu-button,
            #ownerManagementTop .btn,
            .company-form-shell .btn,
            .company-form-shell .form-control,
            .company-form-shell .form-select,
            .owner-table tbody tr { transition: none !important; }
        }
    </style>
</head>
<body>

    <header class="owner-mobile-header">
        <div class="owner-header-inner">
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
                <div class="owner-mobile-title text-truncate">School Service Monitoring</div>
                <div class="owner-mobile-subtitle text-truncate">Super Admin</div>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2"><a href="{{ route('notifications.index') }}" class="owner-mobile-notification text-decoration-none" aria-label="Open notifications"><svg width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg></a><a
            href="{{ route('profile.edit') }}"
            class="owner-mobile-avatar"
            aria-label="Open profile settings"
            title="Profile settings"
        >
            {{ mb_strtoupper(mb_substr(auth()->user()->display_name ?? 'S', 0, 1)) }}
        </a></div>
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
                    <h2 class="h5 fw-bold mb-1" id="ownerManagementMobileMenuLabel">School Service Monitoring</h2>
                    <div class="owner-menu-muted small">Super Admin Console</div>
                </div>
            </div>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>

        <div class="offcanvas-body d-flex flex-column pt-3">
            <nav class="d-grid gap-2" aria-label="Super admin navigation">
                <div class="owner-menu-section-label">Management</div>
                <a href="{{ route('superadmin.management.companies') }}" class="owner-menu-link {{ $activePage === 'companies' ? 'section-active' : '' }}">Companies</a>
                <a href="{{ route('superadmin.management.companies.create') }}" class="owner-menu-link owner-menu-sublink {{ $activePage === 'company-create' ? 'section-active' : '' }}">Register Company</a>
                <a href="{{ route('superadmin.management.admins') }}" class="owner-menu-link {{ $activePage === 'admins' ? 'section-active' : '' }}">Company Admins</a>
                <a href="{{ route('superadmin.management.admins.create') }}" class="owner-menu-link owner-menu-sublink {{ $activePage === 'admin-create' ? 'section-active' : '' }}">Create Company Admin</a>
                <a href="{{ route('superadmin.management.archives') }}" class="owner-menu-link {{ $activePage === 'archives' ? 'section-active' : '' }}">Archives</a>
                <a href="{{ route('superadmin.management.maintenance') }}" class="owner-menu-link {{ $activePage === 'maintenance' ? 'section-active' : '' }}">Maintenance</a>

                <div class="owner-menu-section-label">Modules</div>
                <a href="{{ route('superadmin.dashboard') }}" class="owner-menu-link">Dashboard</a>
                <a href="{{ route('superadmin.contact-requests.index') }}" class="owner-menu-link">Contact Requests</a>

                <div class="owner-menu-section-label">Account</div>
                <a href="{{ route('notifications.index') }}" class="owner-menu-link">Notifications</a>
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
    @include('partials.navigation-rail', ['menu' => '#ownerManagementMobileMenu', 'label' => 'Super Admin quick navigation'])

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

        @if (session('warning'))
            <div class="alert alert-warning">
                {{ session('warning') }}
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

        @php
            $pageMeta = match ($activePage) {
                'admins' => ['Company Admins', 'Create and maintain Company Administrator accounts.'],
                'company-create' => ['Register Company', 'Add one transportation provider record.'],
                'admin-create' => ['Create Company Admin', 'Create a Company Administrator account for an active Company.'],
                'archives' => ['Archives', 'Restore archived Companies and Company Admins or permanently delete eligible records.'],
                'maintenance' => ['Maintenance', 'Review safe notification-token and Route-path maintenance guidance.'],
                default => ['Companies', 'Create and maintain transportation provider records.'],
            };
        @endphp

        <section class="owner-panel owner-hero p-4 p-lg-5 mb-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-3">
                <div>
                    <span class="badge rounded-pill owner-badge px-3 py-2 mb-3">Owner Management</span>
                    <h1 class="display-6 fw-bold mb-3">{{ $pageMeta[0] }}</h1>
                    <p class="text-muted mb-0">
                        {{ $pageMeta[1] }}
                    </p>
                </div>
                <div class="align-self-lg-end">
                    <a href="{{ route('superadmin.dashboard') }}" class="btn btn-outline-secondary rounded-pill px-4">
                        Back to Dashboard
                    </a>
                </div>
            </div>
        </section>

        @if (in_array($activePage, ['company-create', 'admin-create'], true))
        <section id="createRecords" class="owner-panel bg-white p-4 p-lg-5 mb-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
                <div>
                    <div class="owner-section-title mb-2">Create Records</div>
                    <h2 class="h4 fw-bold mb-1">{{ $activePage === 'company-create' ? 'Create Company' : 'Create Company Admin' }}</h2>
                    <p class="text-muted mb-0">{{ $activePage === 'company-create' ? 'Add one transportation provider record.' : 'Assign the new Administrator to an active Company.' }}</p>
                </div>
                <a href="{{ $activePage === 'company-create' ? route('superadmin.management.companies') : route('superadmin.management.admins') }}" class="btn btn-outline-secondary rounded-pill px-4 align-self-start align-self-md-end">
                    {{ $activePage === 'company-create' ? 'Back to Companies' : 'Back to Company Admins' }}
                </a>
            </div>

            <div class="row g-4">
                @if ($activePage === 'company-create')
                <div class="col-12" id="ownerBarangayManagement">
                    <div class="border rounded-4 p-3 p-md-4 h-100">
                        <form method="POST" action="{{ route('superadmin.barangays.store') }}" class="company-form-shell" id="companyCreateForm" data-company-create-form data-submit-guard="true" data-registration-form enctype="multipart/form-data" novalidate>
                            @csrf
                            <section class="company-form-section p-3 p-md-4 mb-4" aria-labelledby="company-basic-heading">
                                <div class="company-form-section-kicker mb-1">Company details</div>
                                <h3 class="company-form-section-title h5 mb-1" id="company-basic-heading">Basic Company Information</h3>
                                <p class="text-muted small mb-4">Enter the provider name, its owner, and its primary contact number.</p>
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label for="name" class="form-label">Company Name <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required>
                                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>

                                @include('superadmin.partials.company-owner-fields')

                                <div class="row g-3">
                                    <div class="col-12 col-md-7">
                                        <label for="contact_number" class="form-label">Contact Number <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input type="text" name="contact_number" id="contact_number" class="form-control @error('contact_number') is-invalid @enderror" value="{{ old('contact_number') }}" placeholder="Example: 09XXXXXXXXX" inputmode="tel" maxlength="20" pattern="09[0-9]{9}" autocomplete="tel" required>
                                        @error('contact_number')<div class="invalid-feedback">{{ $message }}</div>@else<div class="form-text">Use an 11-digit Philippine mobile number beginning with 09.</div>@enderror
                                    </div>
                                </div>
                            </section>

                            @include('superadmin.partials.company-geographic-address')

                            @include('superadmin.partials.company-business-permit')

                            {{-- The Reviewer Test Company classification is set from Edit Company only (panel feedback). --}}
                            <div class="company-form-actions">
                                <button type="submit" class="btn company-primary-action rounded-pill px-4" id="companyCreateButton" data-submitting-text="Creating Company...">Create Company</button>
                            </div>
                        </form>

                        @include('superadmin.partials.create-review-modal', [
                            'marker' => 'company-review',
                            'modalId' => 'companyCreateReviewModal',
                            'titleId' => 'companyCreateReviewTitle',
                            'descriptionId' => 'companyCreateReviewDescription',
                            'title' => 'Review Company details',
                            'description' => 'Confirm these details before creating the Company record.',
                            'rows' => [
                                ['label' => 'Company Name', 'id' => 'companyReviewName'],
                                ['label' => 'Owner Name', 'id' => 'companyReviewOwnerName'],
                                ['label' => 'Contact Number', 'id' => 'companyReviewContactNumber'],
                                ['label' => 'Official Address', 'id' => 'companyReviewAddress'],
                                ['label' => 'Business Permit Number', 'id' => 'companyReviewPermitNumber'],
                                ['label' => 'Issuing LGU', 'id' => 'companyReviewPermitIssuer'],
                                ['label' => 'Expiry Date', 'id' => 'companyReviewPermitExpiry'],
                                ['label' => 'Private Document', 'id' => 'companyReviewPermitFilename'],
                            ],
                            'backButtonId' => 'companyReviewBackButton',
                            'confirmButtonId' => 'companyReviewConfirmButton',
                        ])
                    </div>
                </div>
                @endif

                @if ($activePage === 'admin-create')
                <div class="col-12" id="ownerBarangayAdminManagement">
                    <div class="border rounded-4 p-3 p-md-4 h-100">
                        <form method="POST" action="{{ route('superadmin.admins.store') }}" class="company-form-shell" id="companyAdminCreateForm" data-company-admin-create-form data-submit-guard="true" data-registration-form novalidate>
                            @csrf

                            <section class="company-form-section p-3 p-md-4 mb-4" aria-labelledby="admin-personal-heading">
                            <div class="company-form-section-kicker mb-1">Administrator details</div>
                            <h3 class="company-form-section-title h5 mb-1" id="admin-personal-heading">Personal Information</h3>
                            <p class="text-muted small mb-4">Use the Administrator's complete and accurate name.</p>
                            <div class="row g-3">
                                <div class="col-12 col-md-6 col-xl-4">
                                    <label for="admin_first_name" class="form-label">First Name</label>
                                    <input type="text" name="first_name" id="admin_first_name" class="form-control @error('first_name') is-invalid @enderror" value="{{ old('first_name') }}" autocomplete="given-name" required>
                                    @error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12 col-md-6 col-xl-3">
                                    <label for="admin_middle_name" class="form-label">Middle Name <span class="text-muted">(Optional)</span></label>
                                    <input type="text" name="middle_name" id="admin_middle_name" class="form-control @error('middle_name') is-invalid @enderror" value="{{ old('middle_name') }}" autocomplete="additional-name">
                                    @error('middle_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <div class="form-text">Full middle name or initial, for example C.</div>
                                </div>
                                <div class="col-12 col-md-8 col-xl-3">
                                    <label for="admin_last_name" class="form-label">Last Name</label>
                                    <input type="text" name="last_name" id="admin_last_name" class="form-control @error('last_name') is-invalid @enderror" value="{{ old('last_name') }}" autocomplete="family-name" required>
                                    @error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12 col-md-4 col-xl-2">
                                    <label for="admin_suffix" class="form-label">Suffix <span class="text-muted">(Optional)</span></label>
                                    <input type="text" name="suffix" id="admin_suffix" class="form-control @error('suffix') is-invalid @enderror" value="{{ old('suffix') }}" placeholder="Jr., Sr., II, III" autocomplete="honorific-suffix">
                                    @error('suffix')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            </section>

                            <section class="company-form-section p-3 p-md-4 mb-4" aria-labelledby="admin-contact-heading">
                            <div class="company-form-section-kicker mb-1">Assignment</div>
                            <h3 class="company-form-section-title h5 mb-1" id="admin-contact-heading">Contact and Company Assignment</h3>
                            <p class="text-muted small mb-4">Set the account contact details and authorized Company.</p>
                            <div class="row g-3">
                            <div class="col-12 col-md-7">
                                <label for="admin_email" class="form-label">Email</label>
                                <input type="email" name="email" id="admin_email" data-email-availability-scope="account" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required>
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12 col-md-5">
                                <label for="admin_contact_number" class="form-label">Contact Number</label>
                                <input
                                    type="text"
                                    name="contact_number"
                                    id="admin_contact_number"
                                    class="form-control @error('contact_number') is-invalid @enderror"
                                    value="{{ old('contact_number') }}"
                                    placeholder="Example: 09XXXXXXXXX"
                                    inputmode="tel"
                                    maxlength="20"
                                    pattern="09[0-9]{9}"
                                    autocomplete="tel"
                                >
                                @error('contact_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12">
                                <label for="barangay_id" class="form-label">Assigned Company</label>
                                <select name="barangay_id" id="barangay_id" class="form-select @error('barangay_id') is-invalid @enderror" required>
                                    <option value="">-- Select Company --</option>
                                    @foreach ($activeBarangays as $barangay)
                                        <option value="{{ $barangay->id }}" {{ old('barangay_id') == $barangay->id ? 'selected' : '' }}>
                                            {{ $barangay->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('barangay_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            </div>
                            </section>

                            <section class="company-form-section company-form-classification p-3 p-md-4 mb-4" aria-labelledby="admin-security-heading">
                            <div class="company-form-section-kicker mb-1">Account access</div>
                            <h3 class="company-form-section-title h5 mb-1" id="admin-security-heading">Account and Security</h3>
                            <p class="text-muted small mb-4">Create a strong initial password for this Administrator.</p>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="password" class="form-label">Password</label>
                                    <div class="owner-password-field">
                                        <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" minlength="12" autocomplete="new-password" required>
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
                                    @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    <div class="form-text">Use 12+ characters with uppercase, lowercase, a number, and a symbol.</div>
                                </div>
                                <div class="col-md-6">
                                    <label for="password_confirmation" class="form-label">Confirm Password</label>
                                    <div class="owner-password-field">
                                        <input type="password" name="password_confirmation" id="password_confirmation" class="form-control @error('password_confirmation') is-invalid @enderror" minlength="12" autocomplete="new-password" required>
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
                                    @error('password_confirmation')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            </section>

                            <div class="company-form-actions">
                                <button type="submit" class="btn company-primary-action rounded-pill px-4" id="companyAdminCreateButton" data-submitting-text="Creating Company Admin...">Create Company Admin</button>
                            </div>
                        </form>

                        @include('superadmin.partials.create-review-modal', [
                            'marker' => 'company-admin-review',
                            'modalId' => 'companyAdminCreateReviewModal',
                            'titleId' => 'companyAdminCreateReviewTitle',
                            'descriptionId' => 'companyAdminCreateReviewDescription',
                            'title' => 'Review Company Admin details',
                            'description' => 'Confirm these details before creating the Company Admin account.',
                            'rows' => [
                                ['label' => 'Full Name', 'id' => 'companyAdminReviewFullName'],
                                ['label' => 'Email', 'id' => 'companyAdminReviewEmail'],
                                ['label' => 'Assigned Company', 'id' => 'companyAdminReviewCompany'],
                                ['label' => 'Contact Number', 'id' => 'companyAdminReviewContactNumber'],
                            ],
                            'backButtonId' => 'companyAdminReviewBackButton',
                            'confirmButtonId' => 'companyAdminReviewConfirmButton',
                        ])
                    </div>
                </div>
                @endif
            </div>
        </section>
        @endif

        @if (in_array($activePage, ['companies', 'admins'], true))
        <section id="activeRecords" class="owner-panel bg-white p-4 p-lg-5 mb-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
                <div>
                    <div class="owner-section-title mb-2">Active Records</div>
                    <h2 class="h4 fw-bold mb-1">{{ $activePage === 'companies' ? 'Companies' : 'Company Admins' }}</h2>
                    <p class="text-muted mb-0">Current {{ $activePage === 'companies' ? 'Company' : 'Company Administrator' }} records.</p>
                </div>
                <a href="{{ $activePage === 'companies' ? route('superadmin.management.companies.create') : route('superadmin.management.admins.create') }}" class="btn btn-success rounded-pill px-4 align-self-start align-self-md-end" data-create-record-link>
                    {{ $activePage === 'companies' ? 'Register New Company' : 'Create Company Admin' }}
                </a>
            </div>

            @if ($activePage === 'companies')
            <div>
                <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                    <h3 class="h5 fw-bold mb-0">List of Companies</h3>
                    <span class="badge text-bg-light border">{{ $barangays->count() }} records</span>
                </div>

                <div class="table-responsive">
                    <table class="table owner-table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Company</th>
                                <th>Owner</th>
                                <th>Contact</th>
                                <th>Address</th>
                                <th>Business Permit</th>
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
                                    <td>
                                        @if ($barangay->owner_full_name)
                                            {{ $barangay->owner_full_name }}
                                        @else
                                            <span class="text-muted">Not recorded</span>
                                        @endif
                                    </td>
                                    <td>{{ $barangay->contact_number ?? 'N/A' }}</td>
                                    <td class="company-address-cell">{{ $barangay->address ?? 'N/A' }}</td>
                                    <td>
                                        @if ($barangay->business_permit_document)
                                            @if ($barangay->business_permit_expiry_date?->lt(today()))
                                                <span class="badge bg-danger">Expired</span>
                                                <div class="small text-danger mt-1">Recorded expiry date has passed.</div>
                                            @else
                                                <span class="badge bg-success">Recorded</span>
                                            @endif
                                            <a href="{{ route('files.company-business-permit', $barangay->id) }}" class="small fw-semibold ms-1 text-nowrap">View Permit</a>
                                        @else
                                            <span class="text-muted">Not recorded</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($barangay->is_active)
                                            <span class="badge bg-success">Active</span>
                                        @else
                                            <span class="badge bg-secondary">Inactive</span>
                                        @endif
                                    </td>
                                    <td class="company-table-actions owner-table-actions">
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            <a href="{{ route('superadmin.barangays.edit', $barangay->id) }}" class="btn btn-warning btn-sm">
                                                Edit
                                            </a>

                                            <form method="POST" action="{{ route('superadmin.barangays.destroy', $barangay->id) }}" data-submit-guard="true">
                                                @csrf
                                                @method('DELETE')
                                                <span class="d-none" data-confirm-record-name>{{ $barangay->name }}</span>
                                                <button type="button" class="btn btn-danger btn-sm"
                                                    data-destructive-confirmation
                                                    data-confirm-title="Archive Company?"
                                                    data-confirm-description="This Company will leave active records and move to Archives, where it may be restored. Archiving is blocked while linked Company Admin accounts remain."
                                                    data-confirm-record-label="Company"
                                                    data-confirm-label="Archive Company"
                                                    data-confirm-submitting-text="Archiving..."
                                                    data-confirm-variant="warning">
                                                    Archive
                                                </button>
                                                <button type="submit" class="d-none" data-confirm-original-submit data-submitting-text="Archiving..." tabindex="-1" aria-hidden="true">Archive Company</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center owner-empty-state">No Companies found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            @if ($activePage === 'admins')
            <div>
                <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                    <h3 class="h5 fw-bold mb-0">List of Company Admins</h3>
                    <span class="badge text-bg-light border">{{ $admins->count() }} records</span>
                </div>

                <div class="table-responsive">
                    <table class="table owner-table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Company</th>
                                <th>Contact</th>
                                <th>Status</th>
                                <th style="min-width: 170px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($admins as $admin)
                                <tr>
                                    <td>{{ $admin->id }}</td>
                                    <td class="fw-semibold">{{ $admin->formal_name }}</td>
                                    <td>{{ $admin->email }}</td>
                                    <td>{{ $admin->barangay->name ?? 'No Company' }}</td>
                                    <td>{{ $admin->contact_number ?? 'N/A' }}</td>
                                    <td>
                                        @if ($admin->is_active)
                                            <span class="badge bg-success">Active</span>
                                        @else
                                            <span class="badge bg-secondary">Inactive</span>
                                        @endif
                                        @unless ($admin->hasVerifiedEmail())
                                            <span class="badge bg-warning text-dark" data-admin-email-unconfirmed>Email not confirmed</span>
                                        @endunless
                                    </td>
                                    <td class="owner-table-actions">
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            <a href="{{ route('superadmin.admins.edit', $admin->id) }}" class="btn btn-warning btn-sm owner-icon-btn" title="Edit" aria-label="Edit {{ $admin->formal_name }}">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                                <span class="visually-hidden">Edit</span>
                                            </a>

                                            @unless ($admin->hasVerifiedEmail())
                                                <form method="POST" action="{{ route('superadmin.admins.resend-verification', $admin->id) }}" data-submit-guard="true">
                                                    @csrf
                                                    <button type="submit" class="btn btn-outline-success btn-sm owner-icon-btn" title="Resend confirmation email" aria-label="Resend confirmation email to {{ $admin->formal_name }}" data-submitting-text="">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                                                        <span class="visually-hidden">Resend confirmation</span>
                                                    </button>
                                                </form>
                                            @endunless

                                            <form method="POST" action="{{ route('superadmin.admins.destroy', $admin->id) }}" data-submit-guard="true">
                                                @csrf
                                                @method('DELETE')
                                                <span class="d-none" data-confirm-record-name>{{ $admin->formal_name }}</span>
                                                <button type="button" class="btn btn-danger btn-sm owner-icon-btn" title="Archive" aria-label="Archive {{ $admin->formal_name }}"
                                                    data-destructive-confirmation
                                                    data-confirm-title="Archive Company Admin?"
                                                    data-confirm-description="This Company Admin will leave active records and move to Archives, where the record may be restored. Existing access tokens are revoked after a successful archive."
                                                    data-confirm-record-label="Company Admin"
                                                    data-confirm-label="Archive Company Admin"
                                                    data-confirm-submitting-text="Archiving..."
                                                    data-confirm-variant="warning">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="4" rx="1"/><path d="M5 8v11a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8"/><path d="M10 12h4"/></svg>
                                                    <span class="visually-hidden">Archive</span>
                                                </button>
                                                <button type="submit" class="d-none" data-confirm-original-submit data-submitting-text="Archiving..." tabindex="-1" aria-hidden="true">Archive Company Admin</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center owner-empty-state">No Company Admins found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @endif
        </section>
        @endif

        @if ($activePage === 'archives')
        <section id="archivedRecords" class="owner-panel bg-white p-4 p-lg-5 mb-4">
            <div class="mb-4">
                <div class="owner-section-title mb-2">Archived Records</div>
                <h2 class="h4 fw-bold mb-1">Restore or Permanently Delete</h2>
                <p class="text-muted mb-0">Archived records are kept here for recovery or final cleanup.</p>
            </div>

            <div class="row g-4">
                <div class="col-12">
                    <div class="border rounded-4 p-4 h-100 owner-archive-card">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                            <h3 class="h5 fw-bold mb-0">Archived Companies</h3>
                            <span class="badge text-bg-light border">{{ $deletedBarangays->count() }} records</span>
                        </div>

                        <div class="table-responsive">
                            <table class="table owner-table owner-archive-table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Company</th>
                                        <th>Business Permit</th>
                                        <th style="min-width: 220px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($deletedBarangays as $barangay)
                                        <tr>
                                            <td data-label="ID">{{ $barangay->id }}</td>
                                            <td data-label="Company" class="fw-semibold">{{ $barangay->name }}</td>
                                            <td data-label="Business Permit">
                                                @if ($barangay->business_permit_document)
                                                    <a href="{{ route('files.company-business-permit', $barangay->id) }}" class="btn btn-outline-primary btn-sm">View Permit</a>
                                                @else
                                                    <span class="text-muted">No document</span>
                                                @endif
                                            </td>
                                            <td data-label="Actions" class="owner-table-actions">
                                                <div class="d-flex flex-wrap align-items-center gap-2 owner-archive-actions">
                                                    <form method="POST" action="{{ route('superadmin.barangays.restore', $barangay->id) }}" data-submit-guard="true">
                                                        @csrf
                                                        <button type="submit" class="btn btn-primary btn-sm">
                                                            Restore
                                                        </button>
                                                    </form>

                                                    <form method="POST" action="{{ route('superadmin.barangays.forceDelete', $barangay->id) }}" data-submit-guard="true">
                                                        @csrf
                                                        @method('DELETE')
                                                        <span class="d-none" data-confirm-record-name>{{ $barangay->name }}</span>
                                                        <button type="button" class="btn btn-danger btn-sm"
                                                            data-destructive-confirmation
                                                            data-confirm-title="Permanently delete Company?"
                                                            data-confirm-description="This permanently removes the archived Company record and its stored Business Permit document, if present. This action cannot be undone."
                                                            data-confirm-record-label="Archived Company"
                                                            data-confirm-label="Delete Permanently"
                                                            data-confirm-submitting-text="Deleting...">
                                                            Permanently Delete
                                                        </button>
                                                        <button type="submit" class="d-none" data-confirm-original-submit data-submitting-text="Deleting..." tabindex="-1" aria-hidden="true">Delete Company Permanently</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center owner-empty-state">No archived Companies found.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <div class="border rounded-4 p-4 h-100 owner-archive-card">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                            <h3 class="h5 fw-bold mb-0">Archived Company Admins</h3>
                            <span class="badge text-bg-light border">{{ $deletedAdmins->count() }} records</span>
                        </div>

                        <div class="table-responsive">
                            <table class="table owner-table owner-archive-table table-hover align-middle">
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
                                            <td data-label="ID">{{ $admin->id }}</td>
                                            <td data-label="Name" class="fw-semibold">{{ $admin->formal_name }}</td>
                                            <td data-label="Email">{{ $admin->email }}</td>
                                            <td data-label="Actions" class="owner-table-actions">
                                                <div class="d-flex flex-wrap align-items-center gap-2 owner-archive-actions">
                                                    <form method="POST" action="{{ route('superadmin.admins.restore', $admin->id) }}" data-submit-guard="true">
                                                        @csrf
                                                        <button type="submit" class="btn btn-primary btn-sm">
                                                            Restore
                                                        </button>
                                                    </form>

                                                    <form method="POST" action="{{ route('superadmin.admins.forceDelete', $admin->id) }}" data-submit-guard="true">
                                                        @csrf
                                                        @method('DELETE')
                                                        <span class="d-none" data-confirm-record-name>{{ $admin->formal_name }}</span>
                                                        <button type="button" class="btn btn-danger btn-sm"
                                                            data-destructive-confirmation
                                                            data-confirm-title="Permanently delete Company Admin?"
                                                            data-confirm-description="This permanently removes the archived Company Admin account record. Existing access tokens are revoked. This action cannot be undone."
                                                            data-confirm-record-label="Archived Company Admin"
                                                            data-confirm-label="Delete Permanently"
                                                            data-confirm-submitting-text="Deleting...">
                                                            Permanently Delete
                                                        </button>
                                                        <button type="submit" class="d-none" data-confirm-original-submit data-submitting-text="Deleting..." tabindex="-1" aria-hidden="true">Delete Company Admin Permanently</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center owner-empty-state">No archived Company Admins found.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        @endif

        @if ($activePage === 'maintenance')
        <section id="routeMaintenance" class="owner-panel bg-white p-4 p-lg-5 mb-4">
            <div class="mb-4">
                <div class="owner-section-title mb-2">Maintenance</div>
                <h2 class="h4 fw-bold mb-1">FCM Token Maintenance</h2>
                <p class="text-muted mb-0">
                    These notes are for safe system-level web notification token review. Company Admins do not need database access for normal notification use.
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
                    These commands are for system-level route path backfill or regeneration. Company Admins do not need terminal commands for normal route management.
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
        @endif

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

            function registerCreateReview(options) {
                const form = document.querySelector(options.formSelector);
                const modalElement = document.getElementById(options.modalId);

                if (!form || !modalElement || !window.bootstrap?.Modal) {
                    return;
                }

                const reviewModal = window.bootstrap.Modal.getOrCreateInstance(modalElement);
                const createButton = document.getElementById(options.createButtonId);
                const confirmButton = document.getElementById(options.confirmButtonId);
                const backButton = document.getElementById(options.backButtonId);
                const closeButton = modalElement.querySelector('[data-create-review-close]');
                let confirmationInProgress = false;

                modalElement.addEventListener('show.bs.modal', function () {
                    document.documentElement.classList.add('create-review-modal-open');
                });

                modalElement.addEventListener('hide.bs.modal', function (event) {
                    if (confirmationInProgress) {
                        event.preventDefault();
                    }
                });

                function normalizedValue(fieldName) {
                    return form.elements.namedItem(fieldName)?.value.trim().replace(/\s+/g, ' ') || '';
                }

                function setReviewText(elementId, value) {
                    const output = document.getElementById(elementId);

                    if (output) {
                        output.textContent = value;
                    }
                }

                form.addEventListener('submit', function (event) {
                    if (event.defaultPrevented || form.dataset.reviewConfirmed === 'true') {
                        return;
                    }

                    if (!form.checkValidity()) {
                        return;
                    }

                    event.preventDefault();
                    options.populate({ form, normalizedValue, setReviewText });
                    reviewModal.show();
                });

                confirmButton?.addEventListener('click', function () {
                    if (confirmationInProgress || form.dataset.submitting === 'true') {
                        return;
                    }

                    confirmationInProgress = true;
                    form.dataset.reviewConfirmed = 'true';
                    confirmButton.disabled = true;
                    confirmButton.setAttribute('aria-disabled', 'true');
                    backButton?.setAttribute('disabled', 'disabled');
                    closeButton?.setAttribute('disabled', 'disabled');
                    closeButton?.setAttribute('aria-disabled', 'true');
                    form.requestSubmit(createButton || undefined);
                });

                modalElement.addEventListener('hidden.bs.modal', function () {
                    document.documentElement.classList.remove('create-review-modal-open');

                    if (form.dataset.submitting !== 'true') {
                        confirmationInProgress = false;
                        delete form.dataset.reviewConfirmed;
                        confirmButton?.removeAttribute('disabled');
                        confirmButton?.removeAttribute('aria-disabled');
                        backButton?.removeAttribute('disabled');
                        closeButton?.removeAttribute('disabled');
                        closeButton?.removeAttribute('aria-disabled');
                    }
                });
            }

            registerCreateReview({
                formSelector: '[data-company-admin-create-form]',
                modalId: 'companyAdminCreateReviewModal',
                createButtonId: 'companyAdminCreateButton',
                confirmButtonId: 'companyAdminReviewConfirmButton',
                backButtonId: 'companyAdminReviewBackButton',
                populate: ({ form, normalizedValue, setReviewText }) => {
                    const fullName = [
                        normalizedValue('first_name'),
                        normalizedValue('middle_name'),
                        normalizedValue('last_name'),
                        normalizedValue('suffix'),
                    ].filter(Boolean).join(' ');
                    const companySelect = form.elements.namedItem('barangay_id');
                    const assignedCompany = companySelect?.selectedOptions?.[0]?.textContent.trim() || '';

                    setReviewText('companyAdminReviewFullName', fullName);
                    setReviewText('companyAdminReviewEmail', normalizedValue('email'));
                    setReviewText('companyAdminReviewCompany', assignedCompany);
                    setReviewText('companyAdminReviewContactNumber', normalizedValue('contact_number') || 'Not provided');
                },
            });

            registerCreateReview({
                formSelector: '[data-company-create-form]',
                modalId: 'companyCreateReviewModal',
                createButtonId: 'companyCreateButton',
                confirmButtonId: 'companyReviewConfirmButton',
                backButtonId: 'companyReviewBackButton',
                populate: ({ form, normalizedValue, setReviewText }) => {
                    const selectedText = (fieldName) => {
                        const select = form.elements.namedItem(fieldName);
                        return select?.selectedOptions?.[0]?.textContent.trim() || '';
                    };
                    const address = [
                        selectedText('psgc_barangay_code'),
                        selectedText('psgc_city_municipality_code'),
                        normalizedValue('psgc_province_code') ? selectedText('psgc_province_code') : '',
                        selectedText('psgc_region_code'),
                    ].filter(Boolean).join(', ');
                    const expiryValue = normalizedValue('business_permit_expiry_date');
                    const expiryDate = expiryValue
                        ? new Intl.DateTimeFormat('en-PH', { dateStyle: 'medium' }).format(new Date(`${expiryValue}T00:00:00`))
                        : '';
                    const permitFile = form.elements.namedItem('business_permit_document')?.files?.[0];

                    const ownerName = [
                        normalizedValue('owner_first_name'),
                        normalizedValue('owner_middle_name'),
                        normalizedValue('owner_last_name'),
                        normalizedValue('owner_suffix'),
                    ].filter(Boolean).join(' ');

                    setReviewText('companyReviewName', normalizedValue('name'));
                    setReviewText('companyReviewOwnerName', ownerName);
                    setReviewText('companyReviewContactNumber', normalizedValue('contact_number'));
                    setReviewText('companyReviewAddress', address);
                    setReviewText('companyReviewPermitNumber', normalizedValue('business_permit_number'));
                    setReviewText('companyReviewPermitIssuer', normalizedValue('business_permit_issuing_lgu'));
                    setReviewText('companyReviewPermitExpiry', expiryDate);
                    setReviewText('companyReviewPermitFilename', permitFile?.name || 'No file selected');
                    document.getElementById('companyReviewTestClassification')?.classList.toggle(
                        'd-none',
                        !form.elements.namedItem('is_test')?.checked
                    );
                },
            });
        });
    </script>

    @include('partials.registration-client-validation')
    @include('partials.destructive-confirmation-modal')
    @include('partials.submit-guard')
    @include('partials.toast-notifications')
    @include('partials.fcm-init')
</body>
</html>
