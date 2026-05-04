<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Requests Inbox</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --owner-navy: #111827;
            --owner-navy-soft: #1f2937;
            --owner-gold: #f4c542;
            --owner-line: #d8dee8;
        }

        body {
            min-height: 100vh;
            background:
                radial-gradient(circle at top right, rgba(244, 197, 66, .12), transparent 32rem),
                linear-gradient(135deg, var(--owner-navy), var(--owner-navy-soft));
            color: #111827;
        }

        .owner-nav {
            background: rgba(17, 24, 39, .96);
            border-bottom: 1px solid rgba(244, 197, 66, .22);
        }

        .owner-hero {
            background: rgba(17, 24, 39, .92);
        }

        .owner-hero {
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
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark owner-nav">
        <div class="container">
            <a class="navbar-brand fw-bold" href="{{ route('superadmin.dashboard') }}">School Service Monitoring</a>

            <div class="ms-auto d-flex align-items-center gap-2">
                <span class="text-white small">Super Admin</span>
                <a href="{{ route('superadmin.dashboard') }}" class="btn btn-outline-light btn-sm">Dashboard</a>
                <form method="POST" action="{{ route('logout') }}" class="mb-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm">Log Out</button>
                </form>
            </div>
        </div>
    </nav>

    <main class="container py-5">
        <section class="owner-hero text-white p-4 p-lg-5 mb-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-3">
                <div>
                    <span class="badge rounded-pill owner-badge px-3 py-2 mb-3">System Owner Inbox</span>
                    <h1 class="fw-bold mb-2">Contact Requests</h1>
                    <p class="text-white-50 mb-0">
                        Review barangay or SK offices that want to request access to the school service monitoring system.
                    </p>
                </div>
                <div class="text-lg-end">
                    <div class="display-5 fw-bold">{{ $unreadCount }}</div>
                    <div class="text-white-50">Unread requests</div>
                </div>
            </div>
        </section>

        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        <section class="owner-card bg-white p-4">
            <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-4">
                <div>
                    <h2 class="h4 fw-bold mb-1">Inbox</h2>
                    <p class="text-muted mb-0">Newest contact requests appear first.</p>
                </div>
                <a href="{{ route('superadmin.dashboard') }}" class="btn btn-outline-secondary align-self-md-start">
                    Back to Dashboard
                </a>
            </div>

            @forelse ($contactRequests as $contactRequest)
                <div class="border rounded-4 p-4 mb-3">
                    <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-3">
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                <h3 class="h5 fw-bold mb-0">
                                    {{ $contactRequest->barangay_office_name ?: 'Unnamed Barangay / Office' }}
                                </h3>
                                @if ($contactRequest->status === 'unread')
                                    <span class="badge text-bg-warning">Unread</span>
                                @else
                                    <span class="badge text-bg-secondary">Read</span>
                                @endif
                            </div>
                            <div class="text-muted">
                                Submitted {{ optional($contactRequest->created_at)->format('M d, Y h:i A') }}
                            </div>
                        </div>

                        @if ($contactRequest->status === 'unread')
                            <form method="POST" action="{{ route('superadmin.contact-requests.read', $contactRequest) }}" class="mb-0">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-dark">
                                    Mark as Read
                                </button>
                            </form>
                        @endif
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
                    No contact requests yet.
                </div>
            @endforelse

            <div class="mt-4">
                {{ $contactRequests->links('pagination::bootstrap-5') }}
            </div>
        </section>
    </main>
</body>
</html>
