@extends('layouts.email')

@section('email_title')
New Contact Request Submitted
@endsection

@section('email_body')

<h2 class="email-heading">New Contact Request</h2>
<p>A barangay or office submitted a contact request from the public website.</p>

<hr class="email-divider" />

<table class="info-table" cellpadding="0" cellspacing="0" border="0">
    <tr>
        <td class="info-label">Barangay / Office</td>
        <td class="info-value">{{ $contactRequest->barangay_office_name ?? 'N/A' }}</td>
    </tr>
    <tr>
        <td class="info-label">Contact Person</td>
        <td class="info-value">{{ $contactRequest->contact_person }}</td>
    </tr>
    <tr>
        <td class="info-label">Email</td>
        <td class="info-value">{{ $contactRequest->email ?? 'N/A' }}</td>
    </tr>
    <tr>
        <td class="info-label">Phone</td>
        <td class="info-value">{{ $contactRequest->phone ?? 'N/A' }}</td>
    </tr>
</table>

<hr class="email-divider" />

<p><strong>Message:</strong></p>
<div class="message-block">
    <p>{{ $contactRequest->message }}</p>
</div>

<div class="email-btn-wrap">
    <a href="{{ route('superadmin.contact-requests.index') }}" class="email-btn">Open Admin Inbox</a>
</div>

@endsection
