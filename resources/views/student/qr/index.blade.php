<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Student QR Token</title>
    @include('partials.brand-head')
    @vite('resources/js/app.js')
    <style>
        .student-qr-page {
            --student-green: #14532d;
            --student-green-mid: #1f6b43;
            --student-green-soft: #ecfdf5;
            --student-green-soft-2: #d1fae5;
            --student-yellow: #f4c542;
            min-height: 100vh;
            color: #111827;
            background:
                radial-gradient(circle at top left, rgba(244, 197, 66, .10), transparent 32rem),
                #f8fafc;
        }

        .student-qr-navbar {
            background: linear-gradient(135deg, var(--student-green), var(--student-green-mid));
        }

        .student-qr-navbar-inner,
        .student-qr-shell {
            max-width: 1180px;
        }

        .student-qr-navbar-inner {
            min-height: 56px;
        }

        .student-qr-navbar .navbar-brand {
            font-size: 1.35rem;
            line-height: 1.05;
            letter-spacing: 0;
        }

        .student-qr-navbar-subtitle {
            color: rgba(255, 255, 255, .74);
            font-size: .78rem;
            line-height: 1;
            margin-top: .25rem;
        }

        .student-qr-page main.container {
            padding-top: 2rem !important;
        }

        .student-qr-card {
            border: 1px solid rgba(20, 83, 45, .08) !important;
            border-radius: 16px;
            box-shadow: 0 .75rem 1.5rem rgba(20, 83, 45, .10) !important;
            overflow: hidden;
        }

        .student-qr-card .card-body {
            padding: 1.5rem;
        }

        .student-qr-badge {
            background-color: rgba(244, 197, 66, .18);
            color: #6f5200;
            border: 1px solid rgba(244, 197, 66, .38);
            font-weight: 700;
        }

        .student-qr-panel {
            border: 1px solid rgba(20, 83, 45, .10);
            border-radius: 14px;
            background: var(--student-green-soft);
        }

        .student-qr-code-frame {
            border: 1px solid rgba(20, 83, 45, .12);
            border-radius: 16px;
            background: #ffffff;
            min-height: 260px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .student-qr-token-box {
            border: 1px solid rgba(20, 83, 45, .10);
            border-radius: 14px;
            background: #f8fffb;
        }

        .student-qr-btn {
            background-color: var(--student-green);
            border-color: var(--student-green);
            color: #ffffff;
            border-radius: 999px;
            font-weight: 700;
            min-height: 44px;
        }

        .student-qr-btn:hover,
        .student-qr-btn:focus {
            background-color: #0f3f23;
            border-color: #0f3f23;
            color: #ffffff;
        }

        .student-qr-mode-switch {
            max-width: 520px;
            padding: .3rem;
            border: 1px solid rgba(20, 83, 45, .12);
            border-radius: 999px;
            background: #f1f5f3;
        }

        .student-qr-mode-switch .nav-link {
            color: var(--student-green);
            border-radius: 999px;
            font-weight: 700;
            transition: background-color .2s ease, color .2s ease, box-shadow .2s ease;
        }

        .student-qr-mode-switch .nav-link.active {
            color: #ffffff;
            background: var(--student-green);
            box-shadow: 0 .25rem .7rem rgba(20, 83, 45, .2);
        }

        .student-qr-page .btn-outline-light {
            border-radius: 999px;
            padding-left: .95rem;
            padding-right: .95rem;
        }

        @media (max-width: 767.98px) {
            .student-qr-navbar .container {
                align-items: flex-start;
                gap: .75rem;
            }

            .student-qr-navbar .navbar-brand {
                max-width: 100%;
                line-height: 1.1;
            }

            .student-qr-navbar .ms-auto {
                width: 100%;
                justify-content: flex-start;
                flex-wrap: wrap;
            }

            .student-qr-page main.container {
                padding-top: 1rem !important;
                padding-bottom: 1.5rem !important;
            }

            .student-qr-card {
                border-radius: 14px;
            }

            .student-qr-card .card-body {
                padding: 1rem;
            }

            .student-qr-code-frame,
            .student-qr-panel,
            .student-qr-token-box {
                border-radius: 12px;
            }

            .student-qr-btn {
                width: 100%;
            }
        }
    </style>
</head>
<body class="bg-light student-qr-page">

    <nav class="navbar navbar-expand-lg navbar-dark student-qr-navbar shadow-sm">
        <div class="container student-qr-navbar-inner">
            <a class="navbar-brand fw-bold d-inline-flex align-items-center gap-2 min-w-0" href="{{ $studentDashboardUrl }}">
                @include('partials.brand-logo', ['size' => 46, 'class' => 'brand-logo-inline', 'alt' => ''])
                <span class="d-flex flex-column min-w-0">
                    <span class="text-truncate">School Service Monitoring</span>
                    <span class="student-qr-navbar-subtitle text-truncate">Student QR Boarding</span>
                </span>
            </a>

            <div class="ms-auto d-flex gap-2">
                <a href="{{ $studentDashboardUrl }}" class="btn btn-outline-light btn-sm">Dashboard</a>
                <a href="{{ route('profile.edit') }}" class="btn btn-outline-light btn-sm">Profile</a>

                <form method="POST" action="{{ route('logout') }}" class="mb-0" data-submit-guard="true">
                    @csrf
                    <button type="submit" class="btn btn-light btn-sm rounded-pill px-3 text-success fw-semibold" data-submitting-text="Logging out...">Log Out</button>
                </form>
            </div>
        </div>
    </nav>

    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 student-qr-shell">

                @if (session('success'))
                    <div class="alert alert-success shadow-sm">
                        {{ session('success') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="alert alert-danger shadow-sm">
                        {{ session('error') }}
                    </div>
                @endif

                <div class="card student-qr-card border-0">
                    <div class="card-body p-4">
                        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-start gap-3 mb-4">
                            <div>
                                <span class="badge rounded-pill student-qr-badge px-3 py-2 mb-3">Boarding Pass</span>
                                <h1 class="h3 fw-bold mb-2">Student QR Boarding</h1>
                                <p class="text-muted mb-0">
                                    Use the recommended Dynamic QR or your Reusable QR connectivity backup.
                                </p>
                            </div>
                        </div>

                        @if ($student->status !== 'approved' || !$student->is_approved)
                            <div class="alert alert-warning mb-0">
                                Only approved students can access QR token generation.
                            </div>
                        @else
                            <ul class="nav nav-pills nav-fill student-qr-mode-switch mb-4" role="tablist" aria-label="QR type">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active" id="dynamic-qr-tab" data-bs-toggle="pill" data-bs-target="#dynamicQrPanel" type="button" role="tab" aria-controls="dynamicQrPanel" aria-selected="true">
                                        Dynamic QR
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="reusable-qr-tab" data-bs-toggle="pill" data-bs-target="#reusableQrPanel" type="button" role="tab" aria-controls="reusableQrPanel" aria-selected="false">
                                        Reusable QR
                                    </button>
                                </li>
                            </ul>

                            <div class="tab-content">
                                <section class="tab-pane fade show active" id="dynamicQrPanel" role="tabpanel" aria-labelledby="dynamic-qr-tab" tabindex="0">
                            <h2 class="h5 fw-bold mb-2">Dynamic QR <span class="badge text-bg-success">Recommended</span></h2>
                            <p class="text-muted small mb-3">Generated for one boarding attempt and expires in 2 minutes.</p>
                            @if ($activeQrToken)
                                <div class="row g-4 align-items-center mb-4">
                                    <div class="col-md-5">
                                        <div class="student-qr-code-frame p-3 text-center">
                                            <div id="studentQrCode" class="d-flex justify-content-center"></div>
                                        </div>
                                    </div>

                                    <div class="col-md-7">
                                        <div class="alert alert-info mb-3">
                                            <div><strong>Token Status:</strong> Active</div>
                                            <div><strong>Expires At:</strong> {{ $activeQrToken->expires_at?->format('Y-m-d h:i:s A') }}</div>
                                            <div><strong>Time Remaining:</strong> <span id="qrCountdown">Calculating...</span></div>
                                        </div>

                                        <div class="student-qr-token-box p-3">
                                            <div class="small text-muted mb-1">QR Token</div>
                                            <div style="word-break: break-all;" class="fw-semibold">{{ $activeQrToken->token }}</div>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="student-qr-panel p-4 mb-4">
                                    <div class="fw-bold mb-1">No active QR token yet.</div>
                                    <div class="text-muted small">Generate a fresh token when you are ready for boarding validation.</div>
                                </div>
                            @endif

                            <form id="studentQrRefreshForm" action="{{ route('student.qr.refresh') }}" method="POST" class="mb-0">
                                @csrf
                                <button id="studentQrRefreshButton" type="submit" class="btn student-qr-btn px-4">
                                    Generate / Refresh QR Token
                                </button>
                            </form>
                                </section>

                                <section class="tab-pane fade" id="reusableQrPanel" role="tabpanel" aria-labelledby="reusable-qr-tab" tabindex="0">
                            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-3">
                                <div>
                                    <h2 class="h5 fw-bold mb-1">Reusable QR <span class="badge text-bg-warning">Connectivity Backup</span></h2>
                                    <p class="text-muted small mb-0">
                                        Keep this QR for future trips. It can board you only once per active trip and may be replaced if lost or shared.
                                    </p>
                                </div>
                            </div>

                            @if ($reusableQrCredential)
                                    <div class="student-qr-panel p-3 p-md-4">
                                        <div class="row g-4 align-items-center">
                                            <div class="col-md-5">
                                                <div class="student-qr-code-frame p-3 text-center">
                                                    <div id="studentReusableQrCode" class="d-flex justify-content-center"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-7">
                                                <div class="alert alert-warning">
                                                    <strong>Reusable credential:</strong> No normal expiry. The Driver still verifies your approval, barangay, active trip, and existing boarding record.
                                                </div>
                                                <form action="{{ route('student.qr.reusable.replace') }}" method="POST" data-submit-guard="true" onsubmit="return confirm('Replace your reusable QR? The previous QR will stop working immediately.');">
                                                    @csrf
                                                    <button type="submit" class="btn btn-outline-danger" data-submitting-text="Replacing...">
                                                        Replace Reusable QR
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                </div>
                            @else
                                <div class="student-qr-panel p-4">
                                    <div class="fw-bold mb-1">No reusable QR generated yet.</div>
                                    <div class="text-muted small mb-3">Generate it once, then save, screenshot, or print it for times when your phone has no mobile data.</div>
                                    <form action="{{ route('student.qr.reusable.generate') }}" method="POST" data-submit-guard="true">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-success rounded-pill px-4" data-submitting-text="Generating...">
                                            Generate Reusable QR
                                        </button>
                                    </form>
                                </div>
                            @endif
                                </section>
                            </div>
                        @endif
                    </div>
                </div>

            </div>
        </div>
    </main>

    @if ($student->status === 'approved' && $student->is_approved && ($activeQrToken || $reusableQrCredential))
        <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    @endif

    @if ($student->status === 'approved' && $student->is_approved && $activeQrToken)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const qrToken = @json($activeQrToken->token);
                const expiresAt = new Date(@json(optional($activeQrToken->expires_at)?->toIso8601String()));
                const qrCountdown = document.getElementById('qrCountdown');

                new QRCode(document.getElementById('studentQrCode'), {
                    text: qrToken,
                    width: 220,
                    height: 220
                });

                function updateCountdown() {
                    const now = new Date();
                    const diffMs = expiresAt - now;

                    if (diffMs <= 0) {
                        qrCountdown.textContent = 'Expired';
                        return;
                    }

                    const totalSeconds = Math.floor(diffMs / 1000);
                    const minutes = Math.floor(totalSeconds / 60);
                    const seconds = totalSeconds % 60;

                    qrCountdown.textContent = `${minutes}:${String(seconds).padStart(2, '0')}`;
                }

                updateCountdown();
                setInterval(updateCountdown, 1000);
            });
        </script>
    @endif

    @if ($student->status === 'approved' && $student->is_approved && $reusableQrCredential)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                new QRCode(document.getElementById('studentReusableQrCode'), {
                    text: @json($reusableQrCredential->token()),
                    width: 220,
                    height: 220
                });
            });
        </script>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const refreshForm = document.getElementById('studentQrRefreshForm');
            const refreshButton = document.getElementById('studentQrRefreshButton');

            if (!refreshForm || !refreshButton) {
                return;
            }

            refreshForm.addEventListener('submit', function () {
                refreshButton.disabled = true;
                refreshButton.textContent = 'Generating...';
            });
        });
    </script>

    @include('partials.submit-guard')
    @include('partials.toast-notifications')
    @include('partials.fcm-init')
    @include('partials.logout-freshness')
</body>
</html>
