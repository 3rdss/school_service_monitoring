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

        return view('admin.announcements.index', compact('announcements'));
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
}