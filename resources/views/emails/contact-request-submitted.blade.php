<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>New Contact Request</title>
</head>
<body>
    <h2>New Contact Request</h2>

    <p>A barangay or office submitted a contact request from the public website.</p>

    <p><strong>Barangay / Office:</strong> {{ $contactRequest->barangay_office_name ?? 'N/A' }}</p>
    <p><strong>Contact Person:</strong> {{ $contactRequest->contact_person }}</p>
    <p><strong>Email:</strong> {{ $contactRequest->email ?? 'N/A' }}</p>
    <p><strong>Phone:</strong> {{ $contactRequest->phone ?? 'N/A' }}</p>

    <p><strong>Message:</strong></p>
    <p>{{ $contactRequest->message }}</p>

    <p>You can review this request in the Super Admin contact request inbox.</p>
</body>
</html>
