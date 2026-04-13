<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student QR Token</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="{{ route('student.dashboard') }}">School Service Monitoring</a>

            <div class="ms-auto d-flex gap-2">
                <a href="{{ route('student.dashboard') }}" class="btn btn-outline-light btn-sm">Dashboard</a>
                <a href="{{ route('profile.edit') }}" class="btn btn-outline-light btn-sm">Profile</a>

                <form method="POST" action="{{ route('logout') }}" class="mb-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm">Log Out</button>
                </form>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">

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

                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <h1 class="h3 fw-bold mb-3">Student QR Boarding</h1>

                        @if ($student->status !== 'approved' || !$student->is_approved)
                            <div class="alert alert-warning mb-0">
                                Only approved students can access QR token generation.
                            </div>
                        @else
                            <p class="text-muted">
                                Show this QR code to the driver for boarding validation. The active token expires in 2 minutes.
                            </p>

                            @if ($activeQrToken)
                                <div class="row g-4 align-items-center mb-4">
                                    <div class="col-md-5">
                                        <div class="border rounded bg-white p-3 text-center">
                                            <div id="studentQrCode" class="d-flex justify-content-center"></div>
                                        </div>
                                    </div>

                                    <div class="col-md-7">
                                        <div class="alert alert-info mb-3">
                                            <div><strong>Token Status:</strong> Active</div>
                                            <div><strong>Expires At:</strong> {{ $activeQrToken->expires_at?->format('Y-m-d h:i:s A') }}</div>
                                            <div><strong>Time Remaining:</strong> <span id="qrCountdown">Calculating...</span></div>
                                        </div>

                                        <div class="border rounded p-3 bg-light">
                                            <div class="small text-muted mb-1">QR Token</div>
                                            <div style="word-break: break-all;" class="fw-semibold">{{ $activeQrToken->token }}</div>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="alert alert-secondary">
                                    No active QR token yet.
                                </div>
                            @endif

                            <form action="{{ route('student.qr.refresh') }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-primary">
                                    Generate / Refresh QR Token
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

            </div>
        </div>
    </div>

    @if ($student->status === 'approved' && $student->is_approved && $activeQrToken)
        <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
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

</body>
</html>