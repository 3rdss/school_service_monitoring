<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AnnouncementManagementController extends Controller
{
    public function index(): View
    {
        $admin = Auth::user();

        $announcements = Announcement::where('barangay_id', $admin->barangay_id)
            ->latest('published_at')
            ->latest('id')
            ->get();

        $deletedAnnouncements = Announcement::onlyTrashed()
            ->where('barangay_id', $admin->barangay_id)
            ->latest('deleted_at')
            ->latest('id')
            ->get();

        return view('admin.announcements.index', compact('announcements', 'deletedAnnouncements'));
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = Auth::user();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string|max:5000',
        ]);

        Announcement::create([
            'barangay_id' => $admin->barangay_id,
            'created_by' => $admin->id,
            'title' => $validated['title'],
            'message' => $validated['message'],
            'is_active' => true,
            'published_at' => now(),
        ]);

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', 'Announcement posted successfully.');
    }

    public function edit(Announcement $announcement): View
    {
        $admin = Auth::user();

        if ($announcement->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        return view('admin.announcements.edit', compact('announcement'));
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $admin = Auth::user();

        if ($announcement->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string|max:5000',
        ]);

        $announcement->update([
            'title' => $validated['title'],
            'message' => $validated['message'],
        ]);

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', 'Announcement updated successfully.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $admin = Auth::user();

        if ($announcement->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $announcement->delete();

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', 'Announcement deleted successfully.');
    }

    public function restore(int $announcementId): RedirectResponse
    {
        $admin = Auth::user();

        $announcement = Announcement::onlyTrashed()->findOrFail($announcementId);

        if ($announcement->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $announcement->restore();

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', 'Announcement restored successfully.');
    }

    public function forceDelete(int $announcementId): RedirectResponse
    {
        $admin = Auth::user();

        $announcement = Announcement::onlyTrashed()->findOrFail($announcementId);

        if ($announcement->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $announcement->forceDelete();

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', 'Announcement permanently deleted successfully.');
    }
}