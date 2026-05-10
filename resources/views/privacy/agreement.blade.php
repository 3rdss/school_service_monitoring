<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Notice & User Agreement</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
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
            width: 42px;
            height: 42px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: var(--site-green-soft);
            color: var(--site-green);
            font-weight: 800;
            flex: 0 0 42px;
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
    </style>
</head>
<body>
    <main class="container privacy-shell py-4 py-lg-5">
        <nav class="privacy-topbar px-4 py-3 mb-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <span class="brand-mark">SS</span>
                <div>
                    <div class="fw-bold">School Service Monitoring</div>
                    <div class="small text-muted">Privacy and agreement center</div>
                </div>
            </div>
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" class="btn btn-outline-success rounded-pill px-4">
                Back
            </a>
        </nav>

        <section class="privacy-hero p-4 p-lg-5 mb-4">
            <div class="d-flex flex-column gap-3">
                <div>
                    <span class="badge rounded-pill privacy-version px-3 py-2">Version {{ $termsVersion }}</span>
                </div>
                <div>
                    <h1 class="display-6 fw-bold mb-3">Privacy Notice & User Agreement</h1>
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
                    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" class="btn btn-outline-success rounded-pill px-4">
                    Back
                </a>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
