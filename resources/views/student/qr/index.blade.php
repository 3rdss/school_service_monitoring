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
                        <h1 class="h3 fw-bold mb-3">Student QR Groundwork</h1>

                        @if ($student->status !== 'approved' || !$student->is_approved)
                            <div class="alert alert-warning mb-0">
                                Only approved students can access QR token generation.
                            </div>
                        @else
                            <p class="text-muted">
                                This is the groundwork for student QR boarding. The token below is temporary and expires in 2 minutes.
                            </p>

                            @if ($activeQrToken)
                                <div class="alert alert-info">
                                    <div><strong>Current Token:</strong></div>
                                    <div class="mt-2" style="word-break: break-all;">{{ $activeQrToken->token }}</div>
                                    <hr>
                                    <div><strong>Expires At:</strong> {{ $activeQrToken->expires_at?->format('Y-m-d h:i:s A') }}</div>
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

</body>
</html>