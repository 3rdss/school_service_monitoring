<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Registration Status</title>
</head>
<body>
    <h2>Student Registration Status Update</h2>

    <p>Hello {{ $student->full_name }},</p>

    <p>Your student registration status is now: <strong>{{ strtoupper($statusText) }}</strong></p>

    @if ($statusText === 'rejected')
        <p><strong>Reason:</strong> {{ $student->rejection_reason ?? 'No reason provided.' }}</p>
        <p>Please update your registration and resubmit it for review.</p>
    @elseif ($statusText === 'approved')
        <p>Your registration has been approved. You may now log in and use the available student features.</p>
    @endif

    <p>Thank you.</p>
</body>
</html>