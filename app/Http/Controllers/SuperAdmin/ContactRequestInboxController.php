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
        $contactRequests = ContactRequest::whereNull('archived_at')
            ->latest()
            ->paginate(10);

        $unreadCount = ContactRequest::whereNull('archived_at')
            ->where('status', 'unread')
            ->count();

        return view('superadmin.contact-requests.index', compact(
            'contactRequests',
            'unreadCount'
        ));
    }

    public function archived(): View
    {
        $contactRequests = ContactRequest::whereNotNull('archived_at')
            ->latest('archived_at')
            ->latest()
            ->paginate(10);

        $archivedCount = ContactRequest::whereNotNull('archived_at')->count();
        $activeCount = ContactRequest::whereNull('archived_at')->count();

        return view('superadmin.contact-requests.archived', compact(
            'contactRequests',
            'archivedCount',
            'activeCount'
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

    public function archive(ContactRequest $contactRequest): RedirectResponse
    {
        $contactRequest->update([
            'archived_at' => now(),
        ]);

        return redirect()
            ->route('superadmin.contact-requests.index')
            ->with('success', 'Contact request archived.');
    }

    public function restore(ContactRequest $contactRequest): RedirectResponse
    {
        $contactRequest->update([
            'archived_at' => null,
        ]);

        return redirect()
            ->route('superadmin.contact-requests.archived')
            ->with('success', 'Contact request restored.');
    }

    public function destroy(ContactRequest $contactRequest): RedirectResponse
    {
        if ($contactRequest->archived_at === null) {
            return redirect()
                ->route('superadmin.contact-requests.index')
                ->with('error', 'Archive the contact request before deleting it permanently.');
        }

        $contactRequest->delete();

        return redirect()
            ->route('superadmin.contact-requests.archived')
            ->with('success', 'Archived contact request permanently deleted.');
    }
}
