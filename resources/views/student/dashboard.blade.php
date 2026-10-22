<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Student Dashboard</title>
    @include('partials.brand-head')
    @vite('resources/js/app.js')
    <style>
    html.student-cancel-modal-open,
    body.modal-open {
        overflow: hidden !important;
        overscroll-behavior: none;
    }

    #studentCancelRequestModal .student-cancel-actions {
        display: grid !important;
        grid-template-columns: minmax(0, 1fr);
        align-items: stretch;
        justify-content: stretch;
        width: 100%;
        gap: .5rem;
        padding: .25rem 1.25rem 1.25rem;
    }

    #studentCancelRequestModal .student-cancel-actions > .btn {
        width: 100%;
        min-height: 44px;
        margin: 0 !important;
        font-weight: 700;
    }

    #studentCancelRequestModal .modal-header {
        padding: 1.25rem 1.25rem .4rem;
    }

    #studentCancelRequestModal .modal-body {
        padding: .5rem 1.25rem .75rem;
    }

    #studentRequestStatusCardWrapper > .card-body {
        padding: 1.5rem !important;
    }

        .student-dashboard {
            --student-green: #14532d;
            --student-green-mid: #1f6b43;
            --student-green-soft: #ecfdf5;
            --student-green-soft-2: #d1fae5;
            --student-yellow: #f4c542;
            min-height: 100vh;
            padding-top: 73px;
        }

        .student-navbar {
            background: linear-gradient(135deg, #14532d, #1f6b43);
        }

        .student-navbar-inner {
            max-width: 1180px;
        }

        .student-mobile-header {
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
            background: linear-gradient(135deg, #14532d, #1f6b43);
            color: #ffffff;
            box-shadow: 0 .75rem 1.5rem rgba(20, 83, 45, .18);
        }

        .student-header-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            max-width: 1320px;
            margin: 0 auto;
            padding-right: 0;
            padding-left: 0;
        }

        .student-mobile-menu-toggle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            border: 0;
            background: transparent;
            flex: 0 0 auto;
        }

        .student-mobile-menu-toggle:hover,
        .student-mobile-menu-toggle:focus {
            color: #ffffff;
            background: transparent;
            box-shadow: none;
        }

        .student-mobile-title {
            font-weight: 800;
            line-height: 1.1;
        }

        .student-mobile-subtitle {
            color: rgba(255, 255, 255, .72);
            font-size: .82rem;
            line-height: 1.1;
        }

        .student-mobile-avatar {
            width: 40px;
            height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: var(--student-yellow);
            color: #17211b;
            font-weight: 800;
            flex: 0 0 40px;
            text-decoration: none;
            transition: transform .14s ease, box-shadow .14s ease;
        }

        .student-mobile-avatar:focus-visible { outline: 3px solid rgba(255, 255, 255, .9); outline-offset: 3px; }
        .student-mobile-avatar:hover,
        .student-mobile-avatar:focus-visible {
            color: #17211b;
            transform: translateY(-1px);
            box-shadow: 0 0 0 .25rem rgba(244, 197, 66, .3);
        }
        .student-mobile-avatar:active { transform: scale(.94); box-shadow: inset 0 .15rem .35rem rgba(23, 33, 27, .2); }

        .student-navbar-subtitle {
            color: rgba(255, 255, 255, .74);
            font-size: .78rem;
            line-height: 1;
        }

        .student-navbar-copy {
            min-height: 46px;
            justify-content: center;
            gap: .18rem;
        }

        .student-navbar-title {
            line-height: 1.05;
        }

        .student-mobile-menu-btn {
            border-color: rgba(255, 255, 255, .72);
            color: #ffffff;
            min-height: 40px;
        }

        .student-mobile-menu-btn:hover,
        .student-mobile-menu-btn:focus {
            background-color: rgba(255, 255, 255, .12);
            border-color: #ffffff;
            color: #ffffff;
            box-shadow: none;
        }

        .student-menu-offcanvas {
            background: linear-gradient(180deg, #14532d, #0f3f23);
            color: #ffffff;
            width: 300px !important;
        }

        #studentDashboardTop,
        #studentRequestStatusCardWrapper,
        #studentLiveTracking,
        #studentSchedules,
        #studentAnnouncements,
        #studentUpdates,
        #studentFeedback {
            scroll-margin-top: 96px;
        }

        .student-menu-mark {
            width: 52px;
            height: 52px;
            flex: 0 0 52px;
        }

        .student-menu-brand {
            display: flex;
            align-items: center;
            gap: .9rem;
        }

        .student-menu-link,
        .student-menu-button {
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
            font-size: 1rem;
            font-weight: 600;
            line-height: 1.35;
            text-align: left;
            text-decoration: none;
        }

        .student-menu-link.section-active {
            color: #ffffff;
            background-color: rgba(244, 197, 66, .16);
        }

        .student-menu-link.section-active::before {
            position: absolute;
            top: .7rem;
            bottom: .7rem;
            left: .35rem;
            width: 3px;
            border-radius: 999px;
            background: #f4c542;
            content: "";
        }

        .student-menu-link:hover,
        .student-menu-link:focus,
        .student-menu-button:hover,
        .student-menu-button:focus {
            color: #ffffff;
            background-color: rgba(255, 255, 255, .12);
        }

        .student-menu-muted {
            color: rgba(255, 255, 255, .70);
        }

        .student-menu-account {
            border: 1px solid rgba(255, 255, 255, .16);
            border-radius: .9rem;
            background: rgba(255, 255, 255, .08);
            padding: .9rem 1rem;
        }

        .student-menu-section-label {
            color: rgba(255, 255, 255, .58);
            font-size: .72rem;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
            margin: .85rem 0 .35rem;
        }

        .student-menu-section-label + .student-menu-link,
        .student-menu-link + .student-menu-link {
            margin-left: .35rem;
            width: calc(100% - .35rem);
        }

        .student-shell {
            width: 100%;
            max-width: 1320px;
        }

        .student-dashboard main.container {
            padding-top: 2rem !important;
        }

        #studentDashboardTop,
        #studentRequestStatusCardWrapper,
        #studentLiveTracking,
        #studentSchedules,
        #studentAnnouncements,
        #studentUpdates,
        #studentFeedback {
            scroll-margin-top: 92px;
        }

        .student-hero {
            background:
                linear-gradient(135deg, rgba(236, 253, 245, 0.98), rgba(255, 255, 255, 0.96)),
                linear-gradient(90deg, var(--student-green), var(--student-green-mid));
            border-left: 6px solid var(--student-green);
            border-radius: 12px;
        }

        .student-card {
            border: 1px solid rgba(20, 83, 45, 0.08) !important;
            border-radius: 12px;
        }

        .student-status-card {
            background: linear-gradient(135deg, #ecfdf5, #ffffff);
        }

        .student-phone-setup-grid {
            display: grid;
            grid-template-columns: minmax(220px, .8fr) repeat(2, minmax(240px, 1fr));
            align-items: start;
            gap: 1rem;
            width: 100%;
        }

        .student-phone-setup-control .btn {
            width: 100%;
            min-height: 42px;
            padding-inline: 1rem;
            white-space: nowrap;
        }

        .student-phone-setup-control {
            height: 100%;
            padding: .75rem;
            border: 1px solid rgba(20, 83, 45, .12);
            border-radius: .85rem;
            background: rgba(255, 255, 255, .58);
        }

        .student-phone-setup-control .form-text {
            padding-inline: .25rem;
            line-height: 1.45;
        }

        .student-phone-setup-control .btn:disabled {
            opacity: 1;
        }

        .student-status-departed {
            background-color: #6f42c1;
            color: #ffffff;
        }

        @media (max-width: 991.98px) {
            .student-phone-setup-grid {
                grid-template-columns: 1fr;
            }
        }

        .student-main-feature {
            background: linear-gradient(180deg, #ffffff, #f7fffb);
            border-color: rgba(20, 83, 45, 0.16) !important;
            box-shadow: 0 .5rem 1.25rem rgba(20, 83, 45, 0.09) !important;
        }

        .student-feedback-card {
            background-color: rgba(255, 255, 255, 0.82);
        }

        .student-icon {
            width: 52px;
            height: 52px;
            background-color: var(--student-green-soft-2);
            color: var(--student-green);
            font-weight: 800;
            font-size: .9rem;
        }

        .student-icon-sm {
            width: 42px;
            height: 42px;
            background-color: var(--student-green-soft);
            color: var(--student-green);
            font-weight: 800;
            font-size: .78rem;
        }

        .student-icon svg,
        .student-icon-sm svg {
            width: 52%;
            height: 52%;
            stroke: currentColor;
        }

        .student-badge {
            background-color: rgba(244, 197, 66, 0.18);
            color: #6f5200;
            border: 1px solid rgba(244, 197, 66, 0.38);
        }

        .student-btn {
            background-color: var(--student-green);
            border-color: var(--student-green);
            color: #ffffff;
        }

        .student-btn,
        .student-outline-btn,
        .student-action-panel,
        .student-interactive-control,
        .student-menu-action,
        .student-action-panel .student-icon-sm {
            transition: transform .16s ease, box-shadow .16s ease, background-color .16s ease, border-color .16s ease;
        }

        .student-btn:hover,
        .student-btn:focus {
            background-color: #0f3f23;
            border-color: #0f3f23;
            color: #ffffff;
        }

        .student-outline-btn {
            border-color: rgba(20, 83, 45, 0.35);
            color: var(--student-green);
        }

        .student-outline-btn:hover,
        .student-outline-btn:focus {
            background-color: var(--student-green);
            border-color: var(--student-green);
            color: #ffffff;
        }

        .student-soft-panel {
            background-color: var(--student-green-soft);
            border: 1px solid rgba(20, 83, 45, 0.08);
            border-radius: 11px;
        }

        @media (hover: hover) and (pointer: fine) {
            .student-interactive-control:hover {
                transform: translateY(-3px);
                box-shadow: 0 .65rem 1.15rem rgba(20, 83, 45, .2);
            }

            .student-action-panel:hover {
                transform: translateY(-3px);
                border-color: rgba(20, 83, 45, .26);
                box-shadow: 0 .65rem 1.15rem rgba(20, 83, 45, .12);
            }

            .student-action-panel:hover .student-icon-sm {
                background-color: #b7f3d3;
                transform: scale(1.07);
            }
        }

        .student-btn:active,
        .student-outline-btn:active,
        .student-action-panel:active {
            transform: translateY(1px) scale(.99);
        }

        .student-interactive-control:active {
            transform: translateY(1px) scale(.97);
            box-shadow: none !important;
            filter: brightness(.96);
        }

        .student-menu-action:active {
            background-color: rgba(255, 255, 255, .16);
            transform: scale(.98);
        }

        @media (prefers-reduced-motion: reduce) {
            .student-btn,
            .student-outline-btn,
            .student-action-panel {
                transition: none;
            }
        }

        .student-activity-item {
            border-radius: 14px;
            transition: background-color 0.18s ease;
        }

        .student-activity-item:hover {
            background-color: var(--student-green-soft);
        }

        .student-detail-row {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
        }

        .student-detail-value {
            text-align: right;
        }

        .student-direction-title {
            display: block;
            font-weight: 700;
        }

        .student-direction-subtitle {
            display: block;
            color: #6c757d;
            font-size: .82rem;
            font-weight: 500;
        }

        .student-schedule-badges {
            display: flex;
            flex-wrap: wrap;
            gap: .45rem;
        }

        .student-soft-badge {
            background-color: var(--student-green-soft);
            color: var(--student-green);
            border: 1px solid rgba(20, 83, 45, 0.14);
        }

        .student-map-frame {
            height: 440px;
            width: 100%;
            border-radius: 0 0 16px 16px;
            overflow: hidden;
            background-color: var(--student-green-soft);
        }

        .student-map-frame > div {
            height: 100%;
            width: 100%;
        }

        @media (max-width: 767.98px) {
            .student-mobile-header {
                display: flex;
            }

            #studentDashboardTop,
            #studentRequestStatusCardWrapper,
            #studentLiveTracking,
            #studentSchedules,
            #studentAnnouncements,
            #studentUpdates,
            #studentFeedback {
                scroll-margin-top: 88px;
            }

            .student-dashboard main.container {
                padding-top: 2rem !important;
                padding-bottom: max(4rem, 14vh) !important;
            }

            .student-shell {
                display: flex;
                flex-direction: column;
                gap: .9rem;
            }

            .student-dashboard .row {
                --bs-gutter-y: 1rem;
            }

            .student-dashboard .row.g-4 {
                --bs-gutter-y: 1rem;
                --bs-gutter-x: 1rem;
            }

            .student-dashboard .mb-4 {
                margin-bottom: 1rem !important;
            }

            .student-dashboard .mt-4 {
                margin-top: 1rem !important;
            }

            .student-dashboard .my-5 {
                margin-top: 1rem !important;
                margin-bottom: 1rem !important;
            }

            .student-dashboard .row.mt-4 {
                margin-top: .35rem !important;
            }

            .student-dashboard .row.g-4.mb-4 + .row.mt-4 {
                margin-top: -.15rem !important;
            }

            .student-dashboard .row.mt-4 > [class*="col-"] > .student-card.mb-4 {
                margin-bottom: 0 !important;
            }

            .student-hero {
                margin-bottom: 0 !important;
                padding: 1rem !important;
                border-left-width: 6px;
                border-radius: 11px;
            }

            .student-hero .display-6 {
                font-size: 1.75rem;
                line-height: 1.15;
            }

            .student-hero .lead {
                font-size: 1rem;
            }

            .student-card {
                border-radius: 11px;
            }

            .student-card .card-body,
            .student-card .card-body.p-4,
            .student-card .card-body.p-lg-5 {
                padding: 1rem !important;
            }

            .student-main-feature {
                margin-top: 0 !important;
                margin-bottom: 1rem !important;
                box-shadow: 0 .4rem 1rem rgba(20, 83, 45, 0.08) !important;
            }

            .student-icon {
                width: 44px;
                height: 44px;
                font-size: .76rem;
            }

            .student-icon-sm {
                width: 38px;
                height: 38px;
                font-size: .7rem;
            }

            .student-soft-panel {
                padding: .85rem !important;
                border-radius: 10px;
            }

            .student-map-frame {
                height: 320px;
                border-radius: 0 0 11px 11px;
            }

            .student-action-panel {
                padding: 1rem !important;
            }

            .student-action-panel:active {
                transform: scale(.985);
                border-color: rgba(20, 83, 45, .24);
                background-color: #e7f8ef;
            }

            .student-action-panel:active .student-icon-sm {
                background-color: #b7f3d3;
                transform: scale(1.06);
            }

            .student-action-panel .alert {
                padding: .7rem .85rem;
            }

            .student-activity-item {
                padding: .85rem !important;
                border-radius: 12px;
            }

            .student-detail-row {
                flex-direction: column;
                gap: .25rem;
            }

            .student-detail-value {
                text-align: left;
                max-width: 100%;
            }

            .student-schedule-badges {
                width: 100%;
            }

            .student-schedule-badges .badge {
                white-space: normal;
                text-align: left;
            }

            .student-recent-activity-item {
                padding-right: 1rem !important;
            }

            .student-recent-activity-item .d-flex:first-of-type {
                padding-right: 2rem;
            }

            .dismiss-recent-activity {
                top: .7rem !important;
                right: .7rem !important;
                margin: 0 !important;
                padding: .45rem;
                border-radius: 999px;
                background-color: #ffffff;
                box-shadow: 0 .25rem .75rem rgba(15, 23, 42, 0.16);
                opacity: .8;
            }

            #clearCurrentRequestForm .btn,
            .student-action-form .btn,
            .student-phone-setup .btn {
                width: 100%;
                min-height: 42px;
            }

            .student-phone-setup {
                margin-bottom: 1rem !important;
            }
        }

        .student-action-form .btn:disabled {
            cursor: not-allowed;
            opacity: .62;
            filter: saturate(.85);
            pointer-events: none;
        }
    </style>
    @include('student.partials.navigation-styles')
</head>
<body class="bg-light student-dashboard">
    @include('student.partials.navigation', ['pageLabel' => 'Student Dashboard'])

    <main class="container py-5" id="studentDashboardTop">
        <div class="row justify-content-center">
            <div class="col-12 student-shell">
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

                @if (!$student)
                    <div class="card student-card shadow-sm border-0">
                        <div class="card-body p-4">
                            <h1 class="h3 fw-bold mb-3">Student Dashboard</h1>
                            <div class="alert alert-warning mb-0">
                                No student registration record was found for this account.
                            </div>
                        </div>
                    </div>
                @else
                    @if ($student->status === 'pending')
                        <div class="card student-card shadow-sm border-0">
                            <div class="card-body p-4">
                                <h1 class="h3 fw-bold mb-3">Student Dashboard</h1>

                                <div class="student-soft-panel d-grid gap-3 mb-4">
                                    <div class="student-detail-row"><span class="text-muted">Full Name</span><strong class="student-detail-value">{{ $student->full_name }}</strong></div>
                                    <div class="student-detail-row"><span class="text-muted">Student ID Number</span><strong class="student-detail-value">{{ $student->student_id_number }}</strong></div>
                                    @if ($student->isHighSchool())
                                        <div class="student-detail-row"><span class="text-muted">Education Level</span><strong class="student-detail-value">High School</strong></div>
                                        <div class="student-detail-row"><span class="text-muted">Grade Level</span><strong class="student-detail-value">{{ $student->grade_level ?? 'N/A' }}</strong></div>
                                    @else
                                        <div class="student-detail-row"><span class="text-muted">Course</span><strong class="student-detail-value">{{ $student->course ?? 'N/A' }}</strong></div>
                                        <div class="student-detail-row"><span class="text-muted">Year Level</span><strong class="student-detail-value">{{ $student->year_level ?? 'N/A' }}</strong></div>
                                    @endif
                                    <div class="student-detail-row"><span class="text-muted">Email</span><strong class="student-detail-value text-break">{{ $student->email }}</strong></div>
                                    <div class="student-detail-row"><span class="text-muted">Contact Number</span><strong class="student-detail-value">{{ $student->contact_number ?? 'N/A' }}</strong></div>
                                    <div class="student-detail-row"><span class="text-muted">Status</span><span class="student-detail-value"><span class="badge bg-warning text-dark">Pending</span></span></div>
                                    <div class="student-detail-row"><span class="text-muted">School Proof</span><span class="student-detail-value">@if ($student->student_id_photo)<a href="{{ route('files.student-id', $student->id) }}?v={{ urlencode($student->updated_at) }}" target="_blank" rel="noopener" class="btn student-outline-btn rounded-pill btn-sm d-inline-flex align-items-center"><svg class="me-1" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h9l3 3v15H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/></svg>View School Proof</a>@else<span class="text-muted">No file uploaded</span>@endif</span></div>
                                </div>

                                <div class="alert alert-warning">
                                    Your registration is currently pending approval. You cannot use student features yet.
                                </div>

                                <a href="{{ route('student.registration.edit') }}" class="btn student-btn rounded-pill px-4">
                                    Review / Edit Registration
                                </a>
                            </div>
                        </div>
                    @elseif ($student->status === 'rejected')
                        <div class="card student-card shadow-sm border-0">
                            <div class="card-body p-4">
                                <h1 class="h3 fw-bold mb-3">Student Dashboard</h1>

                                <div class="student-soft-panel d-grid gap-3 mb-4">
                                    <div class="student-detail-row"><span class="text-muted">Full Name</span><strong class="student-detail-value">{{ $student->full_name }}</strong></div>
                                    <div class="student-detail-row"><span class="text-muted">Student ID Number</span><strong class="student-detail-value">{{ $student->student_id_number }}</strong></div>
                                    @if ($student->isHighSchool())
                                        <div class="student-detail-row"><span class="text-muted">Education Level</span><strong class="student-detail-value">High School</strong></div>
                                        <div class="student-detail-row"><span class="text-muted">Grade Level</span><strong class="student-detail-value">{{ $student->grade_level ?? 'N/A' }}</strong></div>
                                    @else
                                        <div class="student-detail-row"><span class="text-muted">Course</span><strong class="student-detail-value">{{ $student->course ?? 'N/A' }}</strong></div>
                                        <div class="student-detail-row"><span class="text-muted">Year Level</span><strong class="student-detail-value">{{ $student->year_level ?? 'N/A' }}</strong></div>
                                    @endif
                                    <div class="student-detail-row"><span class="text-muted">Email</span><strong class="student-detail-value text-break">{{ $student->email }}</strong></div>
                                    <div class="student-detail-row"><span class="text-muted">Contact Number</span><strong class="student-detail-value">{{ $student->contact_number ?? 'N/A' }}</strong></div>
                                    <div class="student-detail-row"><span class="text-muted">Status</span><span class="student-detail-value"><span class="badge bg-danger">Rejected</span></span></div>
                                    <div class="student-detail-row"><span class="text-muted">School Proof</span><span class="student-detail-value">@if ($student->student_id_photo)<a href="{{ route('files.student-id', $student->id) }}?v={{ urlencode($student->updated_at) }}" target="_blank" rel="noopener" class="btn student-outline-btn rounded-pill btn-sm d-inline-flex align-items-center"><svg class="me-1" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h9l3 3v15H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/></svg>View School Proof</a>@else<span class="text-muted">No file uploaded</span>@endif</span></div>
                                </div>

                                <div class="alert alert-danger">
                                    <strong>Your registration was rejected.</strong><br>
                                    Reason: {{ $student->rejection_reason ?? 'No reason provided.' }}
                                </div>

                                <a href="{{ route('student.registration.edit') }}" class="btn student-btn rounded-pill px-4">
                                    Review / Edit Registration
                                </a>
                            </div>
                        </div>
                    @elseif ($student->status === 'approved')
                        @php
                            $todayDate = now()->format('M d, Y');
                            $statusLabel = $selectedBus ? 'Available' : 'Select a Bus';
                            $statusBadgeClass = $selectedBus ? 'bg-success' : 'bg-secondary';
                            $etaLabel = '&mdash;';
                            $busLabel = $selectedBus?->bus_name ?? $activeWaitingState?->bus?->bus_name ?? 'No bus selected';
                            $driverLabel = $selectedBus?->driver?->full_name
                                ? $selectedBus->driver->full_name
                                : '&mdash;';
                            $pickupLabel = $activeWaitingState?->pickupPoint?->pickup_point_name ?? 'No pickup selected yet';
                            $pickupDistanceLabel = '&mdash;';
                            $scheduleDirectionDisplay = function ($schedule) {
                                return match ($schedule?->trip_direction) {
                                    'outbound' => [
                                        'main' => 'Morning Pickup',
                                        'subtitle' => 'Barangay to School',
                                        'period' => 'Morning',
                                        'mode' => 'Outbound',
                                    ],
                                    'return' => [
                                        'main' => 'Afternoon Return',
                                        'subtitle' => 'School to Barangay',
                                        'period' => 'Afternoon',
                                        'mode' => 'Return',
                                    ],
                                    default => [
                                        'main' => 'Not specified',
                                        'subtitle' => '—',
                                        'period' => 'Not specified',
                                        'mode' => '—',
                                    ],
                                };
                            };
                            $nextScheduleDirection = $scheduleDirectionDisplay($nextSchedule);

                            if ($activeWaitingState) {
                                $etaLabel = match ($activeWaitingState->driver_response) {
                                    'wait_5_minutes' => '5 mins',
                                    'wait_10_minutes' => '10 mins',
                                    'cannot_wait' => 'Unavailable',
                                    default => 'Waiting for response',
                                };
                            } elseif ($latestClosedCannotWaitState) {
                                $busLabel = $latestClosedCannotWaitState->bus?->bus_name ?? $busLabel;
                            }

                            $initialAlertClass = 'alert alert-secondary mb-3 position-relative pe-5';
                            $initialMainText = '<strong>Live Update:</strong> No recent driver response yet.';
                            $initialBusText = '<strong>Bus:</strong> &mdash;';
                            $initialPickupPointText = '<strong>Pickup Point:</strong> &mdash;';
                            $initialExtraText = '<strong>Status:</strong> Waiting for updates.';
                            $initialDismissVisible = false;
                            $initialNoticeKey = '';

                            if ($activeWaitingState) {
                                $initialAlertClass = 'alert alert-info mb-3 position-relative pe-5';
                                $initialMainText = '<strong>Action:</strong> ' . ($activeWaitingState->action_type === 'wait_request' ? 'Wait Request' : 'I am at the Pick-up Point');
                                $initialBusText = '<strong>Bus:</strong> ' . ($activeWaitingState->bus?->bus_name ?? '&mdash;');
                                $initialPickupPointText = '<strong>Pickup Point:</strong> ' . ($activeWaitingState->pickupPoint?->pickup_point_name ?? '&mdash;');
                                $initialExtraText = '<strong>Driver Response:</strong> ' . match ($activeWaitingState->driver_response) {
                                    'wait_5_minutes' => 'Wait 5 minutes',
                                    'wait_10_minutes' => 'Wait 10 minutes',
                                    'cannot_wait' => 'Cannot wait',
                                    default => 'No response yet',
                                };
                            } elseif ($latestClosedCannotWaitState) {
                                $initialAlertClass = 'alert alert-warning mb-3 position-relative pe-5';
                                $initialMainText = '<strong>Live Update:</strong> Cannot wait';
                                $initialBusText = '<strong>Bus:</strong> ' . ($latestClosedCannotWaitState->bus?->bus_name ?? '&mdash;');
                                $initialPickupPointText = '<strong>Pickup Point:</strong> ' . ($latestClosedCannotWaitState->pickupPoint?->pickup_point_name ?? '&mdash;');
                                $initialExtraText = '<strong>Status:</strong> Your latest wait request was closed automatically by the driver.';
                                $initialDismissVisible = true;
                                $initialNoticeKey = 'cannot_wait_' . $latestClosedCannotWaitState->id . '_' . optional($latestClosedCannotWaitState->driver_responded_at)?->timestamp;
                            }
                        @endphp

                        <section class="student-hero shadow-sm mb-4 p-4 p-lg-5">
                            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-4">
                                <div>
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                                        <span class="badge rounded-pill student-badge px-3 py-2">Approved</span>
                                        <span class="text-muted small">{{ $todayDate }}</span>
                                    </div>
                                    <h1 class="display-6 fw-bold text-success-emphasis mb-2">
                                        Welcome back, {{ $student->full_name }}.
                                    </h1>
                                    <p class="lead text-muted mb-0">Here's your transport status today.</p>
                                </div>

                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <a href="{{ route('student.qr.index', $selectedBus ? ['bus_id' => $selectedBus->id] : []) }}" class="btn student-outline-btn rounded-pill px-4 student-interactive-control">
                                        My QR
                                    </a>
                                </div>
                            </div>
                        </section>

                        <div class="row g-4 mb-4">
                            <div class="col-12 col-xl-6 order-1 order-xl-1">
                                <div class="card student-card student-status-card shadow-sm border-0" id="studentRequestStatusCardWrapper">
                                    <div class="card-body p-4">
                                        <div class="d-flex align-items-start justify-content-between gap-3 mb-4">
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="student-icon rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                        <path d="M6 17h12M7 17v2M17 17v2M5 14V7a3 3 0 0 1 3-3h8a3 3 0 0 1 3 3v7a3 3 0 0 1-3 3H8a3 3 0 0 1-3-3Z"/>
                                                        <path d="M5 10h14M8 13h.01M16 13h.01"/>
                                                    </svg>
                                                </div>
                                                <div>
                                                    <p class="text-uppercase text-success fw-semibold small mb-1">Today Status</p>
                                                    <h2 class="h3 fw-bold mb-0">{{ $busLabel }}</h2>
                                                </div>
                                            </div>
                                            <span class="badge {{ $statusBadgeClass }} rounded-pill px-3 py-2" id="todayStatusBadge">{{ $statusLabel }}</span>
                                        </div>

                                        <div class="row g-3 mb-4">
                                            <div class="col-sm-4">
                                                <div class="student-soft-panel p-3 h-100">
                                                    <div class="text-muted small mb-1">Driver</div>
                                                    <div class="fw-semibold" id="driverNameSummary">{!! $driverLabel !!}</div>
                                                </div>
                                            </div>
                                            <div class="col-sm-4">
                                                <div class="student-soft-panel p-3 h-100">
                                                    <div class="text-muted small mb-1">ETA</div>
                                                    <div class="fw-semibold" id="todayEtaSummary">{!! $etaLabel !!}</div>
                                                </div>
                                            </div>
                                            <div class="col-sm-4">
                                                <div class="student-soft-panel p-3 h-100">
                                                    <div class="text-muted small mb-1">Student ID</div>
                                                    <div class="fw-semibold">{{ $student->student_id_number }}</div>
                                                </div>
                                            </div>
                                        </div>

                                        <div id="studentRequestStatusAlert" class="student-soft-panel p-3 mb-3 position-relative pe-5" data-notice-key="{{ $initialNoticeKey }}">
                                            <button
                                                type="button"
                                                class="btn-close position-absolute top-0 end-0 mt-3 me-3"
                                                aria-label="Close"
                                                id="dismissUnifiedCannotWaitNotice"
                                                style="{{ $initialDismissVisible ? '' : 'display: none;' }}"
                                            ></button>

                                            <div id="studentRequestStatusMain">{!! $initialMainText !!}</div>
                                            <div class="mt-2" id="studentRequestStatusBus">{!! $initialBusText !!}</div>
                                            <div id="studentRequestStatusPickupPoint">{!! $initialPickupPointText !!}</div>
                                            <div id="studentRequestStatusExtra">{!! $initialExtraText !!}</div>
                                            <div id="studentWaitCountdown" class="fw-semibold text-success mt-2 d-none" aria-live="polite"></div>
                                        </div>

                                        <div id="studentWaitConversation" class="student-soft-panel p-3 mb-3 d-none">
                                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                                <strong>Driver Messages <span id="studentWaitUnreadBadge" class="badge bg-danger d-none"></span></strong>
                                                <span id="studentWaitConversationState" class="small text-muted">Loading...</span>
                                            </div>
                                            <div id="studentWaitMessageHistory" class="border rounded bg-white p-3 mb-3" style="max-height: 240px; overflow-y: auto;" aria-live="polite">
                                                <p class="text-muted small mb-0">No messages yet.</p>
                                            </div>
                                            <form id="studentWaitMessageForm" class="d-flex flex-column flex-sm-row gap-2">
                                                @csrf
                                                <label class="visually-hidden" for="studentWaitMessageInput">Message to Driver</label>
                                                <input id="studentWaitMessageInput" name="message" type="text" maxlength="1000" class="form-control" placeholder="Type a message about this request" required>
                                                <button type="submit" class="btn student-btn px-4">Send</button>
                                            </form>
                                            <div id="studentWaitMessageFeedback" class="small mt-2 d-none" role="status"></div>
                                        </div>

                                        <form
                                            action="{{ route('student.waiting-states.clear') }}"
                                            method="POST"
                                            id="clearCurrentRequestForm"
                                            style="{{ $activeWaitingState ? '' : 'display: none;' }}"
                                        >
                                            @csrf
                                            <button type="submit" class="btn btn-outline-danger rounded-pill px-4">
                                                Cancel Current Request
                                            </button>
                                        </form>

                                        <div class="modal fade" id="studentCancelRequestModal" tabindex="-1" aria-labelledby="studentCancelRequestTitle" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content rounded-4 border-0 shadow">
                                                    <div class="modal-header border-0 pb-0">
                                                        <h2 class="modal-title h4 fw-bold" id="studentCancelRequestTitle">Cancel current request?</h2>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <p class="mb-0">The Driver will no longer see this active request. You can send a new request later while the Trip is active.</p>
                                                    </div>
                                                    <div class="student-cancel-actions">
                                                        <button type="button" class="btn btn-outline-success rounded-pill w-100" data-bs-dismiss="modal">Keep Request</button>
                                                        <button type="button" class="btn btn-danger rounded-pill w-100" id="confirmStudentCancelRequest">Cancel Request</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12 col-xl-6 order-2 order-xl-2">
                                <div class="card student-card shadow-sm border-0">
                                    <div class="card-body p-4">
                                        <div class="d-flex align-items-center gap-3 mb-4">
                                            <div class="student-icon rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true">
                                                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M12 21s6-5.2 6-11a6 6 0 1 0-12 0c0 5.8 6 11 6 11Z"/><circle cx="12" cy="10" r="2"/>
                                                </svg>
                                            </div>
                                            <div>
                                                <p class="text-uppercase text-success fw-semibold small mb-1">Pickup Details</p>
                                                <div class="text-muted small">Selected Pickup Point</div>
                                                <h2 class="h5 fw-bold mb-0" id="selectedPickupPointLabel">{{ $pickupLabel }}</h2>
                                            </div>
                                        </div>

                                        <div class="d-grid gap-3 mb-4">
                                            <div class="student-detail-row">
                                                <span class="text-muted">Next Scheduled Departure</span>
                                                <strong class="student-detail-value">
                                                    @if ($nextSchedule)
                                                        {{ $nextScheduleDepartureLabel }}
                                                    @else
                                                        No schedule available
                                                    @endif
                                                </strong>
                                            </div>
                                            <div class="student-detail-row">
                                                <span class="text-muted">Scheduled Trip</span>
                                                <strong class="student-detail-value">{{ $nextSchedule?->schedule_name ?? '—' }}</strong>
                                            </div>
                                            <div class="student-detail-row">
                                                <span class="text-muted">Trip Direction</span>
                                                <strong class="student-detail-value">
                                                    <span class="student-direction-title">{{ $nextScheduleDirection['main'] }}</span>
                                                    <span class="student-direction-subtitle">{{ $nextScheduleDirection['subtitle'] }}</span>
                                                </strong>
                                            </div>
                                            <div class="student-detail-row">
                                                <span class="text-muted">Route</span>
                                                <strong class="student-detail-value">{{ $selectedBus?->route?->route_name ?? $nextSchedule?->route?->route_name ?? '—' }}</strong>
                                            </div>
                                        </div>

                                        <form method="GET" action="{{ route('student.dashboard') }}" id="busSelectionForm">
                                            <label for="bus_id" class="form-label fw-semibold">Available Buses</label>
                                            @if (!$selectedBus)
                                                <div class="small text-muted mb-2">Select a Bus to view pickup and live tracking details.</div>
                                            @endif
                                            <select
                                                name="bus_id"
                                                id="bus_id"
                                                class="form-select rounded-pill"
                                                onchange="document.getElementById('busSelectionForm').submit();"
                                            >
                                                <option value="">{{ $availableBuses->isEmpty() ? 'No available buses for your Company' : 'Select Bus' }}</option>
                                                @foreach ($availableBuses as $bus)
                                                    <option value="{{ $bus->id }}" {{ (int) ($selectedBus?->id) === (int) $bus->id ? 'selected' : '' }}>
                                                        {{ $bus->bus_name }} ({{ $bus->plate_number }})
                                                        @if($bus->route)
                                                            - Route: {{ $bus->route->route_name }}
                                                        @endif
                                                    </option>
                                                @endforeach
                                            </select>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <section class="student-soft-panel student-phone-setup p-3 p-md-4 mb-4" aria-labelledby="studentPhoneSetupTitle">
                            <div class="student-phone-setup-grid">
                                <div>
                                    <h2 class="h6 fw-bold mb-1" id="studentPhoneSetupTitle">Phone Setup</h2>
                                    <div class="small text-muted">Enable alerts and location for request actions on this phone.</div>
                                </div>
                                <div class="student-phone-setup-control">
                                    <button type="button" class="btn btn-success btn-sm rounded-pill" id="studentRequestNotificationPermission">
                                        Enable Notifications
                                    </button>
                                    <div id="studentNotificationPermissionStatus" class="form-text text-muted mt-2">
                                        Notifications show driver responses and transport updates.
                                    </div>
                                </div>
                                <div class="student-phone-setup-control">
                                    <button type="button" class="btn btn-success btn-sm rounded-pill" id="studentRequestLocationPermission">
                                        Enable Location
                                    </button>
                                    <div id="studentLocationPermissionStatus" class="form-text text-muted mt-2">
                                        Location is used only when submitting Wait Request or I'm Here.
                                    </div>
                                </div>
                            </div>
                        </section>

                        @if ($selectedBus && $selectedBusHasRoute)
                            <div class="card student-card student-main-feature border-0 my-5" id="studentLiveTracking">
                                <div class="card-body p-4">
                                    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="student-icon rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true">
                                                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="m3 6 5-2 8 3 5-2v13l-5 2-8-3-5 2V6Z"/><path d="M8 4v13M16 7v13"/>
                                                </svg>
                                            </div>
                                            <div>
                                                <p class="text-uppercase text-success fw-semibold small mb-1">Main Feature</p>
                                                <h2 class="h4 fw-bold mb-0">Live Bus Tracking</h2>
                                            </div>
                                        </div>
                                        <span class="badge student-badge rounded-pill px-3 py-2">{{ $selectedBus->bus_name }}</span>
                                    </div>

                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <div class="student-soft-panel p-3 h-100">
                                                <div class="text-muted small">Trip Status</div>
                                                <div class="fw-semibold" id="liveTripStatus">Waiting for live data...</div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="student-soft-panel p-3 h-100">
                                                <div class="text-muted small">Speed (km/h)</div>
                                                <div class="fw-semibold" id="liveSpeed">&mdash;</div>
                                            </div>
                                        </div>
                                    </div>

                                    <span class="d-none" id="liveLatitude" aria-hidden="true">&mdash;</span>
                                    <span class="d-none" id="liveLongitude" aria-hidden="true">&mdash;</span>

                                    <div class="row g-3 mt-1">
                                        <div class="col-md-6">
                                            <div class="student-soft-panel p-3 h-100" id="destinationEtaCard">
                                                <div class="text-muted small" id="destinationEtaTitle">Destination ETA (School)</div>
                                                <div class="fw-semibold" id="destinationEtaLabel">Waiting for trip...</div>
                                                <div class="text-muted" id="destinationDistanceLabel" style="font-size: 0.75rem;">&mdash;</div>
                                                <div class="text-muted" id="destinationEtaSubtitle" style="font-size: 0.75rem;">Automatic to Route End (Outbound)</div>
                                                <div id="destinationEtaStatus" class="mt-2"></div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="student-soft-panel p-3 h-100">
                                                <div class="text-muted small">Stop ETA & Distance</div>
                                                <div class="fw-semibold" id="pickupEtaLabel">Select marker for ETA</div>
                                                <div class="text-muted" id="pickupDistanceLabel" style="font-size: 0.75rem;">&mdash;</div>
                                                <div id="pickupEtaStatus" class="mt-2"></div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="alert alert-secondary mt-3 mb-0" id="liveReadStatusMessage">
                                        Loading live tracking...
                                    </div>

                                    <div class="alert alert-success-subtle border-success-subtle mt-3 mb-0 {{ $selectedBusHasActiveTrip ? 'd-none' : '' }}" id="studentRoutePreviewNotice" role="status">
                                        <div class="fw-semibold">Route preview &mdash; No active trip</div>
                                        <div class="small mt-1">
                                            This map shows the saved route and pickup points. Live Bus location and ETA will appear after the Driver starts the Trip.
                                        </div>
                                    </div>
                                </div>
                                <div class="student-map-frame">
                                    <div id="studentLiveMap"></div>
                                </div>
                            </div>

                            @if ($pickupPoints->isEmpty())
                                <div class="alert alert-warning mb-4">
                                    No pickup points are available yet for this bus route.
                                </div>
                            @else
                                <div id="studentActionFeedbackAlert" class="alert alert-info d-none mb-3 position-relative pe-5" role="alert">
                                    <button
                                        type="button"
                                        class="btn-close position-absolute top-0 end-0 mt-3 me-3"
                                        aria-label="Close"
                                        id="dismissStudentActionFeedbackAlert"
                                    ></button>
                                    <div id="studentActionFeedbackMessage"></div>
                                </div>

                                <div class="card student-card shadow-sm border-0 mb-4">
                                    <div class="card-body p-4">
                                        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
                                            <div>
                                                <p class="text-uppercase text-success fw-semibold small mb-1">Quick Actions</p>
                                                <h2 class="h5 fw-bold mb-0">What do you need today?</h2>
                                            </div>
                                            <a href="#studentSchedules" class="btn student-outline-btn rounded-pill px-4 student-interactive-control">View Schedule</a>
                                        </div>

                                        <div
                                            id="studentWaitingActionsBlockedNotice"
                                            class="alert alert-info mb-3 {{ (!$selectedBusHasActiveTrip || $hasBoardedActiveTrip) ? '' : 'd-none' }}"
                                        >
                                            {{ !$selectedBusHasActiveTrip
                                                ? "Wait Request and I'm Here will be available when the selected Bus starts a Trip."
                                                : "You have already boarded the active trip. Wait Request and I'm Here will be available again after the trip ends." }}
                                        </div>

                                        @php
                                            $activeRequestUsesAnotherBus = $activeWaitingState
                                                && (int) $activeWaitingState->bus_id !== (int) $selectedBus->id;
                                            $imHereLocked = $activeRequestUsesAnotherBus
                                                || $activeWaitingState?->action_type === 'im_here';
                                            $waitRequestLocked = (bool) $activeWaitingState;
                                        @endphp

                                            <div id="studentActiveRequestNotice" class="alert alert-warning mb-3 {{ $activeWaitingState ? '' : 'd-none' }}">
                                                @if ($activeWaitingState)
                                                {{ $activeRequestUsesAnotherBus
                                                    ? 'You already have an active request for ' . ($activeWaitingState->bus?->bus_name ?? 'another Bus') . '. Ride actions are disabled for this Bus.'
                                                    : ($activeWaitingState->action_type === 'im_here'
                                                        ? 'You already marked that you are at the pickup point.'
                                                        : 'Your active Wait Request stays with this Bus. You may mark I\'m Here when you arrive.') }}
                                                @endif
                                            </div>

                                        <div id="studentWaitingActionPanels" class="row g-3 {{ (!$selectedBusHasActiveTrip || $hasBoardedActiveTrip) ? 'd-none' : '' }}">
                                            <div class="col-md-6">
                                                <div class="student-soft-panel student-action-panel p-4 h-100">
                                                    <div class="d-flex align-items-center gap-3 mb-3">
                                                        <div class="student-icon-sm rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true">
                                                            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                                                <path d="M12 21s6-5.2 6-11a6 6 0 1 0-12 0c0 5.8 6 11 6 11Z"/><path d="m9.5 10 1.6 1.6 3.4-3.4"/>
                                                            </svg>
                                                        </div>
                                                        <h3 class="h6 fw-bold mb-0">I'm at the Pick-up Point</h3>
                                                    </div>

                                                    <form action="{{ route('student.waiting-states.store') }}" method="POST" class="student-action-form">
                                                        @csrf
                                                        <input type="hidden" name="bus_id" value="{{ $selectedBus->id }}">
                                                        <input type="hidden" name="action_type" value="im_here">
                                                        <input type="hidden" name="current_latitude" class="current-latitude">
                                                        <input type="hidden" name="current_longitude" class="current-longitude">
                                                        <input type="hidden" name="location_accuracy_meters" class="location-accuracy-meters">
                                                        <input type="hidden" name="pickup_point_id" class="manual-pickup-point-hidden-input">

                                                        <div class="alert alert-light border mb-3 small">
                                                            Automatic nearest valid pickup point detection will be used first.
                                                        </div>

                                                        <div class="mb-3 d-none manual-fallback-wrapper">
                                                            <label for="im_here_pickup_point_id" class="form-label">Pickup Point</label>
                                                            <select
                                                                id="im_here_pickup_point_id"
                                                                class="form-select manual-pickup-point-select @error('pickup_point_id') is-invalid @enderror"
                                                            >
                                                                <option value="">Select Pickup Point</option>
                                                                @foreach ($pickupPoints as $pickupPoint)
                                                                    <option value="{{ $pickupPoint->id }}">
                                                                        {{ $pickupPoint->pickup_point_name }}
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                            @error('pickup_point_id')
                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                            @enderror
                                                            <div class="form-text">
                                                                Manual fallback appears only if automatic detection fails.
                                                            </div>
                                                        </div>

                                                        <button type="submit" class="btn student-btn rounded-pill w-100 fw-semibold action-submit-button student-interactive-control" data-action-locked="{{ $imHereLocked ? 'true' : 'false' }}" @disabled($imHereLocked)>
                                                            I'm at the Pick-up Point
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>

                                            <div class="col-md-6">
                                                <div class="student-soft-panel student-action-panel p-4 h-100">
                                                    <div class="d-flex align-items-center gap-3 mb-3">
                                                        <div class="student-icon-sm rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true">
                                                            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                                                <circle cx="12" cy="12" r="8"/><path d="M12 8v4l2.5 1.5"/>
                                                            </svg>
                                                        </div>
                                                        <h3 class="h6 fw-bold mb-0">Wait Request</h3>
                                                    </div>

                                                    <form action="{{ route('student.waiting-states.store') }}" method="POST" class="student-action-form">
                                                        @csrf
                                                        <input type="hidden" name="bus_id" value="{{ $selectedBus->id }}">
                                                        <input type="hidden" name="action_type" value="wait_request">
                                                        <input type="hidden" name="current_latitude" class="current-latitude">
                                                        <input type="hidden" name="current_longitude" class="current-longitude">
                                                        <input type="hidden" name="location_accuracy_meters" class="location-accuracy-meters">
                                                        <input type="hidden" name="pickup_point_id" class="manual-pickup-point-hidden-input">

                                                        <div class="alert alert-light border mb-3 small">
                                                            Automatic nearest valid pickup point detection will be used first.
                                                        </div>

                                                        <div class="mb-3 d-none manual-fallback-wrapper">
                                                            <label for="wait_pickup_point_id" class="form-label">Pickup Point</label>
                                                            <select
                                                                id="wait_pickup_point_id"
                                                                class="form-select manual-pickup-point-select @error('pickup_point_id') is-invalid @enderror"
                                                            >
                                                                <option value="">Select Pickup Point</option>
                                                                @foreach ($pickupPoints as $pickupPoint)
                                                                    <option value="{{ $pickupPoint->id }}">
                                                                        {{ $pickupPoint->pickup_point_name }}
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                            @error('pickup_point_id')
                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                            @enderror
                                                            <div class="form-text">
                                                                Manual fallback appears only if automatic detection fails.
                                                            </div>
                                                        </div>

                                                        <button type="submit" class="btn btn-warning rounded-pill w-100 text-white fw-semibold action-submit-button student-interactive-control" data-action-locked="{{ $waitRequestLocked ? 'true' : 'false' }}" @disabled($waitRequestLocked)>
                                                            Wait Request
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @elseif ($selectedBus && !$selectedBusHasRoute)
                            <div class="alert alert-warning shadow-sm mb-4">
                                The selected bus is available, but it does not yet have an assigned route. Pickup point actions are not available yet for this bus.
                            </div>
                        @endif

                        <div class="row g-4 mb-4" id="studentUpdates">
                            <div class="col-lg-6 order-1" id="studentSchedules">
                                <div class="card student-card shadow-sm border-0 h-100">
                                    <div class="card-body p-4">
                                        <div class="d-flex align-items-center gap-3 mb-4">
                                            <div class="student-icon-sm rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true">
                                                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                                    <rect x="4" y="5" width="16" height="15" rx="2"/><path d="M8 3v4M16 3v4M4 10h16M8 14h.01M12 14h.01M16 14h.01"/>
                                                </svg>
                                            </div>
                                            <div>
                                                <p class="text-uppercase text-success fw-semibold small mb-1">Schedule</p>
                                                <h2 class="h5 fw-bold mb-0">Visible Trips</h2>
                                            </div>
                                        </div>

                                        @if ($visibleSchedules->isEmpty())
                                            <div class="text-muted">No schedules available right now.</div>
                                        @else
                                            <div class="d-grid gap-3">
                                                @foreach ($visibleSchedules as $schedule)
                                                    @php
                                                        $scheduleDirection = $scheduleDirectionDisplay($schedule);
                                                    @endphp
                                                    <div class="student-activity-item border p-3 bg-white">
                                                        <div class="fw-semibold mb-1">{{ $schedule->schedule_name }}</div>
                                                        <div class="student-schedule-badges mb-2">
                                                            <span class="badge student-soft-badge rounded-pill">{{ $scheduleDirection['period'] }}</span>
                                                            <span class="badge student-soft-badge rounded-pill">{{ $scheduleDirection['mode'] }}</span>
                                                            <span class="badge student-badge rounded-pill">
                                                                {{ \Carbon\Carbon::parse($schedule->departure_time)->format('h:i A') }}
                                                            </span>
                                                        </div>
                                                        <div class="d-flex justify-content-between gap-3 mb-1">
                                                            <div class="text-muted small">
                                                                Route: <strong class="text-dark">{{ $schedule->route?->route_name ?? '—' }}</strong>
                                                            </div>
                                                        </div>
                                                        <div class="text-muted small">
                                                            {{ $scheduleDirection['main'] }} - {{ $scheduleDirection['subtitle'] }}
                                                            <br>
                                                            Arrival: {{ \Carbon\Carbon::parse($schedule->arrival_time)->format('h:i A') }}
                                                            <br>
                                                            Days:
                                                            {{ collect([
                                                                $schedule->monday ? 'Mon' : null,
                                                                $schedule->tuesday ? 'Tue' : null,
                                                                $schedule->wednesday ? 'Wed' : null,
                                                                $schedule->thursday ? 'Thu' : null,
                                                                $schedule->friday ? 'Fri' : null,
                                                                $schedule->saturday ? 'Sat' : null,
                                                                $schedule->sunday ? 'Sun' : null,
                                                            ])->filter()->implode(', ') ?: '—' }}
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-6 order-2" id="studentAnnouncements">
                                <div class="card student-card shadow-sm border-0 h-100">
                                    <div class="card-body p-4">
                                        <div class="d-flex align-items-center gap-3 mb-4">
                                            <div class="student-icon-sm rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true">
                                                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M4 13V9l11-4v12L4 13Z"/><path d="M15 9a4 4 0 0 1 0 4M6 13l1 6h3l-1-5"/>
                                                </svg>
                                            </div>
                                            <div>
                                                <p class="text-uppercase text-success fw-semibold small mb-1">Announcements</p>
                                                <h2 class="h5 fw-bold mb-0">Barangay Updates</h2>
                                            </div>
                                        </div>

                                        @if ($announcements->isEmpty())
                                            <div class="text-muted">No announcements available right now.</div>
                                        @else
                                            <div class="d-grid gap-3">
                                                @foreach ($announcements as $announcement)
                                                    <div class="student-activity-item border p-3 bg-white">
                                                        <div class="d-flex justify-content-between align-items-start gap-3 mb-2">
                                                            <h3 class="h6 fw-bold mb-0">{{ $announcement->title }}</h3>
                                                            <span class="text-muted small text-nowrap">
                                                                {{ optional($announcement->published_at)->format('M d') ?? '—' }}
                                                            </span>
                                                        </div>
                                                        <p class="text-muted small mb-0">{{ \Illuminate\Support\Str::limit($announcement->message, 130) }}</p>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-4 g-4 align-items-start" id="studentFeedback">
                            <div class="col-12 col-lg-7">
                                <div class="card student-card student-feedback-card shadow-sm border-0 mb-4">
                                    <div class="card-body p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                                        <div>
                                            <p class="text-uppercase text-success fw-semibold small mb-1">Feedback / Reports</p>
                                            <h2 class="h5 fw-bold mb-2">Send and review your reports</h2>
                                            <p class="text-muted mb-0">Use the focused page to submit feedback and follow your latest status updates.</p>
                                        </div>
                                        <a href="{{ route('student.feedback.index') }}" class="btn student-btn rounded-pill px-4 student-interactive-control flex-shrink-0">
                                            Open Feedback / Reports
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12 col-lg-5">
                                <div class="card student-card shadow-sm border-0 mb-4">
                                    <div class="card-body p-4">
                                        <div class="d-flex align-items-center gap-3 mb-4">
                                            <div class="student-icon-sm rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true">
                                                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M5 5h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H9l-5 3V7a2 2 0 0 1 2-2Z"/><path d="M8 9h8M8 13h5"/>
                                                </svg>
                                            </div>
                                            <div>
                                                <p class="text-uppercase text-success fw-semibold small mb-1">Feedback Status</p>
                                                <h3 class="h6 fw-bold mb-0">Latest Report Updates</h3>
                                            </div>
                                        </div>

                                        @if ($recentFeedbackItems->isEmpty())
                                            <div class="d-grid gap-3">
                                                <div class="student-activity-item student-recent-activity-item border p-3 bg-white">
                                                    <div class="fw-semibold small">No recent feedback yet</div>
                                                    <div class="text-muted small">Submitted reports and status updates will appear here.</div>
                                                </div>
                                            </div>
                                        @else
                                            <div class="d-grid gap-3">
                                                @foreach ($recentFeedbackItems as $feedbackItem)
                                                    <div class="student-activity-item student-recent-activity-item border p-3 bg-white position-relative pe-5">
                                                        <form method="POST" action="{{ route('student.feedback.dismiss', $feedbackItem) }}" class="mb-0" data-submit-guard="true">
                                                            @csrf
                                                            <button type="submit" class="btn-close position-absolute top-0 end-0 mt-3 me-3 dismiss-recent-activity" aria-label="Hide feedback update" data-submitting-text=""></button>
                                                        </form>
                                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                                            <div class="fw-semibold small">
                                                                {{ \Illuminate\Support\Str::limit($feedbackItem->subject, 45) }}
                                                            </div>
                                                            @php
                                                                $studentFeedbackStatusBadgeClass = match ($feedbackItem->status) {
                                                                    'in_progress' => 'bg-primary',
                                                                    'resolved' => 'bg-success',
                                                                    'dismissed' => 'bg-danger',
                                                                    default => 'bg-secondary',
                                                                };
                                                            @endphp

                                                            <span class="badge {{ $studentFeedbackStatusBadgeClass }}">
                                                                {{ ucwords(str_replace('_', ' ', $feedbackItem->status)) }}
                                                            </span>
                                                        </div>

                                                        <div class="text-muted small mb-2">
                                                            {{ ucwords(str_replace('_', ' ', $feedbackItem->category)) }}
                                                            <br>
                                                            {{ optional($feedbackItem->submitted_at)->format('M d, Y h:i A') ?? '—' }}
                                                        </div>

                                                        <div class="small">
                                                            {{ \Illuminate\Support\Str::limit($feedbackItem->message, 90) }}
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </main>

    @if ($student && $student->status === 'approved')
        <script type="module">
            import { initializeApp } from 'https://www.gstatic.com/firebasejs/10.12.2/firebase-app.js';
            import { getAuth, signInWithCustomToken } from 'https://www.gstatic.com/firebasejs/10.12.2/firebase-auth.js';
            import { getFirestore, doc, onSnapshot } from 'https://www.gstatic.com/firebasejs/10.12.2/firebase-firestore.js';

            document.addEventListener('DOMContentLoaded', async function () {
                function loadGoogleMapsApi(apiKey) {
                    return new Promise(function (resolve, reject) {
                        if (window.google && window.google.maps) {
                            resolve(window.google.maps);
                            return;
                        }

                        if (!apiKey) {
                            reject(new Error('Google Maps API key is missing.'));
                            return;
                        }

                        const script = document.createElement('script');
                        script.src = `https://maps.googleapis.com/maps/api/js?key=${apiKey}&libraries=geometry`;
                        script.async = true;
                        script.defer = true;
                        script.onload = function () {
                            if (window.google && window.google.maps) {
                                resolve(window.google.maps);
                            } else {
                                reject(new Error('Google Maps JavaScript API failed to initialize.'));
                            }
                        };
                        script.onerror = function () {
                            reject(new Error('Google Maps JavaScript API failed to load.'));
                        };

                        document.head.appendChild(script);
                    });
                }

                const studentId = @json($student?->id);
                const selectedBusId = @json($selectedBus?->id);
                const studentBarangayId = @json($student?->barangay_id);
                const googleMapsApiKey = @json(config('services.google_maps.api_key'));
                const pickupPoints = @json($pickupPointsForMap ?? []);
                const routeStartLat = @json($routeStartLat);
                const routeStartLng = @json($routeStartLng);
                const routeEndLat = @json($routeEndLat);
                const routeEndLng = @json($routeEndLng);
                const routeEncodedPolyline = @json($selectedBus?->route?->route_polyline ?? null);
                const waitingStateStatusUrl = @json(route('student.waiting-states.status'));
                const studentRequestStatusAlert = document.getElementById('studentRequestStatusAlert');
                const studentRequestStatusMain = document.getElementById('studentRequestStatusMain');
                const studentRequestStatusBus = document.getElementById('studentRequestStatusBus');
                const studentRequestStatusPickupPoint = document.getElementById('studentRequestStatusPickupPoint');
                const studentRequestStatusExtra = document.getElementById('studentRequestStatusExtra');
                const studentWaitCountdown = document.getElementById('studentWaitCountdown');
                const studentWaitConversation = document.getElementById('studentWaitConversation');
                const studentWaitConversationState = document.getElementById('studentWaitConversationState');
                const studentWaitUnreadBadge = document.getElementById('studentWaitUnreadBadge');
                const studentWaitMessageHistory = document.getElementById('studentWaitMessageHistory');
                const studentWaitMessageForm = document.getElementById('studentWaitMessageForm');
                const studentWaitMessageInput = document.getElementById('studentWaitMessageInput');
                const studentWaitMessageFeedback = document.getElementById('studentWaitMessageFeedback');
                const todayStatusBadge = document.getElementById('todayStatusBadge');
                const todayEtaSummary = document.getElementById('todayEtaSummary');
                const driverNameSummary = document.getElementById('driverNameSummary');
                const dismissUnifiedCannotWaitNotice = document.getElementById('dismissUnifiedCannotWaitNotice');
                const clearCurrentRequestForm = document.getElementById('clearCurrentRequestForm');
                const studentCancelRequestModal = document.getElementById('studentCancelRequestModal');
                const confirmStudentCancelRequest = document.getElementById('confirmStudentCancelRequest');
                const studentRequestNotificationPermission = document.getElementById('studentRequestNotificationPermission');
                const studentRequestLocationPermission = document.getElementById('studentRequestLocationPermission');
                const studentNotificationPermissionStatus = document.getElementById('studentNotificationPermissionStatus');
                const studentLocationPermissionStatus = document.getElementById('studentLocationPermissionStatus');
                const studentActionFeedbackAlert = document.getElementById('studentActionFeedbackAlert');
                const studentActionFeedbackMessage = document.getElementById('studentActionFeedbackMessage');
                const dismissStudentActionFeedbackAlert = document.getElementById('dismissStudentActionFeedbackAlert');
                const studentActionForms = document.querySelectorAll('.student-action-form');
                const studentWaitingActionPanels = document.getElementById('studentWaitingActionPanels');
                const studentWaitingActionsBlockedNotice = document.getElementById('studentWaitingActionsBlockedNotice');
                const dismissRecentActivityButtons = document.querySelectorAll('.dismiss-recent-activity');
                const liveTripStatus = document.getElementById('liveTripStatus');
                const liveLatitude = document.getElementById('liveLatitude');
                const liveLongitude = document.getElementById('liveLongitude');
                const liveSpeed = document.getElementById('liveSpeed');
                const selectedPickupPointLabel = document.getElementById('selectedPickupPointLabel');
                const liveReadStatusMessage = document.getElementById('liveReadStatusMessage');
                const studentRoutePreviewNotice = document.getElementById('studentRoutePreviewNotice');
                const mapContainer = document.getElementById('studentLiveMap');
                const initialDriverNameSummary = driverNameSummary?.textContent?.trim() || '—';
                const initialTodayEtaSummary = todayEtaSummary?.textContent?.trim() || '—';

                let manualTargetPickupPoint = null;
                let activeWaitingStateData = null;
                let lastStudentLocationReadinessCheckAt = 0;
                let studentLocationPermissionState = 'unknown';
                let lastStudentNotificationReadinessCheckAt = 0;
                let lastKnownBusData = null;
                let map = null;
                let busMarker = null;
                let pickupPointMarkers = [];
                let pickupPointCircles = [];
                let routeStartMarker = null;
                let routeEndMarker = null;
                let routePolyline = null;
                let busMarkerAnimationFrameId = null;
                let busMarkerLastPosition = null;
                let busMarkerLiveSnapshotCount = 0;
                let busMarkerLastAcceptedLocationTimestampMs = null;
                let latestLocationTimestampMs = null;
                let liveMapUserMoved = false;
                let waitingStatePollInFlight = false;
                let studentActionSubmitInFlight = false;
                let studentActionFeedbackTimeoutId = null;
                let waitingCountdownTimerId = null;
                let waitingServerOffsetMs = 0;
                let activeConversationRequestId = null;
                let authoritativeHasActiveTrip = @json((bool) $selectedBusHasActiveTrip);
                let requiresNewActiveLocation = !authoritativeHasActiveTrip;

                const BUS_MARKER_ANIMATION_MS = 4500;
                const LOCATION_FRESH_MS = 20000;
                const LOCATION_DELAYED_MS = 60000;
                const LOCATION_VERY_STALE_MS = 5 * 60 * 1000;

                function clearLiveTripPresentation() {
                    lastKnownBusData = null;
                    latestLocationTimestampMs = null;
                    busMarkerLastPosition = null;
                    busMarkerLiveSnapshotCount = 0;
                    requiresNewActiveLocation = true;

                    if (busMarkerAnimationFrameId !== null) {
                        cancelAnimationFrame(busMarkerAnimationFrameId);
                        busMarkerAnimationFrameId = null;
                    }

                    if (busMarker) {
                        busMarker.setMap(null);
                    }

                    liveTripStatus.textContent = 'No active trip';
                    liveLatitude.textContent = '—';
                    liveLongitude.textContent = '—';
                    liveSpeed.textContent = '—';
                    document.getElementById('destinationEtaLabel').textContent = 'Waiting for active trip...';
                    document.getElementById('destinationDistanceLabel').textContent = '—';
                    document.getElementById('pickupEtaLabel').textContent = '—';
                    document.getElementById('pickupDistanceLabel').textContent = '—';
                    document.getElementById('destinationEtaStatus').innerHTML = '';
                    document.getElementById('pickupEtaStatus').innerHTML = '';
                    setTodayEta('—');
                }

                function setAuthoritativeActiveTrip(hasActiveTrip) {
                    const nextValue = hasActiveTrip === true;
                    const changed = authoritativeHasActiveTrip !== nextValue;
                    authoritativeHasActiveTrip = nextValue;

                    if (studentRoutePreviewNotice) {
                        studentRoutePreviewNotice.classList.toggle('d-none', nextValue);
                    }

                    if (!nextValue) {
                        clearLiveTripPresentation();
                    } else if (changed) {
                        lastKnownBusData = null;
                        latestLocationTimestampMs = null;
                        liveTripStatus.textContent = 'Active — waiting for current location';
                        document.getElementById('destinationEtaLabel').textContent = 'Waiting for current Bus location...';
                        document.getElementById('destinationDistanceLabel').textContent = '—';
                        document.getElementById('pickupEtaLabel').textContent = '—';
                        document.getElementById('pickupDistanceLabel').textContent = '—';
                        document.getElementById('destinationEtaStatus').innerHTML = '';
                        document.getElementById('pickupEtaStatus').innerHTML = '';
                        setTodayEta('—');
                    }
                }

                function refreshLocationFreshness() {
                    if (latestLocationTimestampMs === null) {
                        return;
                    }

                    const ageMs = Math.max(0, Date.now() - latestLocationTimestampMs);
                    let alertClass = null;
                    let message = '';
                    let markerOpacity = 1;

                    if (ageMs > LOCATION_VERY_STALE_MS) {
                        alertClass = 'danger';
                        message = 'Very stale — no location update for more than 5 minutes. Showing the last known location.';
                        markerOpacity = 0.45;
                    } else if (ageMs > LOCATION_DELAYED_MS) {
                        alertClass = 'warning';
                        message = 'Last known location — no update for more than 1 minute.';
                        markerOpacity = 0.55;
                    } else if (ageMs > LOCATION_FRESH_MS) {
                        alertClass = 'info';
                        message = 'Updating slowly — the last location is 20–60 seconds old.';
                        markerOpacity = 0.75;
                    }

                    liveReadStatusMessage.className = alertClass
                        ? `alert alert-${alertClass} mt-3 mb-0`
                        : 'd-none';
                    liveReadStatusMessage.textContent = message;
                    if (busMarker) {
                        busMarker.setOpacity(markerOpacity);
                    }
                }

                window.setInterval(refreshLocationFreshness, 5000);
                const BUS_MARKER_TINY_MOVEMENT_METERS = 8;
                const BUS_MARKER_MAX_ANIMATION_METERS = 350;
                const BUS_MARKER_MAX_VISUAL_SPEED_KMH = 70;
                const BUS_MARKER_LOW_SPEED_KMH = 3;
                const BUS_MARKER_EDGE_PADDING_RATIO = 0.15;
                const BUS_MARKER_ROUTE_SNAP_MAX_METERS = 180;
                const BUS_MARKER_ROUTE_INDEX_SLACK = 2;
                const BUS_MARKER_ROUTE_MIN_FOLLOW_METERS = 20;
                const BUS_MARKER_ROUTE_MAX_FOLLOW_METERS = 300;

                function setTodayStatusFromTrip(rawStatus, tripDirection = null, statusContext = null) {
                    if (!todayStatusBadge) {
                        return;
                    }

                    const normalizedStatus = rawStatus ? String(rawStatus).toLowerCase() : null;
                    const normalizedDirection = tripDirection ? String(tripDirection).toLowerCase() : null;
                    const normalizedContext = statusContext ? String(statusContext).trim().toLowerCase() : null;
                    const arrivedLabel = normalizedDirection === 'return' || normalizedContext === 'school'
                        ? 'Arrived at School'
                        : 'Arrived at Pickup';
                    const statusMap = {
                        available: {
                            label: 'Available',
                            className: 'badge bg-success rounded-pill px-3 py-2',
                        },
                        on_the_way: {
                            label: 'On the Way',
                            className: 'badge bg-primary rounded-pill px-3 py-2',
                        },
                        arrived: {
                            label: arrivedLabel,
                            className: 'badge bg-warning text-dark rounded-pill px-3 py-2',
                        },
                        departed: {
                            label: 'Departed',
                            className: 'badge student-status-departed rounded-pill px-3 py-2',
                        },
                        active: {
                            label: 'On the Way',
                            className: 'badge bg-success rounded-pill px-3 py-2',
                        },
                        not_started: {
                            label: 'Available',
                            className: 'badge bg-success rounded-pill px-3 py-2',
                        },
                        ended: {
                            label: 'Ended',
                            className: 'badge bg-dark rounded-pill px-3 py-2',
                        },
                    };

                    const display = statusMap[normalizedStatus] ?? {
                        label: 'Available',
                        className: 'badge bg-success rounded-pill px-3 py-2',
                    };

                    todayStatusBadge.textContent = display.label;
                    todayStatusBadge.className = display.className;
                }

                function hasDisplayValue(value) {
                    return value !== null && value !== undefined && String(value).trim() !== '' && String(value).trim() !== '—';
                }

                function setStudentNotificationPermissionStatus(message, typeClass = 'text-muted') {
                    if (!studentNotificationPermissionStatus) {
                        return;
                    }

                    studentNotificationPermissionStatus.className = `form-text ${typeClass}`;
                    studentNotificationPermissionStatus.textContent = message;
                }

                function setStudentLocationPermissionStatus(message, typeClass = 'text-muted') {
                    if (!studentLocationPermissionStatus) {
                        return;
                    }

                    studentLocationPermissionStatus.className = `form-text ${typeClass}`;
                    studentLocationPermissionStatus.textContent = message;
                }

                function checkStudentLocationReadiness(force = false) {
                    if (!studentRequestLocationPermission || !navigator.geolocation) {
                        return;
                    }

                    if (!force && studentLocationPermissionState !== 'granted') {
                        return;
                    }

                    const now = Date.now();
                    if (!force && now - lastStudentLocationReadinessCheckAt < 15000) {
                        return;
                    }
                    lastStudentLocationReadinessCheckAt = now;

                    navigator.geolocation.getCurrentPosition(
                        function () {
                            studentLocationPermissionState = 'granted';
                            setStudentSetupButtonState(studentRequestLocationPermission, 'ready', 'Location Ready', 'Enable Location');
                            setStudentLocationPermissionStatus('Location permission is enabled and phone location is ready.', 'text-success');
                        },
                        function (error) {
                            const isBlocked = error?.code === 1;
                            if (isBlocked) {
                                studentLocationPermissionState = 'denied';
                            }
                            setStudentSetupButtonState(studentRequestLocationPermission, isBlocked ? 'blocked' : 'action', 'Location Ready', 'Enable Location');
                            setStudentLocationPermissionStatus(
                                isBlocked
                                    ? 'Location is blocked. Enable it in browser site settings before using request actions.'
                                    : 'Phone location could not be confirmed. Turn Location on, then tap Enable Location.',
                                isBlocked ? 'text-danger' : 'text-warning'
                            );
                        },
                        {
                            enableHighAccuracy: false,
                            timeout: 5000,
                            maximumAge: 30000,
                        }
                    );
                }

                function setStudentSetupButtonState(button, state, readyLabel, actionLabel) {
                    if (!button) {
                        return;
                    }

                    button.classList.remove('student-outline-btn', 'btn-success', 'btn-warning', 'btn-danger');
                    button.disabled = state === 'ready';

                    if (state === 'ready') {
                        button.classList.add('btn-success');
                        button.textContent = `✓ ${readyLabel}`;
                        return;
                    }

                    if (state === 'pending') {
                        button.classList.add('btn-warning');
                        button.textContent = 'Finishing Setup...';
                        return;
                    }

                    if (state === 'retry') {
                        button.classList.add('btn-warning');
                        button.textContent = 'Retry Notifications';
                        return;
                    }

                    if (state === 'blocked') {
                        button.classList.add('btn-danger');
                        button.textContent = 'Blocked — Check Settings';
                        return;
                    }

                    button.classList.add('btn-success');
                    button.textContent = actionLabel;
                }

                function refreshStudentNotificationPermissionStatus() {
                    const readiness = window.appNotificationReadiness;

                    if (readiness?.deviceRegistration === 'registered') {
                        setStudentSetupButtonState(studentRequestNotificationPermission, 'ready', 'Notifications Ready', 'Enable Notifications');
                        setStudentNotificationPermissionStatus(readiness.message, 'text-success');
                        return;
                    }

                    if (readiness?.deviceRegistration === 'error') {
                        setStudentSetupButtonState(studentRequestNotificationPermission, 'retry', 'Notifications Ready', 'Enable Notifications');
                        setStudentNotificationPermissionStatus(readiness.message, 'text-warning');
                        return;
                    }

                    if (readiness && ['blocked', 'unsupported'].includes(readiness.deviceRegistration)) {
                        setStudentSetupButtonState(studentRequestNotificationPermission, 'blocked', 'Notifications Ready', 'Enable Notifications');
                        setStudentNotificationPermissionStatus(readiness.message, 'text-danger');
                        return;
                    }

                    if (!('Notification' in window)) {
                        setStudentSetupButtonState(studentRequestNotificationPermission, 'blocked', 'Notifications Ready', 'Enable Notifications');
                        setStudentNotificationPermissionStatus(
                            'Notifications are not supported by this browser.',
                            'text-danger'
                        );
                        return;
                    }

                    if (Notification.permission === 'granted') {
                        setStudentSetupButtonState(studentRequestNotificationPermission, 'pending', 'Notifications Ready', 'Enable Notifications');
                        setStudentNotificationPermissionStatus(
                            readiness?.message || 'Permission allowed. Registering this browser for alerts...',
                            'text-muted'
                        );
                        return;
                    }

                    if (Notification.permission === 'denied') {
                        setStudentSetupButtonState(studentRequestNotificationPermission, 'blocked', 'Notifications Ready', 'Enable Notifications');
                        setStudentNotificationPermissionStatus(
                            'Notifications are blocked. Enable them in browser site settings.',
                            'text-danger'
                        );
                        return;
                    }

                    setStudentSetupButtonState(studentRequestNotificationPermission, 'action', 'Notifications Ready', 'Enable Notifications');
                    setStudentNotificationPermissionStatus(
                        'Tap Enable Notifications to receive driver responses.',
                        'text-muted'
                    );
                }

                function recheckStudentNotificationReadiness() {
                    const now = Date.now();
                    if (now - lastStudentNotificationReadinessCheckAt < 3000) {
                        return;
                    }
                    lastStudentNotificationReadinessCheckAt = now;

                    refreshStudentNotificationPermissionStatus();

                    if (
                        'Notification' in window &&
                        Notification.permission === 'granted' &&
                        window.appNotificationReadiness?.deviceRegistration !== 'registered' &&
                        typeof window.retryAppNotificationRegistration === 'function'
                    ) {
                        window.retryAppNotificationRegistration()
                            .then(refreshStudentNotificationPermissionStatus)
                            .catch(refreshStudentNotificationPermissionStatus);
                    }
                }

                function getSummaryFallback(element, initialValue) {
                    const currentValue = element?.textContent?.trim();
                    return hasDisplayValue(currentValue) ? currentValue : initialValue;
                }

                function setTodayEta(value) {
                    if (todayEtaSummary) {
                        todayEtaSummary.textContent = hasDisplayValue(value)
                            ? value
                            : getSummaryFallback(todayEtaSummary, initialTodayEtaSummary);
                    }
                }

                function setDriverNameSummary(value) {
                    if (driverNameSummary) {
                        driverNameSummary.textContent = hasDisplayValue(value)
                            ? value
                            : getSummaryFallback(driverNameSummary, initialDriverNameSummary);
                    }
                }

                function setSelectedPickupPointLabel(value) {
                    if (selectedPickupPointLabel) {
                        selectedPickupPointLabel.textContent = hasDisplayValue(value)
                            ? value
                            : 'No pickup selected yet';
                    }
                }

                function getDismissStorageKey() {
                    return studentId ? `dismissed_student_notice_key_${studentId}` : null;
                }

                function hideDismissButton() {
                    if (dismissUnifiedCannotWaitNotice) {
                        dismissUnifiedCannotWaitNotice.style.display = 'none';
                    }

                    if (studentRequestStatusAlert) {
                        studentRequestStatusAlert.dataset.noticeKey = '';
                    }
                }

                function showDismissButton(noticeKey) {
                    if (dismissUnifiedCannotWaitNotice) {
                        dismissUnifiedCannotWaitNotice.style.display = '';
                    }

                    if (studentRequestStatusAlert) {
                        studentRequestStatusAlert.dataset.noticeKey = noticeKey ?? '';
                    }
                }

                function setUnifiedCardNeutral() {
                    if (!studentRequestStatusAlert) {
                        return;
                    }

                    studentRequestStatusAlert.className = 'student-soft-panel p-3 mb-3 position-relative pe-5';
                    studentRequestStatusMain.innerHTML = '<strong>Live Update:</strong> No recent driver response yet.';
                    studentRequestStatusBus.innerHTML = '<strong>Bus:</strong> &mdash;';
                    studentRequestStatusPickupPoint.innerHTML = '<strong>Pickup Point:</strong> &mdash;';
                    studentRequestStatusExtra.innerHTML = '<strong>Status:</strong> Waiting for updates.';
                    setSelectedPickupPointLabel(null);
                    hideDismissButton();

                    if (clearCurrentRequestForm) {
                        clearCurrentRequestForm.style.display = 'none';
                    }
                    updateWaitConversation(null);
                }

                function setUnifiedCardActive(activeState) {
                    if (!studentRequestStatusAlert) {
                        return;
                    }

                    studentRequestStatusAlert.className = 'student-soft-panel p-3 mb-3 position-relative pe-5 border border-success-subtle';
                    studentRequestStatusMain.innerHTML = `<strong>Action:</strong> ${activeState.action_label ?? '&mdash;'}`;
                    studentRequestStatusBus.innerHTML = `<strong>Bus:</strong> ${activeState.bus_name ?? '&mdash;'}`;
                    studentRequestStatusPickupPoint.innerHTML = `<strong>Pickup Point:</strong> ${activeState.pickup_point_name ?? '&mdash;'}`;
                    studentRequestStatusExtra.innerHTML = `<strong>Driver Response:</strong> ${activeState.driver_response_label ?? 'No response yet'}`;
                    setSelectedPickupPointLabel(activeState.pickup_point_name ?? null);
                    hideDismissButton();

                    if (clearCurrentRequestForm) {
                        clearCurrentRequestForm.style.display = '';
                    }
                    updateWaitConversation(activeState);
                }

                function renderWaitingCountdown(activeState) {
                    if (waitingCountdownTimerId) clearInterval(waitingCountdownTimerId);
                    waitingCountdownTimerId = null;

                    if (!studentWaitCountdown || !activeState?.expires_at || !activeState?.server_time) {
                        studentWaitCountdown?.classList.add('d-none');
                        return;
                    }

                    waitingServerOffsetMs = Date.parse(activeState.server_time) - Date.now();
                    const expiresAtMs = Date.parse(activeState.expires_at);
                    const render = function () {
                        const remaining = Math.max(0, Math.ceil((expiresAtMs - (Date.now() + waitingServerOffsetMs)) / 1000));
                        const minutes = Math.floor(remaining / 60);
                        const seconds = String(remaining % 60).padStart(2, '0');
                        studentWaitCountdown.textContent = remaining > 0
                            ? `Driver wait time remaining: ${minutes}:${seconds}`
                            : 'Driver wait time has ended.';
                        studentWaitCountdown.classList.remove('d-none');
                        if (remaining === 0 && waitingCountdownTimerId) {
                            clearInterval(waitingCountdownTimerId);
                            waitingCountdownTimerId = null;
                            pollWaitingStateStatus();
                        }
                    };
                    render();
                    waitingCountdownTimerId = setInterval(render, 1000);
                }

                function updateWaitConversation(activeState) {
                    renderWaitingCountdown(activeState);
                    const show = activeState?.action_type === 'wait_request';
                    studentWaitConversation?.classList.toggle('d-none', !show);
                    activeConversationRequestId = show ? activeState.id : null;
                    if (!show) return;
                    const unreadCount = Number(activeState.unread_message_count || 0);
                    studentWaitUnreadBadge.textContent = unreadCount > 0 ? `${unreadCount} unread` : '';
                    studentWaitUnreadBadge.classList.toggle('d-none', unreadCount === 0);
                    loadStudentWaitMessages();
                }

                async function loadStudentWaitMessages() {
                    if (!activeConversationRequestId || !studentWaitMessageHistory) return;
                    try {
                        const response = await fetch(`/student/waiting-states/${activeConversationRequestId}/messages`, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
                        const payload = await response.json();
                        if (!response.ok) throw new Error(payload.message || 'Unable to load messages.');
                        studentWaitMessageHistory.innerHTML = '';
                        if (!payload.messages.length) {
                            const empty = document.createElement('p');
                            empty.className = 'text-muted small mb-0';
                            empty.textContent = 'No messages yet.';
                            studentWaitMessageHistory.appendChild(empty);
                        } else {
                            payload.messages.forEach(function (item) {
                                const row = document.createElement('div');
                                row.className = `mb-2 ${item.is_mine ? 'text-end' : ''}`;
                                const bubble = document.createElement('span');
                                bubble.className = `d-inline-block rounded px-3 py-2 ${item.is_mine ? 'bg-success text-white' : 'bg-light border'}`;
                                bubble.textContent = item.message;
                                row.appendChild(bubble);
                                studentWaitMessageHistory.appendChild(row);
                            });
                        }
                        const writable = payload.request?.is_writable === true;
                        studentWaitConversationState.textContent = writable ? 'Open' : 'Read-only';
                        studentWaitMessageInput.disabled = !writable;
                        studentWaitMessageForm.querySelector('button').disabled = !writable;
                    } catch (error) {
                        studentWaitConversationState.textContent = 'Retrying...';
                    }
                }

                studentWaitMessageForm?.addEventListener('submit', async function (event) {
                    event.preventDefault();
                    if (!activeConversationRequestId || !studentWaitMessageInput.value.trim()) return;
                    const button = studentWaitMessageForm.querySelector('button');
                    button.disabled = true;
                    try {
                        const response = await fetch(`/student/waiting-states/${activeConversationRequestId}/messages`, {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': studentWaitMessageForm.querySelector('[name="_token"]').value },
                            body: JSON.stringify({ message: studentWaitMessageInput.value.trim() }),
                        });
                        const payload = await response.json();
                        if (!response.ok) throw new Error(payload.message || 'Unable to send message.');
                        studentWaitMessageInput.value = '';
                        studentWaitMessageFeedback.textContent = 'Message sent.';
                        studentWaitMessageFeedback.className = 'small mt-2 text-success';
                        await loadStudentWaitMessages();
                    } catch (error) {
                        studentWaitMessageFeedback.textContent = error.message || 'Unable to send message. Please retry.';
                        studentWaitMessageFeedback.className = 'small mt-2 text-danger';
                    } finally {
                        button.disabled = false;
                    }
                });

                function setUnifiedCardCannotWait(closedState) {
                    if (!studentRequestStatusAlert) {
                        return;
                    }

                    const noticeKey = `cannot_wait_${closedState.id}_${closedState.driver_responded_at_timestamp ?? ''}`;
                    const dismissStorageKey = getDismissStorageKey();

                    if (dismissStorageKey && localStorage.getItem(dismissStorageKey) === noticeKey) {
                        setUnifiedCardNeutral();
                        return;
                    }

                    updateWaitConversation(null);

                    studentRequestStatusAlert.className = 'student-soft-panel p-3 mb-3 position-relative pe-5 border border-warning-subtle';
                    studentRequestStatusMain.innerHTML = '<strong>Live Update:</strong> Cannot wait';
                    studentRequestStatusBus.innerHTML = `<strong>Bus:</strong> ${closedState.bus_name ?? '&mdash;'}`;
                    studentRequestStatusPickupPoint.innerHTML = `<strong>Pickup Point:</strong> ${closedState.pickup_point_name ?? '&mdash;'}`;
                    studentRequestStatusExtra.innerHTML = '<strong>Status:</strong> The driver cannot wait, so this request is now closed.';
                    setSelectedPickupPointLabel(null);
                    showDismissButton(noticeKey);

                    if (clearCurrentRequestForm) {
                        clearCurrentRequestForm.style.display = 'none';
                    }
                }

                function setUnifiedCardExpired(closedState) {
                    if (!studentRequestStatusAlert) {
                        return;
                    }

                    const noticeKey = `expired_${closedState.id}_${closedState.completed_at_timestamp ?? ''}`;
                    const dismissStorageKey = getDismissStorageKey();

                    if (dismissStorageKey && localStorage.getItem(dismissStorageKey) === noticeKey) {
                        setUnifiedCardNeutral();
                        return;
                    }

                    updateWaitConversation(null);
                    studentRequestStatusAlert.className = 'student-soft-panel p-3 mb-3 position-relative pe-5 border border-warning-subtle';
                    studentRequestStatusMain.innerHTML = '<strong>Wait time ended</strong>';
                    studentRequestStatusBus.innerHTML = `<strong>Bus:</strong> ${closedState.bus_name ?? '&mdash;'}`;
                    studentRequestStatusPickupPoint.innerHTML = `<strong>Pickup Point:</strong> ${closedState.pickup_point_name ?? '&mdash;'}`;
                    studentRequestStatusExtra.innerHTML = '<strong>Status:</strong> This request is closed. You may send a new Wait Request while the Trip is active.';
                    setSelectedPickupPointLabel(null);
                    showDismissButton(noticeKey);

                    if (clearCurrentRequestForm) {
                        clearCurrentRequestForm.style.display = 'none';
                    }
                }

                function resetStudentActionFeedback() {
                    if (!studentActionFeedbackAlert) {
                        return;
                    }

                    studentActionFeedbackAlert.className = 'alert alert-info d-none mb-3 position-relative pe-5';

                    if (studentActionFeedbackMessage) {
                        studentActionFeedbackMessage.textContent = '';
                    }

                    if (studentActionFeedbackTimeoutId) {
                        clearTimeout(studentActionFeedbackTimeoutId);
                        studentActionFeedbackTimeoutId = null;
                    }
                }

                function showStudentActionFeedback(message, type = 'info', timeout = 0) {
                    if (!studentActionFeedbackAlert) {
                        return;
                    }

                    if (studentActionFeedbackTimeoutId) {
                        clearTimeout(studentActionFeedbackTimeoutId);
                        studentActionFeedbackTimeoutId = null;
                    }

                    studentActionFeedbackAlert.className = `alert alert-${type} mb-3 position-relative pe-5`;

                    if (studentActionFeedbackMessage) {
                        studentActionFeedbackMessage.textContent = message;
                    }

                    if (timeout > 0) {
                        studentActionFeedbackTimeoutId = window.setTimeout(function () {
                            resetStudentActionFeedback();
                        }, timeout);
                    }
                }

                function showManualFallback(form) {
                    resetOtherActionFallbacks(form);

                    const wrapper = form.querySelector('.manual-fallback-wrapper');
                    const select = form.querySelector('.manual-pickup-point-select');

                    if (wrapper) {
                        wrapper.classList.remove('d-none');
                    }

                    if (select) {
                        select.setAttribute('required', 'required');
                    }
                }

                function resetManualFallback(form) {
                    const wrapper = form.querySelector('.manual-fallback-wrapper');
                    const select = form.querySelector('.manual-pickup-point-select');
                    const hiddenPickupPointInput = form.querySelector('.manual-pickup-point-hidden-input');

                    if (wrapper) {
                        wrapper.classList.add('d-none');
                    }

                    if (select) {
                        select.removeAttribute('required');
                        select.value = '';
                    }

                    if (hiddenPickupPointInput) {
                        hiddenPickupPointInput.value = '';
                    }
                }

                function resetOtherActionFallbacks(activeForm) {
                    studentActionForms.forEach(function (form) {
                        if (form !== activeForm) {
                            resetManualFallback(form);
                        }
                    });
                }

                function setStudentActionSubmittingState(activeForm, isSubmitting) {
                    studentActionForms.forEach(function (form) {
                        const submitButton = form.querySelector('.action-submit-button');

                        if (!submitButton) {
                            return;
                        }

                        if (!submitButton.dataset.originalHtml) {
                            submitButton.dataset.originalHtml = submitButton.innerHTML;
                        }

                        submitButton.disabled = isSubmitting || submitButton.dataset.actionLocked === 'true';
                        submitButton.innerHTML = isSubmitting && form === activeForm
                            ? 'Submitting...'
                            : submitButton.dataset.originalHtml;
                    });
                }

                function setWaitingActionsAvailability(canSubmit, message = null) {
                    if (studentWaitingActionPanels) {
                        studentWaitingActionPanels.classList.toggle('d-none', !canSubmit);
                    }

                    if (studentWaitingActionsBlockedNotice) {
                        studentWaitingActionsBlockedNotice.classList.toggle('d-none', canSubmit);
                        if (!canSubmit && message) {
                            studentWaitingActionsBlockedNotice.textContent = message;
                        }
                    }

                    studentActionForms.forEach(function (form) {
                        const submitButton = form.querySelector('.action-submit-button');
                        if (submitButton) {
                            submitButton.disabled = !canSubmit
                                || submitButton.dataset.actionLocked === 'true';
                        }
                    });
                }

                function syncStudentActionLocks(activeState) {
                    const activeRequestNotice = document.getElementById('studentActiveRequestNotice');
                    let noticeMessage = '';

                    studentActionForms.forEach(function (form) {
                        const submitButton = form.querySelector('.action-submit-button');
                        const actionType = form.querySelector('input[name="action_type"]')?.value;
                        const formBusId = form.querySelector('input[name="bus_id"]')?.value;
                        const activeBusId = activeState?.bus_id == null
                            ? null
                            : String(activeState.bus_id);
                        const usesAnotherBus = activeBusId !== null
                            && String(formBusId) !== activeBusId;
                        const locked = activeState != null && (
                            usesAnotherBus
                            || actionType === 'wait_request'
                            || activeState.action_type === 'im_here'
                        );

                        if (submitButton) {
                            submitButton.dataset.actionLocked = locked ? 'true' : 'false';
                            submitButton.disabled = locked;
                        }

                        if (activeState != null && noticeMessage === '') {
                            noticeMessage = usesAnotherBus
                                ? `You already have an active request for ${activeState.bus_name || 'another Bus'}. Ride actions are disabled for this Bus.`
                                : (activeState.action_type === 'im_here'
                                    ? 'You already marked that you are at the pickup point.'
                                    : 'Your active Wait Request stays with this Bus. You may mark I\'m Here when you arrive.');
                        }
                    });

                    if (activeRequestNotice) {
                        activeRequestNotice.classList.toggle('d-none', activeState == null);
                        if (noticeMessage !== '') {
                            activeRequestNotice.textContent = noticeMessage;
                        }
                    }
                }

                async function submitStudentActionForm(form) {
                    try {
                        const response = await fetch(form.action, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: new FormData(form),
                        });

                        const payload = await response.json().catch(function () {
                            return {};
                        });

                        if (!response.ok) {
                            if (payload.waiting_actions_blocked_by_boarding === true) {
                                setWaitingActionsAvailability(false, payload.message ?? null);
                            }

                            if (payload.error_code === 'pickup_point_detection_failed' && payload.manual_fallback_available) {
                                showManualFallback(form);
                                showStudentActionFeedback(payload.message ?? 'Automatic pickup point detection failed. Please use the manual fallback selection.', 'warning');
                                return;
                            }

                            showStudentActionFeedback(payload.message ?? 'Unable to submit the request right now.', 'danger');
                            return;
                        }

                        resetManualFallback(form);

                        if (payload.active_waiting_state) {
                            activeWaitingStateData = payload.active_waiting_state;
                            manualTargetPickupPoint = null;
                            syncStudentActionLocks(payload.active_waiting_state);
                            setUnifiedCardActive(payload.active_waiting_state);
                        }

                        const successMessage = payload.detection_mode === 'manual_fallback'
                            ? `${payload.message} Manual fallback pickup point: ${payload.detected_pickup_point?.name ?? '-'}.`
                            : `${payload.message} Detected pickup point: ${payload.detected_pickup_point?.name ?? '-'}.`;

                        showStudentActionFeedback(successMessage, 'success', 30000);
                    } catch (error) {
                        showStudentActionFeedback('Unable to submit the request right now.', 'danger');
                    } finally {
                        studentActionSubmitInFlight = false;
                        setStudentActionSubmittingState(form, false);
                    }
                }

                if (studentRequestNotificationPermission) {
                    refreshStudentNotificationPermissionStatus();
                    window.addEventListener('app-notification-readiness-changed', refreshStudentNotificationPermissionStatus);

                    studentRequestNotificationPermission.addEventListener('click', function () {
                        setStudentNotificationPermissionStatus('Requesting notification permission...', 'text-muted');

                        if (typeof window.requestAppNotificationPermission === 'function') {
                            window.requestAppNotificationPermission()
                                .then(refreshStudentNotificationPermissionStatus)
                                .catch(function () {
                                    setStudentNotificationPermissionStatus(
                                        'Unable to request notifications. Close phone overlays, then try again.',
                                        'text-danger'
                                    );
                                });
                            return;
                        }

                        if ('Notification' in window) {
                            Notification.requestPermission()
                                .then(refreshStudentNotificationPermissionStatus)
                                .catch(function () {
                                    setStudentNotificationPermissionStatus(
                                        'Unable to request notifications. Close phone overlays, then try again.',
                                        'text-danger'
                                    );
                                });
                        } else {
                            refreshStudentNotificationPermissionStatus();
                        }
                    });
                }

                window.addEventListener('app-notification-permission-ready', refreshStudentNotificationPermissionStatus);
                window.addEventListener('focus', recheckStudentNotificationReadiness);
                document.addEventListener('visibilitychange', function () {
                    if (document.visibilityState === 'visible') {
                        recheckStudentNotificationReadiness();
                    }
                });

                if (studentRequestLocationPermission) {
                    studentRequestLocationPermission.addEventListener('click', function () {
                        if (!navigator.geolocation) {
                            setStudentLocationPermissionStatus(
                                'Geolocation is not supported by this browser.',
                                'text-danger'
                            );
                            return;
                        }

                        setStudentLocationPermissionStatus('Requesting location permission...', 'text-muted');

                        navigator.geolocation.getCurrentPosition(
                            function () {
                                studentLocationPermissionState = 'granted';
                                setStudentLocationPermissionStatus(
                                    'Location permission is enabled for request actions.',
                                    'text-success'
                                );
                                setStudentSetupButtonState(studentRequestLocationPermission, 'ready', 'Location Ready', 'Enable Location');
                            },
                            function (error) {
                                const isBlocked = error?.code === 1;
                                studentLocationPermissionState = isBlocked ? 'denied' : studentLocationPermissionState;
                                setStudentLocationPermissionStatus(
                                    isBlocked
                                        ? 'Location is blocked. Enable it in browser site settings before using request actions.'
                                        : 'Location could not be confirmed. Check that phone location is on, then try again.',
                                    isBlocked ? 'text-danger' : 'text-warning'
                                );
                                setStudentSetupButtonState(studentRequestLocationPermission, isBlocked ? 'blocked' : 'action', 'Location Ready', 'Enable Location');
                            },
                            {
                                enableHighAccuracy: true,
                                timeout: 10000,
                                maximumAge: 0,
                            }
                        );
                    });

                    if (navigator.permissions?.query) {
                        navigator.permissions.query({ name: 'geolocation' }).then(function (permissionStatus) {
                            const refreshLocationSetup = function () {
                                studentLocationPermissionState = permissionStatus.state;
                                if (permissionStatus.state === 'granted') {
                                    setStudentSetupButtonState(studentRequestLocationPermission, 'ready', 'Location Ready', 'Enable Location');
                                    setStudentLocationPermissionStatus('Location permission is enabled for request actions.', 'text-success');
                                } else if (permissionStatus.state === 'denied') {
                                    setStudentSetupButtonState(studentRequestLocationPermission, 'blocked', 'Location Ready', 'Enable Location');
                                    setStudentLocationPermissionStatus('Location is blocked. Enable it in browser site settings.', 'text-danger');
                                } else {
                                    setStudentSetupButtonState(studentRequestLocationPermission, 'action', 'Location Ready', 'Enable Location');
                                }
                            };

                            refreshLocationSetup();
                            permissionStatus.addEventListener?.('change', refreshLocationSetup);
                        }).catch(function () {
                            setStudentSetupButtonState(studentRequestLocationPermission, 'action', 'Location Ready', 'Enable Location');
                        });
                    }

                    window.addEventListener('focus', function () {
                        checkStudentLocationReadiness();
                    });
                    document.addEventListener('visibilitychange', function () {
                        if (document.visibilityState === 'visible') {
                            checkStudentLocationReadiness();
                        }
                    });
                }

                studentActionForms.forEach(function (form) {
                    const manualSelect = form.querySelector('.manual-pickup-point-select');
                    const hiddenPickupPointInput = form.querySelector('.manual-pickup-point-hidden-input');

                    if (manualSelect && hiddenPickupPointInput) {
                        manualSelect.addEventListener('change', function () {
                            hiddenPickupPointInput.value = manualSelect.value;
                        });
                    }

                    form.addEventListener('submit', function (event) {
                        event.preventDefault();

                        if (studentActionSubmitInFlight) {
                            return;
                        }

                        studentActionSubmitInFlight = true;
                        setStudentActionSubmittingState(form, true);
                        resetOtherActionFallbacks(form);

                        if (!navigator.geolocation) {
                            studentActionSubmitInFlight = false;
                            setStudentActionSubmittingState(form, false);
                            showStudentActionFeedback('Geolocation is not supported by your browser.', 'danger');
                            return;
                        }

                        const latitudeInput = form.querySelector('.current-latitude');
                        const longitudeInput = form.querySelector('.current-longitude');
                        const accuracyInput = form.querySelector('.location-accuracy-meters');

                        navigator.geolocation.getCurrentPosition(
                            async function (position) {
                                studentLocationPermissionState = 'granted';
                                setStudentLocationPermissionStatus(
                                    'Location permission is enabled for request actions.',
                                    'text-success'
                                );
                                setStudentSetupButtonState(studentRequestLocationPermission, 'ready', 'Location Ready', 'Enable Location');
                                latitudeInput.value = position.coords.latitude;
                                longitudeInput.value = position.coords.longitude;
                                if (accuracyInput) {
                                    accuracyInput.value = Number.isFinite(position.coords.accuracy) && position.coords.accuracy >= 0
                                        ? position.coords.accuracy
                                        : '';
                                }
                                await submitStudentActionForm(form);
                            },
                            function () {
                                studentActionSubmitInFlight = false;
                                setStudentActionSubmittingState(form, false);
                                setStudentLocationPermissionStatus(
                                    'Location is required before submitting this action.',
                                    'text-danger'
                                );
                                showStudentActionFeedback('Location access is required for this action.', 'danger');
                            },
                            {
                                enableHighAccuracy: true,
                                timeout: 10000,
                                maximumAge: 0,
                            }
                        );
                    });
                });

                if (clearCurrentRequestForm) {
                    let clearRequestConfirmed = false;
                    let clearRequestInFlight = false;

                    if (studentCancelRequestModal) {
                        studentCancelRequestModal.addEventListener('show.bs.modal', function () {
                            document.documentElement.classList.add('student-cancel-modal-open');
                        });
                        studentCancelRequestModal.addEventListener('hidden.bs.modal', function () {
                            document.documentElement.classList.remove('student-cancel-modal-open');
                        });
                    }

                    if (confirmStudentCancelRequest) {
                        confirmStudentCancelRequest.addEventListener('click', function () {
                            clearRequestConfirmed = true;
                            window.bootstrap?.Modal.getOrCreateInstance(studentCancelRequestModal).hide();
                            clearCurrentRequestForm.requestSubmit();
                        });
                    }

                    clearCurrentRequestForm.addEventListener('submit', async function (event) {
                        event.preventDefault();

                        if (clearRequestInFlight) {
                            return;
                        }

                        if (!clearRequestConfirmed && studentCancelRequestModal && window.bootstrap) {
                            window.bootstrap.Modal.getOrCreateInstance(studentCancelRequestModal).show();
                            return;
                        }

                        clearRequestConfirmed = false;
                        clearRequestInFlight = true;

                        const clearButton = clearCurrentRequestForm.querySelector('button[type="submit"]');
                        const originalButtonHtml = clearButton ? clearButton.innerHTML : '';

                        if (clearButton) {
                            clearButton.disabled = true;
                            clearButton.innerHTML = 'Clearing...';
                        }
                        if (confirmStudentCancelRequest) {
                            confirmStudentCancelRequest.disabled = true;
                        }

                        try {
                            const response = await fetch(clearCurrentRequestForm.action, {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                },
                                body: new FormData(clearCurrentRequestForm),
                            });

                            const payload = await response.json().catch(function () {
                                return {};
                            });

                            if (!response.ok) {
                                showStudentActionFeedback(payload.message ?? 'Unable to clear the current request right now.', 'danger');
                                return;
                            }

                            studentActionForms.forEach(function (form) {
                                resetManualFallback(form);
                            });

                            activeWaitingStateData = null;
                            syncStudentActionLocks(null);
                            setUnifiedCardNeutral();
                            showStudentActionFeedback(
                                payload.message ?? 'Your active waiting state was cleared successfully.',
                                'success',
                                30000
                            );
                        } catch (error) {
                            showStudentActionFeedback('Unable to clear the current request right now.', 'danger');
                        } finally {
                            clearRequestInFlight = false;
                            if (clearButton) {
                                clearButton.disabled = false;
                                clearButton.innerHTML = originalButtonHtml;
                            }
                            if (confirmStudentCancelRequest) {
                                confirmStudentCancelRequest.disabled = false;
                            }
                        }
                    });
                }

                async function pollWaitingStateStatus() {
                    if (!waitingStateStatusUrl || waitingStatePollInFlight) {
                        return;
                    }

                    waitingStatePollInFlight = true;

                    try {
                        const response = await fetch(waitingStateStatusUrl, {
                            method: 'GET',
                            headers: {
                                'Accept': 'application/json',
                            },
                            cache: 'no-store',
                        });

                        if (!response.ok) {
                            throw new Error('Unable to fetch waiting state status.');
                        }

                        const payload = await response.json();

                        setAuthoritativeActiveTrip(payload.has_active_trip === true);

                        setWaitingActionsAvailability(
                            payload.can_submit_waiting_actions !== false,
                            payload.waiting_actions_message ?? null
                        );

                        if (payload.active_waiting_state) {
                            activeWaitingStateData = payload.active_waiting_state;
                            syncStudentActionLocks(payload.active_waiting_state);
                            setUnifiedCardActive(payload.active_waiting_state);
                        } else if (payload.latest_closed_cannot_wait_state) {
                            activeWaitingStateData = null;
                            syncStudentActionLocks(null);
                            setUnifiedCardCannotWait(payload.latest_closed_cannot_wait_state);
                        } else if (payload.latest_closed_expired_state) {
                            activeWaitingStateData = null;
                            syncStudentActionLocks(null);
                            setUnifiedCardExpired(payload.latest_closed_expired_state);
                        } else {
                            activeWaitingStateData = null;
                            syncStudentActionLocks(null);
                            setUnifiedCardNeutral();
                        }

                        if (authoritativeHasActiveTrip && typeof google !== 'undefined' && google.maps && lastKnownBusData) {
                            calculateAndDisplayEta(google.maps, lastKnownBusData);
                        }
                    } catch (error) {
                    } finally {
                        waitingStatePollInFlight = false;
                    }
                }

                function calculateAndDisplayEta(googleMaps, busData) {
                    if (!routePolyline || !googleMaps.geometry) {
                        return;
                    }

                    const busPos = new googleMaps.LatLng(busData.current_latitude, busData.current_longitude);
                    const path = routePolyline.getPath();
                    const speedKmh = Number(busData.current_speed_kmh || 0);
                    const calculationSpeed = speedKmh >= 5 ? speedKmh : 22;
                    const isEstimated = speedKmh < 5;

                    let minDistance = Infinity;
                    let busSnapIndex = 0;

                    for (let i = 0; i < path.getLength() - 1; i++) {
                        const p1 = path.getAt(i);
                        const p2 = path.getAt(i + 1);
                        const dist = distToSegment(googleMaps, busPos, p1, p2);
                        if (dist < minDistance) {
                            minDistance = dist;
                            busSnapIndex = i;
                        }
                    }

                    const direction = busData.trip_direction ?? 'outbound';
                    const destinationName = direction === 'return' ? 'Barangay Hall' : 'School';
                    const destinationSubtitle = direction === 'return' ? 'Automatic to Route Start (Return)' : 'Automatic to Route End (Outbound)';
                    const destTitleEl = document.getElementById('destinationEtaTitle');
                    const destCardSubEl = document.getElementById('destinationEtaSubtitle');

                    if (destTitleEl) destTitleEl.textContent = `Destination ETA (${destinationName})`;
                    if (destCardSubEl) destCardSubEl.textContent = destinationSubtitle;

                    if (minDistance > 200) {
                        document.getElementById('destinationEtaLabel').textContent = 'Bus off route';
                        document.getElementById('destinationDistanceLabel').textContent = 'More than 200 m from saved route';
                        document.getElementById('pickupEtaLabel').textContent = 'ETA unavailable';
                        document.getElementById('pickupDistanceLabel').textContent = 'More than 200 m from saved route';
                        setTodayEta('Bus off route');
                        const statusHtml = '<span class="badge bg-danger">Bus off route</span>';
                        document.getElementById('destinationEtaStatus').innerHTML = statusHtml;
                        document.getElementById('pickupEtaStatus').innerHTML = statusHtml;
                        return;
                    }

                    const getDurationSeconds = (targetSnapIndex) => {
                        const dist = calculateRemainingDist(googleMaps, busPos, busSnapIndex, targetSnapIndex, path);
                        let seconds = 0;
                        let usedLegData = false;
                        const sortedStops = [...pickupPoints].sort((a, b) => (a.stop_order || 0) - (b.stop_order || 0));
                        let totalOfficialMeters = 0;
                        let totalOfficialSeconds = 0;

                        sortedStops.forEach(s => {
                            if (s.distance_from_previous_meters > 0 && s.duration_from_previous_seconds > 0) {
                                totalOfficialMeters += s.distance_from_previous_meters;
                                totalOfficialSeconds += s.duration_from_previous_seconds;
                            }
                        });

                        if (totalOfficialMeters > 0 && totalOfficialSeconds > 0) {
                            const officialSpeedMps = totalOfficialMeters / totalOfficialSeconds;
                            seconds = dist / officialSpeedMps;
                            usedLegData = true;
                        } else {
                            seconds = dist / (calculationSpeed / 3.6);
                        }

                        return { seconds, usedLegData };
                    };

                    const updateStatusBadge = (elementId, result) => {
                        const el = document.getElementById(elementId);
                        if (!el) return;
                        el.innerHTML = result.usedLegData
                            ? '<span class="badge bg-success" style="font-size: 0.7rem;">Using saved route timing</span>'
                            : '<span class="badge bg-secondary" style="font-size: 0.7rem;">Using fallback estimate</span>';
                    };

                    const destinationTargetIndex = direction === 'return' ? 0 : path.getLength() - 1;
                    const destinationDistance = calculateRemainingDist(googleMaps, busPos, busSnapIndex, destinationTargetIndex, path);
                    const destResult = getDurationSeconds(destinationTargetIndex);
                    const etaDestMin = Math.round(destResult.seconds / 60);
                    const destinationEtaText = formatEtaText(etaDestMin, isEstimated);
                    document.getElementById('destinationEtaLabel').textContent = destinationEtaText;
                    document.getElementById('destinationDistanceLabel').textContent = `${(destinationDistance / 1000).toFixed(2)} km to destination`;
                    setTodayEta(destinationEtaText);
                    updateStatusBadge('destinationEtaStatus', destResult);

                    let target = null;
                    if (manualTargetPickupPoint) {
                        target = new googleMaps.LatLng(manualTargetPickupPoint.latitude, manualTargetPickupPoint.longitude);
                    } else if (activeWaitingStateData && activeWaitingStateData.pickup_point_latitude) {
                        target = new googleMaps.LatLng(activeWaitingStateData.pickup_point_latitude, activeWaitingStateData.pickup_point_longitude);
                    }

                    if (target) {
                        const targetSnapIndex = nearestPathIndexWithEndpointSnap(googleMaps, path, target).index;

                        const distToPickup = calculateRemainingDist(googleMaps, busPos, busSnapIndex, targetSnapIndex, path);
                        const pickupResult = getDurationSeconds(targetSnapIndex);
                        const etaPickupMin = Math.round(pickupResult.seconds / 60);
                        const isPreviewTarget = Boolean(manualTargetPickupPoint);
                        const targetName = isPreviewTarget
                            ? manualTargetPickupPoint.name
                            : activeWaitingStateData.pickup_point_name;
                        const targetLabel = isPreviewTarget ? ' (Preview)' : ' (Active Request)';

                        document.getElementById('pickupEtaLabel').textContent = `${targetName} - ${formatEtaText(etaPickupMin, isEstimated)}${targetLabel}`;
                        const pickupDistanceText = `${(distToPickup / 1000).toFixed(2)} km`;
                        document.getElementById('pickupDistanceLabel').textContent = pickupDistanceText;
                        updateStatusBadge('pickupEtaStatus', pickupResult);
                    } else {
                        document.getElementById('pickupEtaLabel').textContent = 'Select marker for ETA';
                        document.getElementById('pickupDistanceLabel').textContent = '—';
                        document.getElementById('pickupEtaStatus').innerHTML = '';
                    }
                }

                function formatEtaText(mins, isEstimated) {
                    const estSuffix = isEstimated ? ' (Estimated)' : '';
                    if (mins < 1) {
                        return `< 1 min${estSuffix}`;
                    }
                    return `${mins} ${mins === 1 ? 'min' : 'mins'}${estSuffix}`;
                }

                function distToSegment(googleMaps, p, v, w) {
                    const l2 = googleMaps.geometry.spherical.computeDistanceBetween(v, w) ** 2;
                    if (l2 === 0) return googleMaps.geometry.spherical.computeDistanceBetween(p, v);
                    return googleMaps.geometry.spherical.computeDistanceBetween(p, getClosestPointOnSegment(googleMaps, p, v, w));
                }

                function getClosestPointOnSegment(googleMaps, p, v, w) {
                    const l2 = Math.pow(googleMaps.geometry.spherical.computeDistanceBetween(v, w), 2);
                    if (l2 === 0) return v;
                    const fraction = Math.max(0, Math.min(1, project(googleMaps, p, v, w)));
                    return googleMaps.geometry.spherical.interpolate(v, w, fraction);
                }

                function project(googleMaps, p, v, w) {
                    const headingVW = googleMaps.geometry.spherical.computeHeading(v, w);
                    const headingVP = googleMaps.geometry.spherical.computeHeading(v, p);
                    const distVP = googleMaps.geometry.spherical.computeDistanceBetween(v, p);
                    const distVW = googleMaps.geometry.spherical.computeDistanceBetween(v, w);
                    const angle = (headingVP - headingVW) * (Math.PI / 180);
                    return (distVP * Math.cos(angle)) / distVW;
                }

                function calculateRemainingDist(googleMaps, currentPos, snapIndex, targetIndex, path) {
                    let total = 0;
                    if (snapIndex === targetIndex) return 0;

                    if (snapIndex < targetIndex) {
                        total += googleMaps.geometry.spherical.computeDistanceBetween(currentPos, path.getAt(snapIndex + 1));
                        for (let i = snapIndex + 1; i < targetIndex; i++) {
                            total += googleMaps.geometry.spherical.computeDistanceBetween(path.getAt(i), path.getAt(i + 1));
                        }
                    } else {
                        total += googleMaps.geometry.spherical.computeDistanceBetween(currentPos, path.getAt(snapIndex));
                        for (let i = snapIndex; i > targetIndex; i--) {
                            total += googleMaps.geometry.spherical.computeDistanceBetween(path.getAt(i), path.getAt(i - 1));
                        }
                    }
                    return total;
                }

                function nearestPathIndexWithEndpointSnap(googleMaps, path, point, endpointSnapMeters = 120) {
                    if (path.getLength() > 1) {
                        const startDistance = googleMaps.geometry.spherical.computeDistanceBetween(point, path.getAt(0));
                        const endDistance = googleMaps.geometry.spherical.computeDistanceBetween(point, path.getAt(path.getLength() - 1));

                        if (startDistance <= endpointSnapMeters) {
                            return { index: 0, distance: startDistance };
                        }

                        if (endDistance <= endpointSnapMeters) {
                            return { index: path.getLength() - 1, distance: endDistance };
                        }
                    }

                    let nearestIndex = 0;
                    let nearestDistance = Infinity;

                    for (let i = 0; i < path.getLength(); i++) {
                        const distance = googleMaps.geometry.spherical.computeDistanceBetween(point, path.getAt(i));
                        if (distance < nearestDistance) {
                            nearestDistance = distance;
                            nearestIndex = i;
                        }
                    }

                    return { index: nearestIndex, distance: nearestDistance };
                }

                function buildMap(googleMaps) {
                    if (!mapContainer) {
                        return;
                    }

                    map = new googleMaps.Map(mapContainer, {
                        center: { lat: 15.0, lng: 120.0 },
                        zoom: 14,
                        mapTypeControl: false,
                        streetViewControl: false,
                        fullscreenControl: true,
                    });

                    map.addListener('dragstart', function () {
                        liveMapUserMoved = true;
                    });

                    pickupPointMarkers = [];
                    pickupPointCircles = [];
                    const bounds = new googleMaps.LatLngBounds();
                    let hasBounds = false;

                    if (routeStartLat !== null && routeStartLng !== null && routeEndLat !== null && routeEndLng !== null) {
                        const startPos = { lat: Number(routeStartLat), lng: Number(routeStartLng) };
                        const endPos = { lat: Number(routeEndLat), lng: Number(routeEndLng) };

                        routeStartMarker = new googleMaps.Marker({
                            position: startPos,
                            map: map,
                            title: 'Route Start',
                            label: { text: 'S', color: 'white', fontWeight: 'bold' },
                            icon: {
                                path: googleMaps.SymbolPath.CIRCLE,
                                fillColor: '#0d6efd',
                                fillOpacity: 1,
                                strokeWeight: 1,
                                strokeColor: '#ffffff',
                                scale: 14,
                            },
                        });

                        routeEndMarker = new googleMaps.Marker({
                            position: endPos,
                            map: map,
                            title: 'Route End',
                            label: { text: 'E', color: 'white', fontWeight: 'bold' },
                            icon: {
                                path: googleMaps.SymbolPath.CIRCLE,
                                fillColor: '#dc3545',
                                fillOpacity: 1,
                                strokeWeight: 1,
                                strokeColor: '#ffffff',
                                scale: 14,
                            },
                        });

                        const routePath =
                            typeof routeEncodedPolyline === 'string' &&
                            routeEncodedPolyline.trim() !== '' &&
                            googleMaps.geometry &&
                            googleMaps.geometry.encoding
                                ? googleMaps.geometry.encoding.decodePath(routeEncodedPolyline)
                                : [startPos, endPos];

                        routePolyline = new googleMaps.Polyline({
                            path: routePath,
                            geodesic: true,
                            strokeColor: '#0d6efd',
                            strokeOpacity: 0.8,
                            strokeWeight: 4,
                            map: map,
                        });

                        routePath.forEach(function (point) {
                            bounds.extend(point);
                        });
                        hasBounds = true;
                    }

                    pickupPoints.forEach(function (pickupPoint) {
                        if (pickupPoint.latitude === null || pickupPoint.longitude === null) {
                            return;
                        }

                        const position = {
                            lat: Number(pickupPoint.latitude),
                            lng: Number(pickupPoint.longitude),
                        };

                        const marker = new googleMaps.Marker({
                            position: position,
                            map: map,
                            title: pickupPoint.name,
                        });

                        const circle = new googleMaps.Circle({
                            strokeColor: '#198754',
                            strokeOpacity: 0.8,
                            strokeWeight: 1,
                            fillColor: '#198754',
                            fillOpacity: 0.10,
                            map: map,
                            center: position,
                            radius: Number(pickupPoint.radius_meters ?? 0),
                        });

                        const infoWindow = new googleMaps.InfoWindow({
                            content: `
                                <div style="min-width:180px;">
                                    <strong>${pickupPoint.name}</strong><br>
                                    Radius: ${pickupPoint.radius_meters ?? '-'} meters
                                </div>
                            `,
                        });

                        marker.addListener('click', function () {
                            infoWindow.open(map, marker);
                            manualTargetPickupPoint = {
                                id: pickupPoint.id,
                                name: pickupPoint.name,
                                latitude: pickupPoint.latitude,
                                longitude: pickupPoint.longitude,
                            };
                            if (lastKnownBusData) {
                                calculateAndDisplayEta(googleMaps, lastKnownBusData);
                            }
                        });

                        pickupPointMarkers.push(marker);
                        pickupPointCircles.push(circle);
                        bounds.extend(position);
                        hasBounds = true;
                    });

                    if (hasBounds) {
                        map.fitBounds(bounds);

                        if (routePolyline === null && pickupPointMarkers.length === 1) {
                            map.setZoom(16);
                        }
                    }
                }

                function updateBusMarker(googleMaps, latitude, longitude, speedKmh = null, tripDirection = 'outbound', locationTimestamp = null) {
                    if (!map) {
                        return;
                    }

                    const position = {
                        lat: Number(latitude),
                        lng: Number(longitude),
                    };

                    if (!Number.isFinite(position.lat) || !Number.isFinite(position.lng)) {
                        return;
                    }

                    const locationTimestampMs = parseBusMarkerLocationTimestampMs(locationTimestamp);

                    const previousAcceptedLocationTimestampMs = busMarkerLastAcceptedLocationTimestampMs;

                    if (
                        locationTimestampMs !== null &&
                        previousAcceptedLocationTimestampMs !== null &&
                        locationTimestampMs < previousAcceptedLocationTimestampMs
                    ) {
                        return;
                    }

                    if (locationTimestampMs !== null) {
                        busMarkerLastAcceptedLocationTimestampMs = locationTimestampMs;
                    }

                    if (!busMarker) {
                        busMarker = new googleMaps.Marker({
                            position: position,
                            map: map,
                            title: 'Live Bus',
                            icon: {
                                url: 'https://maps.google.com/mapfiles/ms/icons/bus.png',
                                scaledSize: new googleMaps.Size(40, 40),
                            },
                        });
                        busMarkerLastPosition = position;
                        busMarkerLiveSnapshotCount = 1;
                        map.panTo(position);
                        return;
                    }

                    busMarker.setMap(map);

                    const previousPosition = busMarkerLastPosition || markerPositionLiteral(busMarker);
                    const distanceMeters = previousPosition
                        ? calculateBusMarkerDistanceMeters(previousPosition, position)
                        : null;
                    const normalizedSpeedKmh = speedKmh === null ? null : Number(speedKmh);
                    const visualSpeedKmh = calculateBusMarkerVisualSpeedKmh(
                        distanceMeters,
                        previousAcceptedLocationTimestampMs,
                        locationTimestampMs
                    );
                    const shouldSnapInitialLiveSnapshot = busMarkerLiveSnapshotCount < 2;
                    busMarkerLiveSnapshotCount += 1;

                    if (
                        distanceMeters !== null &&
                        distanceMeters <= BUS_MARKER_TINY_MOVEMENT_METERS
                    ) {
                        return;
                    }

                    const shouldSnapLargeMovement = distanceMeters !== null &&
                        distanceMeters >= BUS_MARKER_MAX_ANIMATION_METERS;
                    const shouldSnapUnrealisticSpeed = visualSpeedKmh !== null &&
                        visualSpeedKmh > BUS_MARKER_MAX_VISUAL_SPEED_KMH;
                    const shouldSnapBackwardRouteMovement = distanceMeters !== null &&
                        isBusMarkerRouteMovementBackward(previousPosition, position, tripDirection);

                    if (
                        shouldSnapInitialLiveSnapshot ||
                        !previousPosition ||
                        distanceMeters === null ||
                        shouldSnapLargeMovement ||
                        shouldSnapUnrealisticSpeed ||
                        shouldSnapBackwardRouteMovement ||
                        (normalizedSpeedKmh !== null
                            && Number.isFinite(normalizedSpeedKmh)
                            && normalizedSpeedKmh >= 0
                            && normalizedSpeedKmh <= BUS_MARKER_LOW_SPEED_KMH)
                    ) {
                        setBusMarkerPosition(position);
                    } else {
                        const animationDurationMs = calculateBusMarkerAnimationDurationMs(distanceMeters);
                        const canRoadFollow = distanceMeters >= BUS_MARKER_ROUTE_MIN_FOLLOW_METERS
                            && distanceMeters <= BUS_MARKER_ROUTE_MAX_FOLLOW_METERS;
                        const roadFollowPositions = canRoadFollow
                            ? buildBusMarkerRoadFollowPositions(
                                previousPosition,
                                position,
                                tripDirection,
                                distanceMeters
                            )
                            : null;

                        if (roadFollowPositions && roadFollowPositions.length >= 2) {
                            animateBusMarkerPath(roadFollowPositions, position, animationDurationMs);
                        } else {
                            animateBusMarker(previousPosition, position, animationDurationMs);
                        }
                    }

                    if (shouldPanToBusPosition(position)) {
                        map.panTo(position);
                    }
                }

                function markerPositionLiteral(marker) {
                    const markerPosition = marker.getPosition();

                    if (!markerPosition) {
                        return null;
                    }

                    return {
                        lat: markerPosition.lat(),
                        lng: markerPosition.lng(),
                    };
                }

                function setBusMarkerPosition(position) {
                    cancelBusMarkerAnimation();
                    busMarker.setPosition(position);
                    busMarkerLastPosition = position;
                }

                function animateBusMarker(fromPosition, toPosition, durationMs) {
                    cancelBusMarkerAnimation();

                    const startedAt = performance.now();
                    const animationDurationMs = Number.isFinite(durationMs)
                        ? durationMs
                        : BUS_MARKER_ANIMATION_MS;

                    function step(now) {
                        const progress = Math.min((now - startedAt) / animationDurationMs, 1);
                        const easedProgress = progress;
                        const nextPosition = {
                            lat: fromPosition.lat + ((toPosition.lat - fromPosition.lat) * easedProgress),
                            lng: fromPosition.lng + ((toPosition.lng - fromPosition.lng) * easedProgress),
                        };

                        busMarker.setPosition(nextPosition);
                        busMarkerLastPosition = nextPosition;

                        if (progress < 1) {
                            busMarkerAnimationFrameId = window.requestAnimationFrame(step);
                            return;
                        }

                        busMarkerAnimationFrameId = null;
                        busMarker.setPosition(toPosition);
                        busMarkerLastPosition = toPosition;
                    }

                    busMarkerAnimationFrameId = window.requestAnimationFrame(step);
                }

                function animateBusMarkerPath(pathPositions, finalPosition, durationMs) {
                    cancelBusMarkerAnimation();

                    const positions = normalizeBusMarkerPathPositions(pathPositions);

                    if (positions.length < 2) {
                        setBusMarkerPosition(finalPosition);
                        return;
                    }

                    const segmentDistances = [];
                    const cumulativeDistances = [0];
                    let totalDistance = 0;

                    for (let index = 1; index < positions.length; index += 1) {
                        const distance = calculateBusMarkerDistanceMeters(positions[index - 1], positions[index]);
                        segmentDistances.push(distance);
                        totalDistance += distance;
                        cumulativeDistances.push(totalDistance);
                    }

                    if (totalDistance <= 0) {
                        setBusMarkerPosition(finalPosition);
                        return;
                    }

                    const startedAt = performance.now();
                    const animationDurationMs = Number.isFinite(durationMs)
                        ? durationMs
                        : calculateBusMarkerAnimationDurationMs(totalDistance);

                    function step(now) {
                        const progress = Math.min((now - startedAt) / animationDurationMs, 1);
                        const easedProgress = progress;
                        const targetDistance = totalDistance * easedProgress;
                        let segmentIndex = 0;

                        while (
                            segmentIndex < segmentDistances.length - 1 &&
                            cumulativeDistances[segmentIndex + 1] < targetDistance
                        ) {
                            segmentIndex += 1;
                        }

                        const segmentStart = positions[segmentIndex];
                        const segmentEnd = positions[segmentIndex + 1];
                        const segmentDistance = segmentDistances[segmentIndex] || 1;
                        const segmentProgress = Math.min(
                            Math.max((targetDistance - cumulativeDistances[segmentIndex]) / segmentDistance, 0),
                            1
                        );
                        const nextPosition = {
                            lat: segmentStart.lat + ((segmentEnd.lat - segmentStart.lat) * segmentProgress),
                            lng: segmentStart.lng + ((segmentEnd.lng - segmentStart.lng) * segmentProgress),
                        };

                        busMarker.setPosition(nextPosition);
                        busMarkerLastPosition = nextPosition;

                        if (progress < 1) {
                            busMarkerAnimationFrameId = window.requestAnimationFrame(step);
                            return;
                        }

                        busMarkerAnimationFrameId = null;
                        busMarker.setPosition(finalPosition);
                        busMarkerLastPosition = finalPosition;
                    }

                    busMarkerAnimationFrameId = window.requestAnimationFrame(step);
                }

                function calculateBusMarkerAnimationDurationMs(distanceMeters) {
                    return BUS_MARKER_ANIMATION_MS;
                }

                function cancelBusMarkerAnimation() {
                    if (busMarkerAnimationFrameId !== null) {
                        window.cancelAnimationFrame(busMarkerAnimationFrameId);
                        busMarkerAnimationFrameId = null;
                    }
                }

                function calculateBusMarkerDistanceMeters(first, second) {
                    const earthRadiusMeters = 6371000;
                    const firstLat = degreesToRadians(first.lat);
                    const secondLat = degreesToRadians(second.lat);
                    const latDelta = degreesToRadians(second.lat - first.lat);
                    const lngDelta = degreesToRadians(second.lng - first.lng);
                    const angle = (Math.sin(latDelta / 2) * Math.sin(latDelta / 2))
                        + (Math.cos(firstLat) * Math.cos(secondLat)
                            * Math.sin(lngDelta / 2) * Math.sin(lngDelta / 2));

                    return earthRadiusMeters * 2 * Math.atan2(Math.sqrt(angle), Math.sqrt(1 - angle));
                }

                function degreesToRadians(value) {
                    return value * Math.PI / 180;
                }

                function calculateBusMarkerVisualSpeedKmh(distanceMeters, previousTimestampMs, currentTimestampMs) {
                    if (
                        !Number.isFinite(distanceMeters) ||
                        !Number.isFinite(previousTimestampMs) ||
                        !Number.isFinite(currentTimestampMs) ||
                        currentTimestampMs <= previousTimestampMs
                    ) {
                        return null;
                    }

                    const elapsedHours = (currentTimestampMs - previousTimestampMs) / 3600000;

                    if (elapsedHours <= 0) {
                        return null;
                    }

                    return (distanceMeters / 1000) / elapsedHours;
                }

                function parseBusMarkerLocationTimestampMs(timestampValue) {
                    if (timestampValue === null || timestampValue === undefined || timestampValue === '') {
                        return null;
                    }

                    if (typeof timestampValue.toDate === 'function') {
                        const dateValue = timestampValue.toDate();
                        const timeValue = dateValue instanceof Date ? dateValue.getTime() : null;
                        return Number.isFinite(timeValue) ? timeValue : null;
                    }

                    if (timestampValue instanceof Date) {
                        const timeValue = timestampValue.getTime();
                        return Number.isFinite(timeValue) ? timeValue : null;
                    }

                    const secondsValue = timestampValue.seconds ?? timestampValue._seconds ?? null;

                    if (secondsValue !== null && secondsValue !== undefined) {
                        const secondsNumber = Number(secondsValue);
                        const nanosNumber = Number(timestampValue.nanoseconds ?? timestampValue._nanoseconds ?? 0);

                        if (!Number.isFinite(secondsNumber)) {
                            return null;
                        }

                        return Math.floor((secondsNumber * 1000) + (Number.isFinite(nanosNumber) ? nanosNumber / 1000000 : 0));
                    }

                    if (typeof timestampValue === 'number') {
                        if (!Number.isFinite(timestampValue)) {
                            return null;
                        }

                        return timestampValue < 100000000000 ? timestampValue * 1000 : timestampValue;
                    }

                    if (typeof timestampValue === 'string') {
                        const parsedValue = Date.parse(timestampValue);
                        return Number.isFinite(parsedValue) ? parsedValue : null;
                    }

                    return null;
                }

                function shouldAcceptLiveLocationSnapshot(locationTimestamp, lastAcceptedTimestampMs) {
                    if (lastAcceptedTimestampMs === null) {
                        return true;
                    }

                    const incomingTimestampMs = parseBusMarkerLocationTimestampMs(locationTimestamp);

                    return incomingTimestampMs !== null && incomingTimestampMs >= lastAcceptedTimestampMs;
                }

                function isBusMarkerRouteMovementBackward(fromPosition, toPosition, tripDirection) {
                    if (!routePolyline || !fromPosition || !toPosition) {
                        return false;
                    }

                    const path = routePolyline.getPath();

                    if (!path || path.getLength() < 2) {
                        return false;
                    }

                    const fromRoutePoint = findNearestBusMarkerRoutePoint(path, fromPosition);
                    const toRoutePoint = findNearestBusMarkerRoutePoint(path, toPosition);

                    if (
                        !fromRoutePoint ||
                        !toRoutePoint ||
                        fromRoutePoint.distanceMeters > BUS_MARKER_ROUTE_SNAP_MAX_METERS ||
                        toRoutePoint.distanceMeters > BUS_MARKER_ROUTE_SNAP_MAX_METERS
                    ) {
                        return false;
                    }

                    const indexDelta = toRoutePoint.index - fromRoutePoint.index;

                    if (Math.abs(indexDelta) <= BUS_MARKER_ROUTE_INDEX_SLACK) {
                        return false;
                    }

                    const normalizedDirection = tripDirection === 'return' ? 'return' : 'outbound';

                    return (normalizedDirection === 'return' && indexDelta > BUS_MARKER_ROUTE_INDEX_SLACK) ||
                        (normalizedDirection === 'outbound' && indexDelta < -BUS_MARKER_ROUTE_INDEX_SLACK);
                }

                function buildBusMarkerRoadFollowPositions(fromPosition, toPosition, tripDirection, movementDistanceMeters) {
                    if (!routePolyline) {
                        return null;
                    }

                    if (
                        !Number.isFinite(movementDistanceMeters) ||
                        movementDistanceMeters < BUS_MARKER_ROUTE_MIN_FOLLOW_METERS ||
                        movementDistanceMeters > BUS_MARKER_ROUTE_MAX_FOLLOW_METERS
                    ) {
                        return null;
                    }

                    const path = routePolyline.getPath();

                    if (!path || path.getLength() < 2) {
                        return null;
                    }

                    const fromRoutePoint = findNearestBusMarkerRoutePoint(path, fromPosition);
                    const toRoutePoint = findNearestBusMarkerRoutePoint(path, toPosition);

                    if (
                        !fromRoutePoint ||
                        !toRoutePoint ||
                        fromRoutePoint.distanceMeters > BUS_MARKER_ROUTE_SNAP_MAX_METERS ||
                        toRoutePoint.distanceMeters > BUS_MARKER_ROUTE_SNAP_MAX_METERS
                    ) {
                        return null;
                    }

                    const normalizedDirection = tripDirection === 'return' ? 'return' : 'outbound';
                    const indexDelta = toRoutePoint.index - fromRoutePoint.index;
                    const absoluteIndexDelta = Math.abs(indexDelta);

                    if (absoluteIndexDelta <= BUS_MARKER_ROUTE_INDEX_SLACK) {
                        return null;
                    }

                    if (normalizedDirection === 'return' && indexDelta > BUS_MARKER_ROUTE_INDEX_SLACK) {
                        return null;
                    }

                    if (normalizedDirection === 'outbound' && indexDelta < -BUS_MARKER_ROUTE_INDEX_SLACK) {
                        return null;
                    }

                    const positions = [fromPosition];

                    if (normalizedDirection === 'return') {
                        for (let index = fromRoutePoint.index; index >= toRoutePoint.index; index -= 1) {
                            positions.push(busMarkerLatLngToLiteral(path.getAt(index)));
                        }
                    } else {
                        for (let index = fromRoutePoint.index; index <= toRoutePoint.index; index += 1) {
                            positions.push(busMarkerLatLngToLiteral(path.getAt(index)));
                        }
                    }

                    positions.push(toPosition);

                    return normalizeBusMarkerPathPositions(positions);
                }

                function findNearestBusMarkerRoutePoint(path, position) {
                    let nearest = null;

                    for (let index = 0; index < path.getLength(); index += 1) {
                        const routePosition = busMarkerLatLngToLiteral(path.getAt(index));
                        const distanceMeters = calculateBusMarkerDistanceMeters(position, routePosition);

                        if (!nearest || distanceMeters < nearest.distanceMeters) {
                            nearest = {
                                index: index,
                                distanceMeters: distanceMeters,
                            };
                        }
                    }

                    return nearest;
                }

                function busMarkerLatLngToLiteral(latLng) {
                    return {
                        lat: Number(typeof latLng.lat === 'function' ? latLng.lat() : latLng.lat),
                        lng: Number(typeof latLng.lng === 'function' ? latLng.lng() : latLng.lng),
                    };
                }

                function normalizeBusMarkerPathPositions(pathPositions) {
                    const normalizedPositions = [];

                    pathPositions.forEach(function (position) {
                        const normalizedPosition = {
                            lat: Number(position.lat),
                            lng: Number(position.lng),
                        };

                        if (!Number.isFinite(normalizedPosition.lat) || !Number.isFinite(normalizedPosition.lng)) {
                            return;
                        }

                        const previousPosition = normalizedPositions[normalizedPositions.length - 1] || null;

                        if (
                            previousPosition &&
                            calculateBusMarkerDistanceMeters(previousPosition, normalizedPosition) <= 0.5
                        ) {
                            return;
                        }

                        normalizedPositions.push(normalizedPosition);
                    });

                    return normalizedPositions;
                }

                function shouldPanToBusPosition(position) {
                    if (!map || liveMapUserMoved) {
                        return false;
                    }

                    const bounds = map.getBounds();

                    if (!bounds) {
                        return true;
                    }

                    if (!bounds.contains(position)) {
                        return true;
                    }

                    const northEast = bounds.getNorthEast();
                    const southWest = bounds.getSouthWest();
                    const latSpan = northEast.lat() - southWest.lat();
                    const lngSpan = northEast.lng() - southWest.lng();

                    if (latSpan <= 0 || lngSpan <= 0) {
                        return false;
                    }

                    const latRatio = (position.lat - southWest.lat()) / latSpan;
                    const lngRatio = (position.lng - southWest.lng()) / lngSpan;

                    return latRatio <= BUS_MARKER_EDGE_PADDING_RATIO ||
                        latRatio >= (1 - BUS_MARKER_EDGE_PADDING_RATIO) ||
                        lngRatio <= BUS_MARKER_EDGE_PADDING_RATIO ||
                        lngRatio >= (1 - BUS_MARKER_EDGE_PADDING_RATIO);
                }

                if (dismissUnifiedCannotWaitNotice) {
                    dismissUnifiedCannotWaitNotice.addEventListener('click', function () {
                        const noticeKey = studentRequestStatusAlert?.dataset.noticeKey ?? '';
                        const dismissStorageKey = getDismissStorageKey();

                        if (dismissStorageKey && noticeKey) {
                            localStorage.setItem(dismissStorageKey, noticeKey);
                        }

                        setUnifiedCardNeutral();
                    });
                }

                if (dismissStudentActionFeedbackAlert) {
                    dismissStudentActionFeedbackAlert.addEventListener('click', function () {
                        resetStudentActionFeedback();
                    });
                }

                dismissRecentActivityButtons.forEach(function (button) {
                    button.addEventListener('click', function () {
                        button.closest('.student-recent-activity-item')?.classList.add('d-none');
                    });
                });

                pollWaitingStateStatus();
                setInterval(pollWaitingStateStatus, 8000);

                if (!selectedBusId || !studentBarangayId || !liveReadStatusMessage || !mapContainer) {
                    return;
                }

                try {
                    liveReadStatusMessage.className = 'alert alert-info mt-3 mb-0';
                    liveReadStatusMessage.textContent = 'Loading map...';

                    const googleMaps = await loadGoogleMapsApi(googleMapsApiKey);
                    buildMap(googleMaps);

                    liveReadStatusMessage.className = 'alert alert-info mt-3 mb-0';
                    liveReadStatusMessage.textContent = 'Connecting to live tracking...';

                    const response = await fetch(@json(route('firebase.custom-token')), {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': @json(csrf_token()),
                            'Accept': 'application/json',
                        },
                    });

                    if (!response.ok) {
                        throw new Error('Unable to fetch Firebase custom token.');
                    }

                    const payload = await response.json();
                    const firebaseConfig = payload.firebase;
                    const customToken = payload.custom_token;

                    if (
                        !firebaseConfig ||
                        !firebaseConfig.apiKey ||
                        !firebaseConfig.authDomain ||
                        !firebaseConfig.projectId ||
                        !firebaseConfig.appId ||
                        !firebaseConfig.messagingSenderId ||
                        !customToken
                    ) {
                        throw new Error('Firebase web config is incomplete.');
                    }

                    const app = initializeApp(firebaseConfig);
                    const auth = getAuth(app);
                    const db = getFirestore(app);

                    liveReadStatusMessage.className = 'alert alert-info mt-3 mb-0';
                    liveReadStatusMessage.textContent = 'Connecting to live tracking...';

                    await signInWithCustomToken(auth, customToken);

                    liveReadStatusMessage.className = 'alert alert-success mt-3 mb-0 d-none';
                    liveReadStatusMessage.textContent = '';

                    const liveBusDocRef = doc(
                        db,
                        'barangays',
                        String(studentBarangayId),
                        'live_buses',
                        String(selectedBusId)
                    );

                    onSnapshot(liveBusDocRef, function (snapshot) {
                        if (!snapshot.exists()) {
                            liveTripStatus.textContent = 'No live trip data yet';
                            setTodayStatusFromTrip(null);
                            setTodayEta(null);
                            setDriverNameSummary(null);
                            liveLatitude.textContent = '—';
                            liveLongitude.textContent = '—';
                            liveSpeed.textContent = '—';
                            document.getElementById('destinationEtaLabel').textContent = 'Waiting for trip...';
                            document.getElementById('destinationDistanceLabel').textContent = '—';
                            document.getElementById('pickupEtaLabel').textContent = '—';
                            document.getElementById('pickupDistanceLabel').textContent = '—';

                            liveReadStatusMessage.className = 'alert alert-warning mt-3 mb-0';
                            liveReadStatusMessage.textContent = 'No live location is available for the selected Bus yet.';
                            return;
                        }

                        const data = snapshot.data();
                        if (!data) return;

                        const locationTimestamp = data.last_location_at ?? data.last_location_updated_at ?? null;
                        const incomingTimestampMs = parseBusMarkerLocationTimestampMs(locationTimestamp);
                        const snapshotTripStatus = String(data.trip_status ?? '').trim().toLowerCase();

                        if (!shouldAcceptLiveLocationSnapshot(
                            locationTimestamp,
                            busMarkerLastAcceptedLocationTimestampMs
                        )) {
                            return;
                        }

                        if (
                            snapshotTripStatus === 'active' &&
                            requiresNewActiveLocation &&
                            busMarkerLastAcceptedLocationTimestampMs !== null &&
                            (incomingTimestampMs === null || incomingTimestampMs <= busMarkerLastAcceptedLocationTimestampMs)
                        ) {
                            return;
                        }

                        latestLocationTimestampMs = incomingTimestampMs;
                        busMarkerLastAcceptedLocationTimestampMs = latestLocationTimestampMs;

                        if (snapshotTripStatus !== 'active') {
                            if (snapshotTripStatus === 'ended' || snapshotTripStatus === 'available') {
                                setAuthoritativeActiveTrip(false);
                            }
                            return;
                        }

                        setAuthoritativeActiveTrip(true);
                        requiresNewActiveLocation = false;

                        lastKnownBusData = data;
                        liveTripStatus.textContent = data.trip_status ?? '—';
                        setTodayStatusFromTrip(
                            data.operational_status ?? data.trip_status ?? null,
                            data.trip_direction ?? null,
                            data.operational_status_context ?? null
                        );
                        setDriverNameSummary(data.driver_name ?? null);
                        liveLatitude.textContent = data.current_latitude ?? '—';
                        liveLongitude.textContent = data.current_longitude ?? '—';
                        liveSpeed.textContent = data.current_speed_kmh ?? '—';

                        if (
                            data.current_latitude !== null &&
                            data.current_latitude !== undefined &&
                            data.current_longitude !== null &&
                            data.current_longitude !== undefined
                        ) {
                            updateBusMarker(
                                googleMaps,
                                data.current_latitude,
                                data.current_longitude,
                                data.current_speed_kmh,
                                data.trip_direction,
                                locationTimestamp
                            );
                            calculateAndDisplayEta(googleMaps, data);
                        } else {
                            document.getElementById('destinationEtaLabel').textContent = 'Waiting for trip...';
                            document.getElementById('destinationDistanceLabel').textContent = '—';
                            setTodayEta(null);
                        }

                        refreshLocationFreshness();
                    }, function (error) {
                        console.error('Firestore error:', error);
                        liveReadStatusMessage.className = 'alert alert-danger mt-3 mb-0';
                        liveReadStatusMessage.textContent = 'Live tracking failed to connect.';
                    });
                } catch (error) {
                    console.error('Live tracking setup error:', error);
                    liveReadStatusMessage.className = 'alert alert-danger mt-3 mb-0';
                    liveReadStatusMessage.textContent = 'Live tracking is temporarily unavailable. Please try again.';
                }
            });
        </script>
    @endif
    @include('partials.submit-guard')
    @include('partials.toast-notifications')
    @include('partials.fcm-init')
    @include('partials.logout-freshness')
</body>
</html>
