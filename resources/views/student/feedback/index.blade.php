<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Feedback / Reports</title>
    @include('partials.brand-head')
    @vite('resources/js/app.js')
    <style>
        .student-feedback-page { --student-green:#14532d; --student-green-mid:#1f6b43; --student-yellow:#f4c542; min-height:100vh; padding-top:73px; }
        .student-mobile-header { display:flex; position:fixed; inset:0 0 auto; z-index:1030; height:73px; align-items:center; padding:0 1rem; color:#fff; background:linear-gradient(135deg,var(--student-green),var(--student-green-mid)); box-shadow:0 .75rem 1.5rem rgba(20,83,45,.18); }
        .student-header-inner { display:flex; align-items:center; justify-content:space-between; width:100%; max-width:1320px; margin:0 auto; padding-inline:0; }
        .student-mobile-menu-toggle { display:inline-flex; align-items:center; justify-content:center; width:40px; height:40px; color:#fff; border:0; background:transparent; }
        .student-mobile-menu-toggle:hover,.student-mobile-menu-toggle:focus-visible { color:#fff; background:rgba(255,255,255,.12); box-shadow:none; }
        .student-mobile-menu-toggle:focus-visible,.student-mobile-avatar:focus-visible { outline:3px solid rgba(255,255,255,.9); outline-offset:3px; }
        .student-mobile-title { font-weight:800; line-height:1.1; }
        .student-mobile-subtitle { color:rgba(255,255,255,.72); font-size:.82rem; line-height:1.1; }
        .student-mobile-avatar { display:inline-flex; align-items:center; justify-content:center; width:40px; height:40px; flex:0 0 40px; border-radius:50%; color:#17211b; background:var(--student-yellow); font-weight:800; text-decoration:none; transition:transform .14s ease,box-shadow .14s ease; }
        .student-mobile-avatar:hover,.student-mobile-avatar:focus-visible { color:#17211b; transform:translateY(-1px); box-shadow:0 0 0 .25rem rgba(244,197,66,.3); }
        .student-mobile-avatar:active { transform:scale(.94); }
        .student-menu-offcanvas { width:300px!important; color:#fff; background:linear-gradient(180deg,var(--student-green),#0f3f23); }
        .student-menu-offcanvas .offcanvas-body { overflow-y:auto; overscroll-behavior:contain; }
        .student-menu-mark { width:52px; height:52px; flex:0 0 52px; }
        .student-menu-brand { display:flex; align-items:center; gap:.9rem; }
        .student-menu-muted { color:rgba(255,255,255,.7); }
        .student-menu-account { padding:.9rem 1rem; border:1px solid rgba(255,255,255,.16); border-radius:.9rem; background:rgba(255,255,255,.08); }
        .student-menu-section-label { margin:.85rem 0 .35rem; color:rgba(255,255,255,.58); font-size:.72rem; font-weight:800; letter-spacing:.06em; text-transform:uppercase; }
        .student-menu-link,.student-menu-button { position:relative; display:flex; align-items:center; width:100%; min-height:50px; padding:.85rem 1rem; border:0; border-radius:.75rem; color:#fff; background:transparent; font-size:1rem; font-weight:600; text-align:left; text-decoration:none; }
        .student-menu-link:hover,.student-menu-link:focus-visible,.student-menu-button:hover,.student-menu-button:focus-visible { color:#fff; background:rgba(255,255,255,.12); outline:none; }
        .student-menu-link.section-active { color:#fff; background:rgba(244,197,66,.16); }
        .student-menu-link.section-active::before { position:absolute; inset:.7rem auto .7rem .35rem; width:3px; border-radius:999px; background:var(--student-yellow); content:""; }
        .student-menu-section-label + .student-menu-link,.student-menu-link + .student-menu-link { width:calc(100% - .35rem); margin-left:.35rem; }
        .student-feedback-shell { width:100%; max-width:1320px; margin:0 auto; }
        .student-feedback-hero { border:1px solid rgba(20,83,45,.12); border-left:6px solid var(--student-green); border-radius:1rem; background:linear-gradient(135deg,#ecfdf5,#fff); }
        .student-feedback-card { border:1px solid rgba(20,83,45,.12)!important; border-radius:1rem; box-shadow:none!important; }
        .student-feedback-page .form-control,.student-feedback-page .form-select,.student-feedback-page .btn { min-height:44px; }
        .student-feedback-submit { color:#fff; background:var(--student-green); border-color:var(--student-green); }
        .student-feedback-submit:hover,.student-feedback-submit:focus-visible { color:#fff; background:#0f3f23; border-color:#0f3f23; }
        .student-feedback-record { border:1px solid #dce8e0; border-radius:.85rem; background:#fff; }
        .student-feedback-message { white-space:pre-line; overflow-wrap:anywhere; }
        .student-feedback-status { display:inline-flex; align-items:center; min-height:30px; padding:.3rem .7rem; border-radius:999px; color:#fff; font-size:.78rem; font-weight:700; }
        .student-feedback-status.submitted { background:#6c757d; }
        .student-feedback-status.in-progress { background:#0d6efd; }
        .student-feedback-status.resolved { background:#198754; }
        .student-feedback-status.dismissed { background:#b02a37; }
        @media (max-width:575.98px) { .student-mobile-header { padding-inline:.25rem; } .student-header-inner { padding-inline:.75rem; } .student-mobile-title { font-size:.95rem; } .student-mobile-subtitle { font-size:.74rem; } }
        @media (prefers-reduced-motion:reduce) { .student-mobile-avatar { transition:none; } }
    </style>
    @include('student.partials.navigation-styles')
</head>
<body class="bg-light student-feedback-page">
    @include('student.partials.navigation', ['pageLabel' => 'Feedback / Reports'])

    <main class="container py-4 py-md-5" id="studentDashboardTop">
        <div class="student-feedback-shell">
            @if (session('success'))
                <div class="alert alert-success" role="status">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
            @endif

            <section class="student-feedback-hero p-4 p-md-5 mb-4" aria-labelledby="feedbackPageTitle">
                <p class="text-uppercase text-success fw-bold small mb-2">Student Support</p>
                <h1 class="display-6 fw-bold mb-2" id="feedbackPageTitle">Feedback / Reports</h1>
                <p class="text-muted mb-0">Send a concern or suggestion, then follow its current status here.</p>
            </section>

            <div class="row g-4 align-items-start">
                <div class="col-12 col-lg-5">
                    <section class="card student-feedback-card" aria-labelledby="feedbackFormTitle">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-start gap-3 mb-4">
                                <div>
                                    <h2 class="h4 fw-bold mb-1" id="feedbackFormTitle">Submit Feedback / Report</h2>
                                    <p class="text-muted mb-0">Share clear details so your Company can respond.</p>
                                </div>
                                <span class="badge text-bg-light border rounded-pill px-3 py-2">Max 2 daily</span>
                            </div>

                            <form action="{{ route('student.feedback.store') }}" method="POST" data-submit-guard="true">
                                @csrf
                                <div class="mb-3">
                                    <label for="feedback_category" class="form-label fw-semibold">Category</label>
                                    <select name="category" id="feedback_category" class="form-select @error('category') is-invalid @enderror" required>
                                        <option value="">Select category</option>
                                        <option value="bus_delay" @selected(old('category') === 'bus_delay')>Bus Delay</option>
                                        <option value="driver_behavior" @selected(old('category') === 'driver_behavior')>Driver Behavior</option>
                                        <option value="safety_concern" @selected(old('category') === 'safety_concern')>Safety Concern</option>
                                        <option value="service_suggestion" @selected(old('category') === 'service_suggestion')>Service Suggestion</option>
                                        <option value="other" @selected(old('category') === 'other')>Other</option>
                                    </select>
                                    @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-3">
                                    <label for="feedback_subject" class="form-label fw-semibold">Subject</label>
                                    <input type="text" name="subject" id="feedback_subject" class="form-control @error('subject') is-invalid @enderror" value="{{ old('subject') }}" maxlength="255" placeholder="Short title" required>
                                    @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-4">
                                    <label for="feedback_message" class="form-label fw-semibold">Details</label>
                                    <textarea name="message" id="feedback_message" rows="6" class="form-control @error('message') is-invalid @enderror" maxlength="3000" placeholder="Write your feedback or report details here..." required>{{ old('message') }}</textarea>
                                    @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <button type="submit" class="btn student-feedback-submit w-100 fw-semibold" data-submitting-text="Submitting...">Submit Feedback</button>
                            </form>
                        </div>
                    </section>
                </div>

                <div class="col-12 col-lg-7">
                    <section class="card student-feedback-card" aria-labelledby="feedbackHistoryTitle">
                        <div class="card-body p-4">
                            <h2 class="h4 fw-bold mb-1" id="feedbackHistoryTitle">Your Feedback / Reports</h2>
                            <p class="text-muted mb-4">Status changes remain visible until you hide that update.</p>

                            @forelse ($feedbackItems as $feedbackItem)
                                @php
                                    $feedbackStatusClass = match ($feedbackItem->status) {
                                        'in_progress' => 'in-progress',
                                        'resolved' => 'resolved',
                                        'dismissed' => 'dismissed',
                                        default => 'submitted',
                                    };
                                @endphp
                                <article class="student-feedback-record p-3 p-md-4 mb-3">
                                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-start gap-2 mb-3">
                                        <div>
                                            <h3 class="h6 fw-bold mb-1">{{ $feedbackItem->subject }}</h3>
                                            <div class="text-muted small">{{ \Illuminate\Support\Str::title(str_replace('_', ' ', $feedbackItem->category)) }}</div>
                                        </div>
                                        <span class="student-feedback-status {{ $feedbackStatusClass }}">{{ \Illuminate\Support\Str::title(str_replace('_', ' ', $feedbackItem->status)) }}</span>
                                    </div>
                                    <p class="student-feedback-message mb-3">{{ $feedbackItem->message }}</p>
                                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                                        <div class="text-muted small">
                                            Submitted <time datetime="{{ optional($feedbackItem->submitted_at)?->toIso8601String() }}">{{ optional($feedbackItem->submitted_at)?->format('M d, Y h:i A') ?? '—' }}</time>
                                        </div>
                                        <form method="POST" action="{{ route('student.feedback.dismiss', $feedbackItem) }}" class="mb-0" data-submit-guard="true">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-secondary btn-sm px-3" data-submitting-text="Hiding...">Hide this update</button>
                                        </form>
                                    </div>
                                </article>
                            @empty
                                <div class="alert alert-light border mb-0">No feedback reports yet. Your submitted reports and status updates will appear here.</div>
                            @endforelse

                            @if ($feedbackItems->hasPages())
                                <div class="mt-4">{{ $feedbackItems->links() }}</div>
                            @endif
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </main>

    @include('partials.submit-guard')
    @include('partials.toast-notifications')
    @include('partials.fcm-init')
    @include('partials.logout-freshness')
</body>
</html>
