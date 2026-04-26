<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="{{ route('student.dashboard') }}">School Service Monitoring</a>

            <div class="ms-auto d-flex gap-2">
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
            <div class="col-lg-10">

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
                    <div class="card shadow-sm border-0">
                        <div class="card-body p-4">
                            <h1 class="h3 fw-bold mb-3">Student Dashboard</h1>
                            <div class="alert alert-warning mb-0">
                                No student registration record was found for this account.
                            </div>
                        </div>
                    </div>
                @else

                    @if ($student->status === 'pending')
                        <div class="card shadow-sm border-0">
                            <div class="card-body p-4">
                                <h1 class="h3 fw-bold mb-3">Student Dashboard</h1>

                                <p><strong>Full Name:</strong> {{ $student->full_name }}</p>
                                <p><strong>Student ID Number:</strong> {{ $student->student_id_number }}</p>
                                <p><strong>Email:</strong> {{ $student->email }}</p>
                                <p><strong>Contact Number:</strong> {{ $student->contact_number ?? 'N/A' }}</p>
                                <p><strong>Status:</strong> <span class="badge bg-warning text-dark">Pending</span></p>

                                <p class="mb-4"><strong>Student ID File:</strong>
                                    @if ($student->student_id_photo)
                                        <a href="{{ route('files.student-id', $student->id) }}?v={{ urlencode($student->updated_at) }}" target="_blank" class="btn btn-outline-primary btn-sm ms-2">
                                            View Current File
                                        </a>
                                    @else
                                        <span class="text-muted">No file uploaded</span>
                                    @endif
                                </p>

                                <div class="alert alert-warning">
                                    Your registration is currently pending approval. You cannot use student features yet.
                                </div>

                                <a href="{{ route('student.registration.edit') }}" class="btn btn-primary">
                                    Edit Registration
                                </a>
                            </div>
                        </div>
                    @elseif ($student->status === 'rejected')
                        <div class="card shadow-sm border-0">
                            <div class="card-body p-4">
                                <h1 class="h3 fw-bold mb-3">Student Dashboard</h1>

                                <p><strong>Full Name:</strong> {{ $student->full_name }}</p>
                                <p><strong>Student ID Number:</strong> {{ $student->student_id_number }}</p>
                                <p><strong>Email:</strong> {{ $student->email }}</p>
                                <p><strong>Contact Number:</strong> {{ $student->contact_number ?? 'N/A' }}</p>
                                <p><strong>Status:</strong> <span class="badge bg-danger">Rejected</span></p>

                                <p class="mb-4"><strong>Student ID File:</strong>
                                    @if ($student->student_id_photo)
                                        <a href="{{ route('files.student-id', $student->id) }}?v={{ urlencode($student->updated_at) }}" target="_blank" class="btn btn-outline-primary btn-sm ms-2">
                                            View Current File
                                        </a>
                                    @else
                                        <span class="text-muted">No file uploaded</span>
                                    @endif
                                </p>

                                <div class="alert alert-danger">
                                    <strong>Your registration was rejected.</strong><br>
                                    Reason: {{ $student->rejection_reason ?? 'No reason provided.' }}
                                </div>

                                <a href="{{ route('student.registration.edit') }}" class="btn btn-primary">
                                    Edit Registration
                                </a>
                            </div>
                        </div>
                    @elseif ($student->status === 'approved')

                        <div class="card shadow-sm border-0 mb-4">
                            <div class="card-body p-4">
                                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                                    <div>
                                        <h1 class="h3 fw-bold mb-1">Welcome, {{ $student->full_name }}</h1>
                                        <p class="text-muted mb-0">
                                            Student ID: <strong>{{ $student->student_id_number }}</strong>
                                        </p>
                                    </div>

                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <a href="{{ route('student.qr.index') }}" class="btn btn-outline-primary btn-sm">
                                            Open QR Groundwork
                                        </a>
                                        <span class="badge bg-success fs-6 px-3 py-2">Approved</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-4 mb-4">
                            <div class="col-lg-6">
                                <div class="card shadow-sm border-0 h-100">
                                    <div class="card-body p-4">
                                        <h2 class="h5 fw-bold mb-3">Barangay Announcements</h2>

                                        @if ($announcements->isEmpty())
                                            <div class="text-muted">No announcements available right now.</div>
                                        @else
                                            <div class="d-grid gap-3">
                                                @foreach ($announcements as $announcement)
                                                    <div class="border rounded p-3 bg-white">
                                                        <h3 class="h6 fw-bold mb-1">{{ $announcement->title }}</h3>
                                                        <div class="text-muted small mb-2">
                                                            {{ optional($announcement->published_at)->format('M d, Y h:i A') ?? '—' }}
                                                        </div>
                                                        <p class="mb-0">{{ $announcement->message }}</p>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <div class="card shadow-sm border-0 h-100">
                                    <div class="card-body p-4">
                                        <h2 class="h5 fw-bold mb-3">Schedule Visibility</h2>

                                        @if ($visibleSchedules->isEmpty())
                                            <div class="text-muted">No schedules available right now.</div>
                                        @else
                                            <div class="table-responsive">
                                                <table class="table table-bordered align-middle mb-0">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th>Route</th>
                                                            <th>Departure</th>
                                                            <th>Arrival</th>
                                                            <th>Days</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($visibleSchedules as $schedule)
                                                            <tr>
                                                                <td>{{ $schedule->route?->route_name ?? '—' }}</td>
                                                                <td>{{ \Carbon\Carbon::parse($schedule->departure_time)->format('h:i A') }}</td>
                                                                <td>{{ \Carbon\Carbon::parse($schedule->arrival_time)->format('h:i A') }}</td>
                                                                <td>
                                                                    {{ collect([
                                                                        $schedule->monday ? 'Mon' : null,
                                                                        $schedule->tuesday ? 'Tue' : null,
                                                                        $schedule->wednesday ? 'Wed' : null,
                                                                        $schedule->thursday ? 'Thu' : null,
                                                                        $schedule->friday ? 'Fri' : null,
                                                                        $schedule->saturday ? 'Sat' : null,
                                                                        $schedule->sunday ? 'Sun' : null,
                                                                    ])->filter()->implode(', ') ?: '—' }}
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>


                        <div class="card shadow-sm border-0 mb-4" id="studentRequestStatusCardWrapper">
                            <div class="card-body p-4">
                                <h2 class="h5 fw-bold mb-3">Request Status</h2>

                                @php
                                    $initialAlertClass = 'alert alert-secondary mb-3 position-relative pe-5';
                                    $initialMainText = '<strong>Live Update:</strong> No recent driver response yet.';
                                    $initialBusText = '<strong>Bus:</strong> —';
                                    $initialPickupPointText = '<strong>Pickup Point:</strong> —';
                                    $initialExtraText = '<strong>Status:</strong> Waiting for updates.';
                                    $initialDismissVisible = false;
                                    $initialNoticeKey = '';

                                    if ($activeWaitingState) {
                                        $initialAlertClass = 'alert alert-info mb-3 position-relative pe-5';

                                        $initialMainText = '<strong>Action:</strong> ' .
                                            ($activeWaitingState->action_type === 'wait_request'
                                                ? 'Wait Request'
                                                : 'I’m at the Pick-up Point');

                                        $initialBusText = '<strong>Bus:</strong> ' . ($activeWaitingState->bus?->bus_name ?? '—');
                                        $initialPickupPointText = '<strong>Pickup Point:</strong> ' . ($activeWaitingState->pickupPoint?->pickup_point_name ?? '—');

                                        $initialExtraText = '<strong>Driver Response:</strong> ' .
                                            match ($activeWaitingState->driver_response) {
                                                'wait_5_minutes' => 'Wait 5 minutes',
                                                'wait_10_minutes' => 'Wait 10 minutes',
                                                'cannot_wait' => 'Cannot wait',
                                                default => 'No response yet',
                                            };
                                    } elseif ($latestClosedCannotWaitState) {
                                        $initialAlertClass = 'alert alert-warning mb-3 position-relative pe-5';
                                        $initialMainText = '<strong>Live Update:</strong> Cannot wait';
                                        $initialBusText = '<strong>Bus:</strong> ' . ($latestClosedCannotWaitState->bus?->bus_name ?? '—');
                                        $initialPickupPointText = '<strong>Pickup Point:</strong> ' . ($latestClosedCannotWaitState->pickupPoint?->pickup_point_name ?? '—');
                                        $initialExtraText = '<strong>Status:</strong> Your latest wait request was closed automatically by the driver.';
                                        $initialDismissVisible = true;
                                        $initialNoticeKey = 'cannot_wait_' . $latestClosedCannotWaitState->id . '_' . optional($latestClosedCannotWaitState->driver_responded_at)?->timestamp;
                                    }
                                @endphp

                                <div
                                    id="studentRequestStatusAlert"
                                    class="{{ $initialAlertClass }}"
                                    data-notice-key="{{ $initialNoticeKey }}"
                                >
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
                                </div>

                                <form
                                    action="{{ route('student.waiting-states.clear') }}"
                                    method="POST"
                                    id="clearCurrentRequestForm"
                                    style="{{ $activeWaitingState ? '' : 'display: none;' }}"
                                >
                                    @csrf
                                    <button type="submit" class="btn btn-outline-danger">
                                        Clear Current Request
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div class="card shadow-sm border-0 mb-4">
                            <div class="card-body p-4">
                                <h2 class="h5 fw-bold mb-3">Choose a Bus</h2>

                                <form method="GET" action="{{ route('student.dashboard') }}" id="busSelectionForm">
                                    <div class="mb-0">
                                        <label for="bus_id" class="form-label">Available Buses</label>
                                        <select
                                            name="bus_id"
                                            id="bus_id"
                                            class="form-select"
                                            onchange="document.getElementById('busSelectionForm').submit();"
                                        >
                                            <option value="">Select Bus</option>
                                            @foreach ($availableBuses as $bus)
                                                <option value="{{ $bus->id }}" {{ request('bus_id') == $bus->id ? 'selected' : '' }}>
                                                    {{ $bus->bus_name }}
                                                    @if($bus->route)
                                                        — Route: {{ $bus->route->route_name }}
                                                    @endif
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </form>
                            </div>
                        </div>

                        @if ($selectedBus && $selectedBusHasRoute)
                            <div class="card border-0 bg-light mb-4">
                                <div class="card-body">
                                    <h3 class="h6 fw-bold mb-3">Live Bus Read Groundwork</h3>

                                    <div class="row g-3">
                                        <div class="col-md-3">
                                            <div class="border rounded p-3 bg-white h-100">
                                                <div class="text-muted small">Trip Status</div>
                                                <div class="fw-semibold" id="liveTripStatus">Waiting for live data...</div>
                                            </div>
                                        </div>

                                        <div class="col-md-3">
                                            <div class="border rounded p-3 bg-white h-100">
                                                <div class="text-muted small">Latitude</div>
                                                <div class="fw-semibold" id="liveLatitude">—</div>
                                            </div>
                                        </div>

                                        <div class="col-md-3">
                                            <div class="border rounded p-3 bg-white h-100">
                                                <div class="text-muted small">Longitude</div>
                                                <div class="fw-semibold" id="liveLongitude">—</div>
                                            </div>
                                        </div>

                                        <div class="col-md-3">
                                            <div class="border rounded p-3 bg-white h-100">
                                                <div class="text-muted small">Speed (km/h)</div>
                                                <div class="fw-semibold" id="liveSpeed">—</div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row g-3 mt-3">
                                        <div class="col-md-6">
                                            <div class="border rounded p-3 bg-white h-100" id="destinationEtaCard">
                                                <div class="text-muted small" id="destinationEtaTitle">Destination ETA (School)</div>
                                                <div class="fw-semibold" id="destinationEtaLabel">Waiting for trip...</div>
                                                <div class="text-muted" id="destinationEtaSubtitle" style="font-size: 0.75rem;">Automatic to Route End (Outbound)</div>
                                                <div id="destinationEtaStatus" class="mt-2"></div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="border rounded p-3 bg-white h-100">
                                                <div class="text-muted small">Stop ETA & Distance</div>
                                                <div class="fw-semibold" id="pickupEtaLabel">Select marker for ETA</div>
                                                <div class="text-muted" id="pickupDistanceLabel" style="font-size: 0.75rem;">—</div>
                                                <div id="pickupEtaStatus" class="mt-2"></div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="alert alert-secondary mt-3 mb-0" id="liveReadStatusMessage">
                                        Preparing Firebase read-only live listener...
                                    </div>
                                </div>
                            </div>

                            <div class="card shadow-sm border-0 mb-4">
                                <div class="card-body p-0">
                                    <div id="studentLiveMap" style="height: 420px; width: 100%;"></div>
                                </div>
                            </div>

                            @if ($pickupPoints->isEmpty())
                                <div class="alert alert-warning mb-0">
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

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="card border-success h-100">
                                            <div class="card-body">
                                                <h3 class="h5 fw-bold mb-3">I’m at the Pick-up Point</h3>

                                                <form action="{{ route('student.waiting-states.store') }}" method="POST" class="student-action-form">
                                                    @csrf
                                                    <input type="hidden" name="bus_id" value="{{ $selectedBus->id }}">
                                                    <input type="hidden" name="action_type" value="im_here">
                                                    <input type="hidden" name="current_latitude" class="current-latitude">
                                                    <input type="hidden" name="current_longitude" class="current-longitude">
                                                    <input type="hidden" name="pickup_point_id" class="manual-pickup-point-hidden-input">

                                                    <div class="alert alert-light border mb-3">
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

                                                    <button type="submit" class="btn btn-success w-100 fw-semibold action-submit-button">
                                                        I’m at the Pick-up Point
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="card border-warning h-100">
                                            <div class="card-body">
                                                <h3 class="h5 fw-bold mb-3">Wait for Me</h3>

                                                <form action="{{ route('student.waiting-states.store') }}" method="POST" class="student-action-form">
                                                    @csrf
                                                    <input type="hidden" name="bus_id" value="{{ $selectedBus->id }}">
                                                    <input type="hidden" name="action_type" value="wait_request">
                                                    <input type="hidden" name="current_latitude" class="current-latitude">
                                                    <input type="hidden" name="current_longitude" class="current-longitude">
                                                    <input type="hidden" name="pickup_point_id" class="manual-pickup-point-hidden-input">

                                                    <div class="alert alert-light border mb-3">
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

                                                    <button type="submit" class="btn btn-warning w-100 text-white fw-semibold action-submit-button">
                                                        Wait for Me (5–10 mins)
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif

                        @elseif ($selectedBus && !$selectedBusHasRoute)
                            <div class="alert alert-warning shadow-sm mb-4">
                                The selected bus is available, but it does not yet have an assigned route. Live tracking, map view, and pickup point actions are not available yet for this bus.
                            </div>
                        @endif

                        <div class="row mt-4 g-3 align-items-start">
                            <div class="col-12 col-lg-7">
                                <div class="card shadow-sm border-0 mb-4">
                                    <div class="card-body p-4">
                                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
                                            <h2 class="h5 fw-bold mb-0">Submit Feedback / Report</h2>
                                            <span class="badge bg-light text-dark border">
                                                Max 2 per day
                                            </span>
                                        </div>

                                        <form action="{{ route('student.feedback.store') }}" method="POST">
                                            @csrf

                                            <div class="mb-3">
                                                <label for="feedback_category" class="form-label">Category</label>
                                                <select
                                                    name="category"
                                                    id="feedback_category"
                                                    class="form-select form-select-sm @error('category') is-invalid @enderror"
                                                    required
                                                >
                                                    <option value="">Select Category</option>
                                                    <option value="bus_delay" {{ old('category') === 'bus_delay' ? 'selected' : '' }}>Bus Delay</option>
                                                    <option value="driver_behavior" {{ old('category') === 'driver_behavior' ? 'selected' : '' }}>Driver Behavior</option>
                                                    <option value="safety_concern" {{ old('category') === 'safety_concern' ? 'selected' : '' }}>Safety Concern</option>
                                                    <option value="service_suggestion" {{ old('category') === 'service_suggestion' ? 'selected' : '' }}>Service Suggestion</option>
                                                    <option value="other" {{ old('category') === 'other' ? 'selected' : '' }}>Other</option>
                                                </select>
                                                @error('category')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="mb-3">
                                                <label for="feedback_subject" class="form-label">Subject</label>
                                                <input
                                                    type="text"
                                                    name="subject"
                                                    id="feedback_subject"
                                                    class="form-control form-control-sm @error('subject') is-invalid @enderror"
                                                    value="{{ old('subject') }}"
                                                    maxlength="255"
                                                    placeholder="Short title"
                                                    required
                                                >
                                                @error('subject')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="mb-3">
                                                <label for="feedback_message" class="form-label">Details</label>
                                                <textarea
                                                    name="message"
                                                    id="feedback_message"
                                                    rows="4"
                                                    class="form-control form-control-sm @error('message') is-invalid @enderror"
                                                    maxlength="3000"
                                                    placeholder="Write your feedback or report details here..."
                                                    required
                                                >{{ old('message') }}</textarea>
                                                @error('message')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <button type="submit" class="btn btn-primary btn-sm">
                                                Submit Feedback
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12 col-lg-5">
                                <div class="card shadow-sm border-0 mb-4">
                                    <div class="card-body p-4">
                                        <h3 class="h6 fw-bold mb-3">Latest 2 Submissions</h3>

                                        @if ($recentFeedbackItems->isEmpty())
                                            <div class="text-muted small mb-0">
                                                You have not submitted any feedback yet.
                                            </div>
                                        @else
                                            <div class="d-grid gap-3">
                                                @foreach ($recentFeedbackItems as $feedbackItem)
                                                    <div class="border rounded p-3 bg-white">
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
    </div>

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

                const url = new URL(window.location.href);
                const hasBusId = url.searchParams.has('bus_id');

                if (hasBusId) {
                    url.searchParams.delete('bus_id');
                    window.history.replaceState({}, document.title, url.pathname);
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

                let manualTargetPickupPoint = null;
                let activeWaitingStateData = null;
                let lastKnownBusData = null;

                const studentRequestStatusAlert = document.getElementById('studentRequestStatusAlert');
                const studentRequestStatusMain = document.getElementById('studentRequestStatusMain');
                const studentRequestStatusBus = document.getElementById('studentRequestStatusBus');
                const studentRequestStatusPickupPoint = document.getElementById('studentRequestStatusPickupPoint');
                const studentRequestStatusExtra = document.getElementById('studentRequestStatusExtra');
                const dismissUnifiedCannotWaitNotice = document.getElementById('dismissUnifiedCannotWaitNotice');
                const clearCurrentRequestForm = document.getElementById('clearCurrentRequestForm');
                const studentActionFeedbackAlert = document.getElementById('studentActionFeedbackAlert');
                const studentActionFeedbackMessage = document.getElementById('studentActionFeedbackMessage');
                const dismissStudentActionFeedbackAlert = document.getElementById('dismissStudentActionFeedbackAlert');

                const liveTripStatus = document.getElementById('liveTripStatus');
                const liveLatitude = document.getElementById('liveLatitude');
                const liveLongitude = document.getElementById('liveLongitude');
                const liveSpeed = document.getElementById('liveSpeed');
                const liveReadStatusMessage = document.getElementById('liveReadStatusMessage');
                const mapContainer = document.getElementById('studentLiveMap');
                const waitingStateStatusUrl = @json(route('student.waiting-states.status'));

                let map = null;
                let busMarker = null;
                let pickupPointMarkers = [];
                let pickupPointCircles = [];
                let routeStartMarker = null;
                let routeEndMarker = null;
                let routePolyline = null;
                let waitingStatePollInFlight = false;
                let studentActionFeedbackTimeoutId = null;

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

                    studentRequestStatusAlert.className = 'alert alert-secondary mb-3 position-relative pe-5';
                    studentRequestStatusMain.innerHTML = '<strong>Live Update:</strong> No recent driver response yet.';
                    studentRequestStatusBus.innerHTML = '<strong>Bus:</strong> —';
                    studentRequestStatusPickupPoint.innerHTML = '<strong>Pickup Point:</strong> —';
                    studentRequestStatusExtra.innerHTML = '<strong>Status:</strong> Waiting for updates.';

                    hideDismissButton();

                    if (clearCurrentRequestForm) {
                        clearCurrentRequestForm.style.display = 'none';
                    }
                }

                function setUnifiedCardActive(activeState) {
                    if (!studentRequestStatusAlert) {
                        return;
                    }

                    studentRequestStatusAlert.className = 'alert alert-info mb-3 position-relative pe-5';
                    studentRequestStatusMain.innerHTML = `<strong>Action:</strong> ${activeState.action_label ?? '—'}`;
                    studentRequestStatusBus.innerHTML = `<strong>Bus:</strong> ${activeState.bus_name ?? '—'}`;
                    studentRequestStatusPickupPoint.innerHTML = `<strong>Pickup Point:</strong> ${activeState.pickup_point_name ?? '—'}`;
                    studentRequestStatusExtra.innerHTML = `<strong>Driver Response:</strong> ${activeState.driver_response_label ?? 'No response yet'}`;

                    hideDismissButton();

                    if (clearCurrentRequestForm) {
                        clearCurrentRequestForm.style.display = '';
                    }
                }

                function setUnifiedCardCannotWait(closedState) {
                    if (!studentRequestStatusAlert) {
                        return;
                    }

                    const noticeKey = `cannot_wait_${closedState.id}_${closedState.driver_responded_at_timestamp ?? ''}`;
                    const storageKey = getDismissStorageKey();
                    const dismissedKey = storageKey ? localStorage.getItem(storageKey) : null;
                    
                    if (dismissedKey === noticeKey) {
                        setUnifiedCardNeutral();
                        return;
                    }

                    studentRequestStatusAlert.className = 'alert alert-warning mb-3 position-relative pe-5';
                    studentRequestStatusMain.innerHTML = '<strong>Live Update:</strong> Cannot wait';
                    studentRequestStatusBus.innerHTML = `<strong>Bus:</strong> ${closedState.bus_name ?? '—'}`;
                    studentRequestStatusPickupPoint.innerHTML = `<strong>Pickup Point:</strong> ${closedState.pickup_point_name ?? '—'}`;
                    studentRequestStatusExtra.innerHTML = '<strong>Status:</strong> Your latest wait request was closed automatically by the driver.';

                    showDismissButton(noticeKey);

                    if (clearCurrentRequestForm) {
                        clearCurrentRequestForm.style.display = 'none';
                    }
                }

                if (dismissUnifiedCannotWaitNotice) {
                    dismissUnifiedCannotWaitNotice.addEventListener('click', function () {
                        const storageKey = getDismissStorageKey();
                        const noticeKey = studentRequestStatusAlert?.dataset.noticeKey ?? '';

                        if (storageKey && noticeKey) {
                            localStorage.setItem(storageKey, noticeKey);
                        }

                        setUnifiedCardNeutral();
                    });
                }

                if (dismissStudentActionFeedbackAlert) {
                    dismissStudentActionFeedbackAlert.addEventListener('click', function () {
                        hideStudentActionFeedback();
                    });
                }

                function hideStudentActionFeedback() {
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

                function showStudentActionFeedback(message, type = 'info', autoHideMs = null) {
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

                    if (autoHideMs) {
                        studentActionFeedbackTimeoutId = window.setTimeout(function () {
                            hideStudentActionFeedback();
                        }, autoHideMs);
                    }
                }

                function resetManualFallback(form) {
                    const wrapper = form.querySelector('.manual-fallback-wrapper');
                    const select = form.querySelector('.manual-pickup-point-select');
                    const hiddenInput = form.querySelector('.manual-pickup-point-hidden-input');

                    if (wrapper) {
                        wrapper.classList.add('d-none');
                    }

                    if (select) {
                        select.required = false;
                        select.value = '';
                    }

                    if (hiddenInput) {
                        hiddenInput.value = '';
                    }
                }

                function showManualFallback(form) {
                    const wrapper = form.querySelector('.manual-fallback-wrapper');
                    const select = form.querySelector('.manual-pickup-point-select');

                    if (wrapper) {
                        wrapper.classList.remove('d-none');
                    }

                    if (select) {
                        select.required = true;
                        select.focus();
                    }
                }

                async function submitStudentActionForm(form) {
                    const submitButton = form.querySelector('.action-submit-button');
                    const manualSelect = form.querySelector('.manual-pickup-point-select');
                    const hiddenPickupPointInput = form.querySelector('.manual-pickup-point-hidden-input');
                    const originalButtonHtml = submitButton ? submitButton.innerHTML : '';

                    if (hiddenPickupPointInput) {
                        hiddenPickupPointInput.value = manualSelect && !manualSelect.closest('.manual-fallback-wrapper').classList.contains('d-none')
                            ? manualSelect.value
                            : '';
                    }

                    if (submitButton) {
                        submitButton.disabled = true;
                        submitButton.innerHTML = 'Submitting...';
                    }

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
                            setUnifiedCardActive(payload.active_waiting_state);
                        }

                        const successMessage = payload.detection_mode === 'manual_fallback'
                            ? `${payload.message} Manual fallback pickup point: ${payload.detected_pickup_point?.name ?? '—'}.`
                            : `${payload.message} Detected pickup point: ${payload.detected_pickup_point?.name ?? '—'}.`;

                        showStudentActionFeedback(successMessage, 'success', 30000);
                    } catch (error) {
                        showStudentActionFeedback('Unable to submit the request right now.', 'danger');
                    } finally {
                        if (submitButton) {
                            submitButton.disabled = false;
                            submitButton.innerHTML = originalButtonHtml;
                        }
                    }
                }

                const studentActionForms = document.querySelectorAll('.student-action-form');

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

                        if (!navigator.geolocation) {
                            showStudentActionFeedback('Geolocation is not supported by your browser.', 'danger');
                            return;
                        }

                        const latitudeInput = form.querySelector('.current-latitude');
                        const longitudeInput = form.querySelector('.current-longitude');

                        navigator.geolocation.getCurrentPosition(
                            async function (position) {
                                latitudeInput.value = position.coords.latitude;
                                longitudeInput.value = position.coords.longitude;
                                await submitStudentActionForm(form);
                            },
                            function () {
                                showStudentActionFeedback('Location access is required for this action.', 'danger');
                            },
                            {
                                enableHighAccuracy: true,
                                timeout: 10000,
                                maximumAge: 0
                            }
                        );
                    });
                });

                if (clearCurrentRequestForm) {
                    clearCurrentRequestForm.addEventListener('submit', async function (event) {
                        event.preventDefault();

                        const clearButton = clearCurrentRequestForm.querySelector('button[type="submit"]');
                        const originalButtonHtml = clearButton ? clearButton.innerHTML : '';

                        if (clearButton) {
                            clearButton.disabled = true;
                            clearButton.innerHTML = 'Clearing...';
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

                            setUnifiedCardNeutral();
                            showStudentActionFeedback(
                                payload.message ?? 'Your active waiting state was cleared successfully.',
                                'success',
                                30000
                            );
                        } catch (error) {
                            showStudentActionFeedback('Unable to clear the current request right now.', 'danger');
                        } finally {
                            if (clearButton) {
                                clearButton.disabled = false;
                                clearButton.innerHTML = originalButtonHtml;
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

                        if (payload.active_waiting_state) {
                            activeWaitingStateData = payload.active_waiting_state;
                            setUnifiedCardActive(payload.active_waiting_state);
                        } else if (payload.latest_closed_cannot_wait_state) {
                            activeWaitingStateData = null;
                            setUnifiedCardCannotWait(payload.latest_closed_cannot_wait_state);
                        } else {
                            activeWaitingStateData = null;
                            setUnifiedCardNeutral();
                        }

                        // Update ETA UI if we have bus data
                        if (typeof google !== 'undefined' && google.maps && lastKnownBusData) {
                            calculateAndDisplayEta(google.maps, lastKnownBusData);
                        }
                    } catch (error) {
                    } finally {
                        waitingStatePollInFlight = false;
                    }
                }

                    function calculateAndDisplayEta(googleMaps, busData) {
                        if (!routePolyline || !googleMaps.geometry) return;

                        const busPos = new googleMaps.LatLng(busData.current_latitude, busData.current_longitude);
                        const path = routePolyline.getPath();
                        const speedKmh = Number(busData.current_speed_kmh || 0);
                        const calculationSpeed = speedKmh >= 5 ? speedKmh : 22; // Fallback to 22km/h if stopped
                        const isEstimated = speedKmh < 5;

                        // 1. Off-Route Check (200m)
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

                        // Update Titles irrespective of distance for feedback
                        const direction = busData.trip_direction ?? 'outbound';
                        let destinationName = direction === 'return' ? 'Barangay Hall' : 'School';
                        let destinationSubtitle = direction === 'return' ? 'Automatic to Route Start (Return)' : 'Automatic to Route End (Outbound)';

                        const destTitleEl = document.getElementById('destinationEtaTitle');
                        if (destTitleEl) destTitleEl.textContent = `Destination ETA (${destinationName})`;
                        
                        const destCardSubEl = document.getElementById('destinationEtaSubtitle');
                        if (destCardSubEl) destCardSubEl.textContent = destinationSubtitle;

                        if (minDistance > 200) {
                            document.getElementById('destinationEtaLabel').textContent = 'Bus off route';
                            document.getElementById('pickupEtaLabel').textContent = 'ETA unavailable';
                            document.getElementById('pickupDistanceLabel').textContent = 'Distance > 200m from route';
                            
                            const statusHtml = '<span class="badge bg-danger">Bus off route</span>';
                            document.getElementById('destinationEtaStatus').innerHTML = statusHtml;
                            document.getElementById('pickupEtaStatus').innerHTML = statusHtml;
                            return;
                        }

                        // 2. Helper to get Leg-Based Duration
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
                            if (result.usedLegData) {
                                el.innerHTML = '<span class="badge bg-success" style="font-size: 0.7rem;">Using saved route timing</span>';
                            } else {
                                el.innerHTML = '<span class="badge bg-secondary" style="font-size: 0.7rem;">Using fallback estimate</span>';
                            }
                        };

                        // 3. Destination ETA
                        let destinationTargetIndex = direction === 'return' ? 0 : path.getLength() - 1;
                        const destResult = getDurationSeconds(destinationTargetIndex);
                        const etaDestMin = Math.round(destResult.seconds / 60);
                        document.getElementById('destinationEtaLabel').textContent = formatEtaText(etaDestMin, isEstimated);
                        updateStatusBadge('destinationEtaStatus', destResult);

                        // 4. Pickup Point ETA
                        let target = null;
                        if (activeWaitingStateData && activeWaitingStateData.pickup_point_latitude) {
                            target = new googleMaps.LatLng(activeWaitingStateData.pickup_point_latitude, activeWaitingStateData.pickup_point_longitude);
                        } else if (manualTargetPickupPoint) {
                            target = new googleMaps.LatLng(manualTargetPickupPoint.latitude, manualTargetPickupPoint.longitude);
                        }

                        if (target) {
                            // Find target snap index
                            let targetSnapIndex = 0;
                            let minTargetDist = Infinity;
                            for (let i = 0; i < path.getLength(); i++) {
                                const d = googleMaps.geometry.spherical.computeDistanceBetween(target, path.getAt(i));
                                if (d < minTargetDist) {
                                    minTargetDist = d;
                                    targetSnapIndex = i;
                                }
                            }

                            const distToPickup = calculateRemainingDist(googleMaps, busPos, busSnapIndex, targetSnapIndex, path);
                            const pickupResult = getDurationSeconds(targetSnapIndex);
                            const etaPickupMin = Math.round(pickupResult.seconds / 60);
                            
                            const targetName = activeWaitingStateData && activeWaitingStateData.pickup_point_latitude 
                                ? activeWaitingStateData.pickup_point_name 
                                : manualTargetPickupPoint.name;

                            const activeLabel = activeWaitingStateData && activeWaitingStateData.pickup_point_latitude ? ' (Active Request)' : '';
                            
                            document.getElementById('pickupEtaLabel').textContent = `${targetName} — ${formatEtaText(etaPickupMin, isEstimated)}${activeLabel}`;
                            document.getElementById('pickupDistanceLabel').textContent = `${(distToPickup / 1000).toFixed(2)} km`;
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
                            // Forward distance (Outbound or forward-looking pickup)
                            total += googleMaps.geometry.spherical.computeDistanceBetween(currentPos, path.getAt(snapIndex+1));
                            for (let i = snapIndex + 1; i < targetIndex; i++) {
                                total += googleMaps.geometry.spherical.computeDistanceBetween(path.getAt(i), path.getAt(i+1));
                            }
                        } else {
                            // Backward distance (Return or backward-looking pickup)
                            total += googleMaps.geometry.spherical.computeDistanceBetween(currentPos, path.getAt(snapIndex));
                            for (let i = snapIndex; i > targetIndex; i--) {
                                total += googleMaps.geometry.spherical.computeDistanceBetween(path.getAt(i), path.getAt(i-1));
                            }
                        }
                        return total;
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

                    pickupPointMarkers = [];
                    pickupPointCircles = [];
                    const bounds = new googleMaps.LatLngBounds();
                    let hasBounds = false;

                    // 1. Render Route Line and Start/End Markers
                    if (
                        routeStartLat !== null &&
                        routeStartLng !== null &&
                        routeEndLat !== null &&
                        routeEndLng !== null
                    ) {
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
                                scale: 14
                            }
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
                                scale: 14
                            }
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
                            map: map
                        });

                        routePath.forEach(function (point) {
                            bounds.extend(point);
                        });
                        hasBounds = true;
                    }

                    // 2. Render Pickup Points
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
                                    Radius: ${pickupPoint.radius_meters ?? '—'} meters
                                </div>
                            `,
                        });

                        marker.addListener('click', function () {
                            infoWindow.open(map, marker);
                            manualTargetPickupPoint = {
                                id: pickupPoint.id,
                                name: pickupPoint.name,
                                latitude: pickupPoint.latitude,
                                longitude: pickupPoint.longitude
                            };
                            // Trigger immediate update if possible
                            if (lastKnownBusData) {
                                calculateAndDisplayEta(googleMaps, lastKnownBusData);
                            }
                        });

                        pickupPointMarkers.push(marker);
                        pickupPointCircles.push(circle);

                        bounds.extend(position);
                        hasBounds = true;
                    });

                    // 3. Finalize Map Bounds
                    if (hasBounds) {
                        map.fitBounds(bounds);

                        // If there is no route polyline and only 1 pickup point, clamp the zoom
                      if (routePolyline === null && pickupPointMarkers.length === 1) {
                            map.setZoom(16);
                        }
                    }
                }

                function updateBusMarker(googleMaps, latitude, longitude) {
                    if (!map) {
                        return;
                    }

                    const position = {
                        lat: Number(latitude),
                        lng: Number(longitude),
                    };

                    if (!busMarker) {
                        busMarker = new googleMaps.Marker({
                            position: position,
                            map: map,
                            title: 'Live Bus',
                            icon: {
                                url: 'https://maps.google.com/mapfiles/ms/icons/bus.png',
                                scaledSize: new googleMaps.Size(40, 40)
                            }
                        });
                    } else {
                        busMarker.setPosition(position);
                    }

                    map.panTo(position);
                }

                pollWaitingStateStatus();
                setInterval(pollWaitingStateStatus, 8000);

                if (!selectedBusId || !studentBarangayId || !liveReadStatusMessage || !mapContainer) {
                    return;
                }

                try {
                    liveReadStatusMessage.className = 'alert alert-info mt-3 mb-0';
                    liveReadStatusMessage.textContent = 'Loading Google Maps...';

                    const googleMaps = await loadGoogleMapsApi(googleMapsApiKey);
                    buildMap(googleMaps);

                    liveReadStatusMessage.className = 'alert alert-info mt-3 mb-0';
                    liveReadStatusMessage.textContent = 'Requesting Firebase custom token...';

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
                    liveReadStatusMessage.textContent = 'Signing in to Firebase for read-only live tracking...';

                    await signInWithCustomToken(auth, customToken);

                    liveReadStatusMessage.className = 'alert alert-success mt-3 mb-0';
                    liveReadStatusMessage.textContent = 'Firebase read-only live listener connected.';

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
                            liveLatitude.textContent = '—';
                            liveLongitude.textContent = '—';
                            liveSpeed.textContent = '—';
                            document.getElementById('destinationEtaLabel').textContent = 'Waiting for trip...';
                            document.getElementById('pickupEtaLabel').textContent = '—';
                            document.getElementById('pickupDistanceLabel').textContent = '—';

                            liveReadStatusMessage.className = 'alert alert-warning mt-3 mb-0';
                            liveReadStatusMessage.textContent = 'No live Firestore bus document found for the selected bus yet.';
                            return;
                        }

                        const data = snapshot.data();
                        if (!data) return;

                        console.log("LIVE DATA:", data);
                        console.log("TRIP DIRECTION:", data.trip_direction);

                        lastKnownBusData = data;

                        liveTripStatus.textContent = data.trip_status ?? '—';
                        liveLatitude.textContent = data.current_latitude ?? '—';
                        liveLongitude.textContent = data.current_longitude ?? '—';
                        liveSpeed.textContent = data.current_speed_kmh ?? '—';

                        if (
                            data.current_latitude !== null &&
                            data.current_latitude !== undefined &&
                            data.current_longitude !== null &&
                            data.current_longitude !== undefined
                        ) {
                            updateBusMarker(googleMaps, data.current_latitude, data.current_longitude);
                            calculateAndDisplayEta(googleMaps, data);
                        } else {
                            document.getElementById('destinationEtaLabel').textContent = 'Waiting for trip...';
                        }

                        liveReadStatusMessage.className = 'alert alert-success mt-3 mb-0';
                        liveReadStatusMessage.textContent = 'Firebase live bus tracking data is updating.';
                    }, function (error) {
                        console.error("Firestore error:", error);
                        liveReadStatusMessage.className = 'alert alert-danger mt-3 mb-0';
                        liveReadStatusMessage.textContent = 'Live tracking failed to connect.';
                    });



                } catch (error) {
                    liveReadStatusMessage.className = 'alert alert-danger mt-3 mb-0';
                    liveReadStatusMessage.textContent = error.message;
                }
            });
        </script>
    @endif
</body>
</html>
