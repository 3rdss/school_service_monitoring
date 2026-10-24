<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>School Service Monitoring System</title>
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
            background: #f5f8f6;
            color: #17211b;
        }

        .public-nav {
            background: rgba(255, 255, 255, .94);
            border-bottom: 1px solid var(--site-line);
            backdrop-filter: blur(10px);
        }

        .brand-mark {
            width: 52px;
            height: 52px;
        }

        .hero-section {
            min-height: 560px;
            background: linear-gradient(110deg, #e9f6ee 0%, #f8fbf9 100%);
            border-bottom: 1px solid var(--site-line);
        }

        .hero-panel,
        .feature-card,
        .app-download-card,
        .contact-card,
        .office-card,
        .step-card {
            border: 1px solid var(--site-line);
            border-radius: .75rem;
            box-shadow: 0 6px 18px rgba(20, 83, 45, .06);
        }

        .hero-panel {
            border-left: 6px solid var(--site-green);
            border-radius: .6rem;
            background: #ffffff;
            box-shadow: 0 3px 10px rgba(20, 83, 45, .05);
        }

        .app-download-section {
            background: #ffffff;
        }

        .app-download-card {
            border-left: 6px solid var(--site-green);
            background: linear-gradient(120deg, #f0fbf5 0%, #ffffff 72%);
        }

        .app-download-qr {
            width: 132px;
            height: 132px;
            object-fit: contain;
        }

        .section-label {
            display: inline-block;
            color: var(--site-green);
            font-size: .78rem;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .accent-badge {
            color: #664b00;
            background: rgba(244, 197, 66, .22);
            border: 1px solid rgba(244, 197, 66, .42);
        }

        .feature-icon,
        .step-number {
            width: 46px;
            height: 46px;
            border-radius: 50%;
            font-weight: 800;
        }

        .feature-icon {
            color: var(--site-green);
            background: #d1fae5;
        }

        .feature-icon svg {
            width: 23px;
            height: 23px;
            stroke: currentColor;
        }

        .service-point {
            display: flex;
            align-items: flex-start;
            gap: .75rem;
            padding: .85rem 0;
            border-top: 1px solid var(--site-line);
        }

        .service-point:first-child {
            padding-top: 0;
            border-top: 0;
        }

        .service-point .feature-icon {
            width: 38px;
            height: 38px;
            flex: 0 0 38px;
        }

        .service-point .feature-icon svg {
            width: 19px;
            height: 19px;
        }

        .office-card {
            border-left: 6px solid var(--site-gold);
            background: #ffffff;
        }

        .contact-card {
            background: #ffffff;
        }

        .contact-item {
            border: 1px solid var(--site-line);
            border-radius: .9rem;
            background: #f8fafc;
        }

        .contact-form-card {
            border: 1px solid var(--site-line);
            border-radius: 1rem;
            background: #ffffff;
            box-shadow: 0 14px 34px rgba(20, 83, 45, .08);
        }

        .step-number {
            color: #ffffff;
            background: var(--site-green);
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

        .hero-action-btn {
            transition: transform .16s ease, box-shadow .16s ease, filter .16s ease, background-color .16s ease, border-color .16s ease;
        }

        .hero-action-btn:focus-visible {
            outline: 3px solid rgba(244, 197, 66, .7);
            outline-offset: 3px;
        }

        @media (hover: hover) and (pointer: fine) {
            .hero-action-btn:hover {
                transform: translateY(-2px);
                box-shadow: 0 8px 18px rgba(20, 83, 45, .16);
            }
        }

        .hero-action-btn:active {
            transform: translateY(1px) scale(.97);
            box-shadow: none !important;
            filter: brightness(.96);
        }

        @media (prefers-reduced-motion: reduce) {
            .hero-action-btn {
                transition: none;
            }
        }

        @media (max-width: 767.98px) {
            .public-nav .container {
                gap: .5rem;
                padding-top: .25rem;
                padding-bottom: .25rem;
            }

            .public-nav .navbar-brand {
                width: 100%;
                align-items: center !important;
            }

            .public-nav .navbar-brand span:last-child {
                line-height: 1.15;
                overflow-wrap: anywhere;
            }

            .public-nav .ms-auto {
                width: 100%;
                justify-content: stretch;
                gap: .375rem !important;
            }

            .public-nav .ms-auto .btn {
                flex: 1 1 48%;
                min-height: 42px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }

            .hero-section {
                min-height: auto;
                padding-top: 1rem !important;
                padding-bottom: 1rem !important;
            }

            .hero-section .container {
                padding-top: 1.25rem !important;
                padding-bottom: 1.25rem !important;
            }

            main > section:not(.hero-section) {
                padding-top: .75rem !important;
                padding-bottom: .75rem !important;
            }

            main > section:not(.hero-section) .container {
                padding-top: 1rem !important;
                padding-bottom: 1rem !important;
            }

            .hero-section .display-4 {
                font-size: 2rem;
                line-height: 1.12;
            }

            .hero-section .lead {
                font-size: 1.03rem;
            }

            .hero-section .d-flex.flex-wrap.gap-3 .btn {
                width: 100%;
                min-height: 46px;
            }

            .hero-panel,
            .app-download-card,
            .office-card,
            .contact-card,
            .contact-form-card {
                padding: 1rem !important;
                border-radius: 14px;
            }

            .hero-panel {
                border-left-width: 6px;
            }

            .app-download-card .btn {
                width: 100%;
                min-height: 48px;
            }

            .app-download-qr-wrap {
                width: 100%;
                text-align: center;
            }

            .feature-card,
            .step-card {
                border-radius: 14px;
            }

            .feature-card .card-body,
            .step-card .card-body {
                padding: 1rem !important;
            }

            .feature-icon,
            .step-number {
                width: 42px;
                height: 42px;
                font-size: .78rem;
                flex: 0 0 42px;
            }

            .brand-mark {
                width: 52px;
                height: 52px;
                flex: 0 0 52px;
            }

            .contact-item {
                padding: 1rem !important;
                border-radius: 12px;
            }

            .contact-card .btn,
            .contact-form-card .btn {
                width: 100%;
                min-height: 44px;
            }

            footer .container {
                text-align: center;
                align-items: center;
            }

            h1,
            h2,
            h3,
            .fw-bold {
                overflow-wrap: anywhere;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg public-nav sticky-top">
        <div class="container py-2">
            <a class="navbar-brand d-flex align-items-center gap-3 fw-bold" href="{{ url('/') }}">
                @include('partials.brand-logo', ['size' => 52, 'class' => 'brand-mark', 'alt' => ''])
                <span>School Service Monitoring</span>
            </a>

            <div class="ms-auto d-flex align-items-center gap-2 flex-wrap">
                <a href="{{ route('student.register.create') }}" class="btn btn-sm btn-outline-success rounded-pill px-3">
                    Student Registration
                </a>
                <a href="{{ route('parent.register.create') }}" class="btn btn-sm btn-outline-success rounded-pill px-3">
                    Parent Registration
                </a>
                <a href="{{ route('login') }}" class="btn btn-sm btn-system-green rounded-pill px-3">
                    Log In
                </a>
                <a href="#android-app" class="btn btn-sm btn-link text-success text-decoration-none px-2">
                    Android App
                </a>
                @if (config('features.public_contact_requests'))
                <a href="#contact-us" class="btn btn-sm btn-link text-secondary text-decoration-none px-2">
                    Contact Us
                </a>
                @endif
            </div>
        </div>
    </nav>

    <main>
        <section class="hero-section d-flex align-items-center py-5">
            <div class="container py-5">
                <div class="row align-items-center g-4">
                    <div class="col-lg-7">
                        <span class="badge rounded-pill accent-badge px-3 py-2 mb-3">
                            School Transport Service
                        </span>
                        <h1 class="display-4 fw-bold mb-3">
                            Know your school service status before and during every trip.
                        </h1>
                        <p class="lead text-muted mb-4">
                            A web-based system for Company-operated school service buses, helping students, parents, drivers, and Company Admins stay connected from route start to boarding.
                        </p>
                        <div class="d-flex flex-wrap gap-3">
                            <a href="{{ route('student.register.create') }}" class="btn btn-system-green btn-lg rounded-pill px-4 hero-action-btn">
                                Register as Student
                            </a>
                            <a href="{{ route('parent.register.create') }}" class="btn btn-outline-success btn-lg rounded-pill px-4 hero-action-btn">
                                Register as Parent
                            </a>
                            <a href="{{ route('login') }}" class="btn btn-outline-secondary btn-lg rounded-pill px-4 hero-action-btn">
                                Log In
                            </a>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="hero-panel p-4 p-lg-5">
                            <div class="d-flex align-items-center gap-3 mb-4">
                                <div class="feature-icon d-inline-flex align-items-center justify-content-center" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M6 17h12M7 17v2M17 17v2M5 14V7a3 3 0 0 1 3-3h8a3 3 0 0 1 3 3v7a3 3 0 0 1-3 3H8a3 3 0 0 1-3-3Z"/>
                                        <path d="M5 10h14M8 13h.01M16 13h.01"/>
                                    </svg>
                                </div>
                                <div>
                                    <div class="text-success fw-semibold small">Trip information</div>
                                    <h2 class="h4 fw-bold mb-0">What you can check during a trip</h2>
                                </div>
                            </div>
                            <div>
                                <div class="service-point">
                                    <div class="feature-icon d-inline-flex align-items-center justify-content-center" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M12 21s6-5.2 6-11a6 6 0 1 0-12 0c0 5.8 6 11 6 11Z"/><circle cx="12" cy="10" r="2"/>
                                        </svg>
                                    </div>
                                    <div><div class="fw-bold">Bus location</div><div class="small text-muted">View the assigned bus and available location updates.</div></div>
                                </div>
                                <div class="service-point">
                                    <div class="feature-icon d-inline-flex align-items-center justify-content-center" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM15 14h2M20 14v3M14 18h3M20 20h.01"/>
                                        </svg>
                                    </div>
                                    <div><div class="fw-bold">Boarding record</div><div class="small text-muted">Check whether student boarding was recorded through QR verification.</div></div>
                                </div>
                                <div class="service-point">
                                    <div class="feature-icon d-inline-flex align-items-center justify-content-center" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M4 20v-7a8 8 0 0 1 16 0v7M8 20v-6M16 20v-6M9 8a3 3 0 0 1 6 0"/>
                                        </svg>
                                    </div>
                                    <div><div class="fw-bold">Company access</div><div class="small text-muted">Records and approvals are limited to the assigned Company.</div></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="app-download-section py-4" id="android-app">
            <div class="container py-4">
                <div class="app-download-card p-4 p-lg-5">
                    <div class="row align-items-center g-4">
                        <div class="col-lg-7">
                            <span class="section-label mb-2">Android access</span>
                            <h2 class="fw-bold mb-3">Get the Android App</h2>
                            <p class="text-muted fs-5 mb-4">
                                <strong>New Student or Parent?</strong> Create your account on this website first. After registration, log in to the Android app to check your approval status. Transport features become available once your account is approved.
                            </p>
                            <a
                                href="{{ url('/downloads/school-service-monitoring-v1.0.7.apk') }}"
                                class="btn btn-system-green btn-lg rounded-pill px-4 hero-action-btn"
                                download="school-service-monitoring-android.apk"
                            >
                                Download Android App
                            </a>
                            <p class="small text-muted mt-3 mb-0">
                                Android may ask you to allow installation from your browser or file manager. For your safety, download the app only from this official website.
                            </p>
                        </div>
                        <div class="col-lg-5">
                            <div class="d-flex flex-column flex-sm-row flex-lg-row align-items-center justify-content-lg-end gap-3">
                                <a
                                    href="{{ url('/downloads/school-service-monitoring-v1.0.7.apk') }}"
                                    class="app-download-qr-wrap"
                                    aria-label="Download the Android app"
                                >
                                    <img
                                        src="{{ asset('images/android-app-download-v1.0.7-qr.svg') }}"
                                        alt="QR code for the Android app download"
                                        width="132"
                                        height="132"
                                        class="app-download-qr img-fluid rounded-3 border bg-white p-1"
                                    >
                                </a>
                                <p class="small text-muted mb-0" style="max-width: 16rem;">
                                    Scan with an Android phone or use the download button. Verify that the address belongs to the official School Service Monitoring website.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        @if (config('features.public_contact_requests'))
        <section class="py-4 bg-white">
            <div class="container py-4">
                <div class="office-card p-4 p-lg-5">
                    <div class="row align-items-center g-4">
                        <div class="col-lg-5">
                            <span class="section-label mb-3">For Barangay and SK Offices</span>
                            <h2 class="fw-bold mb-3">Want to manage your school transport Company?</h2>
                            <p class="text-muted mb-0">
                                Barangay or SK officers who coordinate with a school transport Company can request access from the system owner. Once the admin account is created, the Company can manage its own records and daily operations.
                            </p>
                        </div>
                        <div class="col-lg-7">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <div class="bg-light rounded-4 p-3 h-100">
                                        <div class="small text-muted mb-1">Step 1</div>
                                        <div class="fw-bold">Contact the system owner</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="bg-light rounded-4 p-3 h-100">
                                        <div class="small text-muted mb-1">Step 2</div>
                                        <div class="fw-bold">Receive admin account</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="bg-light rounded-4 p-3 h-100">
                                        <div class="small text-muted mb-1">Step 3</div>
                                        <div class="fw-bold">Manage your Company</div>
                                    </div>
                                </div>
                            </div>
                            <div class="small text-muted mt-3">
                                Admin accounts are not publicly registered to keep Company records and approvals controlled.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        @endif

        <section class="py-4 bg-white">
            <div class="container py-4">
                <div class="text-start mb-4">
                    <span class="section-label mb-2">System Features</span>
                    <h2 class="fw-bold mb-2">Designed for safe daily operations</h2>
                    <p class="text-muted mb-0">Core tools for transport visibility, boarding records, and Company operations.</p>
                </div>

                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="feature-card card h-100">
                            <div class="card-body p-4">
                                <div class="feature-icon d-inline-flex align-items-center justify-content-center mb-3" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M12 21s6-5.2 6-11a6 6 0 1 0-12 0c0 5.8 6 11 6 11Z"/><circle cx="12" cy="10" r="2"/>
                                    </svg>
                                </div>
                                <h3 class="h5 fw-bold">Live bus tracking</h3>
                                <p class="text-muted mb-0">Students and parents can view selected live bus movement when tracking is available.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="feature-card card h-100">
                            <div class="card-body p-4">
                                <div class="feature-icon d-inline-flex align-items-center justify-content-center mb-3" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM15 14h2M20 14v3M14 18h3M20 20h.01"/>
                                    </svg>
                                </div>
                                <h3 class="h5 fw-bold">QR boarding</h3>
                                <p class="text-muted mb-0">Drivers can verify student boarding using QR records handled through the Laravel system.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="feature-card card h-100">
                            <div class="card-body p-4">
                                <div class="feature-icon d-inline-flex align-items-center justify-content-center mb-3" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3 21h18M5 21V9l7-5 7 5v12M9 21v-6h6v6M8 11h.01M16 11h.01"/>
                                    </svg>
                                </div>
                                <h3 class="h5 fw-bold">Company-managed routes</h3>
                                <p class="text-muted mb-0">Admins manage buses, drivers, routes, pickup points, and student approvals by Company.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-4">
            <div class="container py-4">
                <div class="row align-items-center g-4">
                    <div class="col-lg-4">
                        <span class="section-label mb-2">How It Works</span>
                        <h2 class="fw-bold mb-3">Simple steps for Students and Parents</h2>
                        <p class="text-muted mb-0">Registration is reviewed by the Company Admin before accounts can use the transport monitoring tools.</p>
                    </div>
                    <div class="col-lg-8">
                        <div class="row g-3">
                            @foreach ([
                                ['Register', 'Submit a student or parent account request.'],
                                ['Get approved', 'Company Admin verifies and approves the account.'],
                                ['Track your bus', 'View the assigned bus and route context.'],
                                ['Board safely', 'Student boarding is recorded through QR verification.'],
                            ] as $index => $step)
                                <div class="col-sm-6">
                                    <div class="step-card card h-100">
                                        <div class="card-body p-4 d-flex gap-3">
                                            <div class="step-number d-inline-flex align-items-center justify-content-center flex-shrink-0">
                                                {{ $index + 1 }}
                                            </div>
                                            <div>
                                                <h3 class="h6 fw-bold mb-1">{{ $step[0] }}</h3>
                                                <p class="text-muted mb-0">{{ $step[1] }}</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>

        @if (config('features.public_contact_requests'))
        <section id="contact-us" class="py-4 bg-white">
            <div class="container py-4">
                <div class="row align-items-stretch g-4">
                    <div class="col-lg-5">
                        <div class="contact-card h-100 p-4 p-lg-5">
                            <span class="section-label mb-3">Contact Us</span>
                            <h2 class="fw-bold mb-3">Contact the System Owner</h2>
                            <p class="text-muted mb-4">
                                For barangay or SK offices that want to use this system, contact the system owner first. Admin accounts are created manually after verification.
                            </p>
                            <div class="small text-muted">
                                You may call or email directly, or send a contact request form so we can review the details before discussion.
                            </div>

                            <button
                                class="btn btn-system-green rounded-pill px-4 mt-4"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#contactRequestForm"
                                aria-expanded="{{ $errors->any() ? 'true' : 'false' }}"
                                aria-controls="contactRequestForm"
                                onclick="setTimeout(() => document.getElementById('contactRequestForm').scrollIntoView({behavior: 'smooth', block: 'start'}), 200)"
                            >
                                Send Contact Request
                            </button>

                            @if (session('contact_success'))
                                <div class="alert alert-success mt-4 mb-0">
                                    {{ session('contact_success') }}
                                </div>
                            @endif

                            @if ($errors->any())
                                <div class="alert alert-danger mt-4 mb-0">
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
                        </div>
                    </div>
                    <div class="col-lg-7">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="contact-item p-4 h-100">
                                    <div class="small text-muted mb-1">Email</div>
                                    <div class="fw-bold">your-email@example.com</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="contact-item p-4 h-100">
                                    <div class="small text-muted mb-1">Phone</div>
                                    <div class="fw-bold">09XX XXX XXXX</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="contact-item p-4 h-100">
                                    <div class="small text-muted mb-1">Location</div>
                                    <div class="fw-bold">Arayat, Pampanga</div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="contact-item p-4">
                                    <div class="fw-bold text-success mb-2">What happens next?</div>
                                    <p class="text-muted mb-0">
                                        After discussion and approval, the system owner creates a Company Admin account through the Super Admin account. The Company Admin can then manage their own students, parents, drivers, buses, routes, pickup points, schedules, and trip records.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="collapse {{ $errors->any() ? 'show' : '' }}" id="contactRequestForm">
                            <div class="contact-form-card p-4 p-lg-5 mt-4">
                                <h3 class="h5 fw-bold mb-3">Send a contact request</h3>
                                <form method="POST" action="{{ route('contact-requests.store') }}" data-submit-guard="true" data-registration-form novalidate>
                                    @csrf

                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label for="barangay_office_name" class="form-label fw-semibold">Barangay / Office Name</label>
                                            <input
                                                type="text"
                                                name="barangay_office_name"
                                                id="barangay_office_name"
                                                class="form-control"
                                                value="{{ old('barangay_office_name') }}"
                                                maxlength="255"
                                            >
                                        </div>

                                        <div class="col-md-6">
                                            <label for="contact_person" class="form-label fw-semibold">Contact Person</label>
                                            <input
                                                type="text"
                                                name="contact_person"
                                                id="contact_person"
                                                class="form-control"
                                                value="{{ old('contact_person') }}"
                                                maxlength="255"
                                                required
                                            >
                                        </div>

                                        <div class="col-md-6">
                                            <label for="email" class="form-label fw-semibold">Email</label>
                                            <input
                                                type="email"
                                                name="email"
                                                id="email"
                                                class="form-control"
                                                value="{{ old('email') }}"
                                                maxlength="255"
                                            >
                                        </div>

                                        <div class="col-md-6">
                                            <label for="phone" class="form-label fw-semibold">Phone</label>
                                            <input
                                                type="text"
                                                name="phone"
                                                id="phone"
                                                class="form-control"
                                                value="{{ old('phone') }}"
                                                placeholder="Example: 09XXXXXXXXX"
                                                inputmode="tel"
                                                maxlength="20"
                                                autocomplete="tel"
                                                data-mobile-number
                                            >
                                            <div class="form-text">Optional. Must start with 09 and be exactly 11 digits.</div>
                                        </div>

                                        <div class="col-12">
                                            <label for="message" class="form-label fw-semibold">Message</label>
                                            <textarea
                                                name="message"
                                                id="message"
                                                class="form-control"
                                                rows="4"
                                                maxlength="2000"
                                                required
                                            >{{ old('message') }}</textarea>
                                            <div class="form-text">Please provide either an email address or phone number so we can contact you.</div>
                                        </div>

                                        <div class="col-12">
                                            <button type="submit" class="btn btn-system-green rounded-pill px-4">
                                                Submit Contact Request
                                            </button>
                                        </div>

                                        <div class="col-12">
                                            <p class="small text-muted mb-0">
                                                By submitting this form, you understand that your contact details and message will be used only to respond to your request.
                                                See
                                                <a href="{{ route('privacy.agreement') }}">
                                                    Privacy Notice & User Agreement
                                                </a>.
                                            </p>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        @include('partials.registration-client-validation')
        @endif
    </main>

    <footer class="py-4 bg-white border-top">
        <div class="container d-flex flex-column flex-md-row justify-content-between gap-2 text-muted small">
            <span>School Service Monitoring System</span>
            <a href="{{ route('privacy.agreement') }}" class="link-primary text-decoration-underline">
                Privacy Notice & User Agreement
            </a>
            @if (config('features.public_contact_requests'))
                <a href="#contact-us" class="link-primary text-decoration-underline">Contact for barangay access</a>
            @endif
        </div>
    </footer>
</body>
</html>
