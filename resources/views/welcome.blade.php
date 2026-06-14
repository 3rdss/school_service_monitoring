<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>School Service Monitoring System</title>
    @include('partials.brand-head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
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
            min-height: 620px;
            background:
                linear-gradient(135deg, rgba(236, 253, 245, .96), rgba(255, 255, 255, .92)),
                linear-gradient(90deg, var(--site-green), var(--site-green-mid));
        }

        .hero-panel,
        .feature-card,
        .contact-card,
        .office-card,
        .step-card {
            border: 0;
            border-radius: 1rem;
            box-shadow: 0 14px 34px rgba(20, 83, 45, .10);
        }

        .hero-panel {
            border-left: 8px solid var(--site-green);
            background: #ffffff;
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

        .feature-card,
        .step-card,
        .contact-item,
        .hero-panel {
            transition: transform .16s ease, box-shadow .16s ease;
        }

        .feature-card:hover,
        .step-card:hover,
        .contact-item:hover,
        .hero-panel:hover {
            transform: translateY(-2px);
            box-shadow: 0 16px 38px rgba(20, 83, 45, .13);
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
            .office-card,
            .contact-card,
            .contact-form-card {
                padding: 1rem !important;
                border-radius: 14px;
            }

            .hero-panel {
                border-left-width: 6px;
            }

            .feature-card,
            .step-card {
                border-radius: 14px;
            }

            .feature-card:hover,
            .step-card:hover,
            .contact-item:hover,
            .hero-panel:hover {
                transform: none;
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
                <a href="#contact-us" class="btn btn-sm btn-link text-secondary text-decoration-none px-2">
                    Contact Us
                </a>
            </div>
        </div>
    </nav>

    <main>
        <section class="hero-section d-flex align-items-center py-5">
            <div class="container py-5">
                <div class="row align-items-center g-4">
                    <div class="col-lg-7">
                        <span class="badge rounded-pill accent-badge px-3 py-2 mb-3">
                            Barangay School Transport Service
                        </span>
                        <h1 class="display-4 fw-bold mb-3">
                            Safer school service monitoring for college students.
                        </h1>
                        <p class="lead text-muted mb-4">
                            A web-based system for barangay-provided school service buses, helping students, parents, drivers, and barangay admins stay connected from route start to boarding.
                        </p>
                        <div class="d-flex flex-wrap gap-3">
                            <a href="{{ route('student.register.create') }}" class="btn btn-system-green btn-lg rounded-pill px-4">
                                Register as Student
                            </a>
                            <a href="{{ route('parent.register.create') }}" class="btn btn-outline-success btn-lg rounded-pill px-4">
                                Register as Parent
                            </a>
                            <a href="{{ route('login') }}" class="btn btn-outline-secondary btn-lg rounded-pill px-4">
                                Log In
                            </a>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="hero-panel p-4 p-lg-5">
                            <div class="d-flex align-items-center gap-3 mb-4">
                                <div class="feature-icon d-inline-flex align-items-center justify-content-center">BUS</div>
                                <div>
                                    <div class="text-uppercase text-success fw-semibold small">Live Transport View</div>
                                    <h2 class="h4 fw-bold mb-0">Barangay-managed routes</h2>
                                </div>
                            </div>
                            <div class="row g-3">
                                <div class="col-6">
                                    <div class="bg-light rounded-4 p-3 h-100">
                                        <div class="small text-muted">Tracking</div>
                                        <div class="fw-bold">Live Bus</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="bg-light rounded-4 p-3 h-100">
                                        <div class="small text-muted">Boarding</div>
                                        <div class="fw-bold">QR Verified</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="bg-light rounded-4 p-3 h-100">
                                        <div class="small text-muted">Parents</div>
                                        <div class="fw-bold">Read-only</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="bg-light rounded-4 p-3 h-100">
                                        <div class="small text-muted">Admin</div>
                                        <div class="fw-bold">Barangay Scope</div>
                                    </div>
                                </div>
                            </div>
                            <div class="border-top mt-4 pt-4 small text-muted">
                                Built for daily school service coordination within the barangay.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-4 bg-white">
            <div class="container py-4">
                <div class="office-card p-4 p-lg-5">
                    <div class="row align-items-center g-4">
                        <div class="col-lg-5">
                            <span class="badge rounded-pill accent-badge px-3 py-2 mb-3">For Barangay and SK Offices</span>
                            <h2 class="fw-bold mb-3">Want to manage your barangay school service?</h2>
                            <p class="text-muted mb-0">
                                Barangay or SK officers who manage student transport can request access from the system owner. Once your admin account is created, your barangay can manage its own records and daily operations.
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
                                        <div class="fw-bold">Manage your barangay</div>
                                    </div>
                                </div>
                            </div>
                            <div class="small text-muted mt-3">
                                Admin accounts are not publicly registered to keep barangay records and approvals controlled.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-4 bg-white">
            <div class="container py-4">
                <div class="text-center mb-4">
                    <span class="badge rounded-pill accent-badge px-3 py-2 mb-2">System Features</span>
                    <h2 class="fw-bold mb-2">Designed for safe daily operations</h2>
                    <p class="text-muted mb-0">Core tools for transport visibility, boarding records, and barangay oversight.</p>
                </div>

                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="feature-card card h-100">
                            <div class="card-body p-4">
                                <div class="feature-icon d-inline-flex align-items-center justify-content-center mb-3">TR</div>
                                <h3 class="h5 fw-bold">Live bus tracking</h3>
                                <p class="text-muted mb-0">Students and parents can view selected live bus movement when tracking is available.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="feature-card card h-100">
                            <div class="card-body p-4">
                                <div class="feature-icon d-inline-flex align-items-center justify-content-center mb-3">QR</div>
                                <h3 class="h5 fw-bold">QR boarding</h3>
                                <p class="text-muted mb-0">Drivers can verify student boarding using QR records handled through the Laravel system.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="feature-card card h-100">
                            <div class="card-body p-4">
                                <div class="feature-icon d-inline-flex align-items-center justify-content-center mb-3">BR</div>
                                <h3 class="h5 fw-bold">Barangay-managed routes</h3>
                                <p class="text-muted mb-0">Admins manage buses, drivers, routes, pickup points, and student approvals by barangay.</p>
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
                        <span class="badge rounded-pill accent-badge px-3 py-2 mb-2">How It Works</span>
                        <h2 class="fw-bold mb-3">Simple steps for Students and Parents</h2>
                        <p class="text-muted mb-0">Registration is reviewed by the barangay admin before accounts can use the transport monitoring tools.</p>
                    </div>
                    <div class="col-lg-8">
                        <div class="row g-3">
                            @foreach ([
                                ['Register', 'Submit a student or parent account request.'],
                                ['Get approved', 'Barangay admin verifies and approves the account.'],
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

        <section id="contact-us" class="py-4 bg-white">
            <div class="container py-4">
                <div class="row align-items-stretch g-4">
                    <div class="col-lg-5">
                        <div class="contact-card h-100 p-4 p-lg-5">
                            <span class="badge rounded-pill accent-badge px-3 py-2 mb-3">Contact Us</span>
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
                                    <strong>Please fix the following errors:</strong>
                                    <ul class="mb-0 mt-2">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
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
                                        After discussion and approval, the system owner creates a barangay admin account through the super admin account. The barangay admin can then manage their own students, parents, drivers, buses, routes, pickup points, schedules, and trip records.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="collapse {{ $errors->any() ? 'show' : '' }}" id="contactRequestForm">
                            <div class="contact-form-card p-4 p-lg-5 mt-4">
                                <h3 class="h5 fw-bold mb-3">Send a contact request</h3>
                                <form method="POST" action="{{ route('contact-requests.store') }}">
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
                                                maxlength="30"
                                            >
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
    </main>

    <footer class="py-4 bg-white border-top">
        <div class="container d-flex flex-column flex-md-row justify-content-between gap-2 text-muted small">
            <span>School Service Monitoring System</span>
            <a href="{{ route('privacy.agreement') }}" class="link-primary text-decoration-underline">
                Privacy Notice & User Agreement
            </a>
            <a href="#contact-us" class="link-primary text-decoration-underline">Contact for barangay access</a>
        </div>
    </footer>
</body>
</html>
