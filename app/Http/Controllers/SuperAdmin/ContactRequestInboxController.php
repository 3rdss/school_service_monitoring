<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ContactRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContactRequestInboxController extends Controller
{
    public function index(): View
    {
        $contactRequests = ContactRequest::latest()
            ->paginate(10);

        $unreadCount = ContactRequest::where('status', 'unread')->count();

        return view('superadmin.contact-requests.index', compact(
            'contactRequests',
            'unreadCount'
        ));
    }

    public function markAsRead(ContactRequest $contactRequest): RedirectResponse
    {
        $contactRequest->update([
            'status' => 'read',
        ]);

        return redirect()
            ->route('superadmin.contact-requests.index')
            ->with('success', 'Contact request marked as read.');
    }
}
