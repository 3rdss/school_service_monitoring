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
    @include('superadmin.partials.navigation', ['pageLabel' => 'Archived Contact Requests'])
    <main class="container py-4 py-lg-5">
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
                                data-submit-guard="true"
                            >
                                @csrf
                                @method('DELETE')
                                <span class="d-none" data-confirm-record-name>{{ $contactRequest->barangay_office_name ?: 'Unnamed Barangay / Office' }}</span>
                                <button type="button" class="btn btn-outline-danger"
                                    data-destructive-confirmation
                                    data-confirm-title="Permanently delete Contact Request?"
                                    data-confirm-description="This permanently deletes the archived Contact Request. This action cannot be undone."
                                    data-confirm-record-label="Requesting office"
                                    data-confirm-label="Delete Permanently"
                                    data-confirm-submitting-text="Deleting...">
                                    Delete Permanently
                                </button>
                                <button type="submit" class="d-none" data-confirm-original-submit data-submitting-text="Deleting..." tabindex="-1" aria-hidden="true">Delete Contact Request Permanently</button>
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

    @include('partials.destructive-confirmation-modal')
    @include('partials.submit-guard')
    @include('partials.toast-notifications')
    @include('partials.fcm-init')
</body>
</html>
