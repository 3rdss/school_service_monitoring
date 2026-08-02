<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\ParentModel;
use App\Models\Student;
use App\Services\NotificationEventService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class AnnouncementManagementController extends Controller
{
    public function __construct(
        private NotificationEventService $notificationEventService
    ) {
    }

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

        $announcement = Announcement::create([
            'barangay_id' => $admin->barangay_id,
            'created_by' => $admin->id,
            'title' => $validated['title'],
            'message' => $validated['message'],
            'is_active' => true,
            'published_at' => now(),
        ]);

        $this->notifyStudentsAndParentsOfAnnouncement($announcement);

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
            ->with('success', 'Announcement archived successfully.');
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

    private function notifyStudentsAndParentsOfAnnouncement(Announcement $announcement): void
    {
        try {
            $students = Student::with('user')
                ->where('barangay_id', $announcement->barangay_id)
                ->where('status', 'approved')
                ->where('is_approved', true)
                ->whereNotNull('user_id')
                ->get();

            foreach ($students as $student) {
                $user = $student->user;

                if ($user === null || $user->role !== 'student' || !$user->is_active) {
                    continue;
                }

                $this->notificationEventService->sendOnce(
                    barangayId: $announcement->barangay_id,
                    userId: $user->id,
                    type: NotificationEventService::TYPE_ANNOUNCEMENT_ALERT,
                    title: 'New Announcement',
                    body: $this->buildAnnouncementNotificationBody($announcement),
                    data: [
                        'type' => NotificationEventService::TYPE_ANNOUNCEMENT_ALERT,
                        'announcement_id' => (string) $announcement->id,
                        'click_action' => '/student/dashboard',
                    ],
                    studentId: $student->id,
                );
            }

            $parents = ParentModel::with('user')
                ->where('barangay_id', $announcement->barangay_id)
                ->where('status', 'approved')
                ->where('is_approved', true)
                ->whereNotNull('user_id')
                ->get()
                ->unique('user_id');

            foreach ($parents as $parent) {
                $user = $parent->user;

                if ($user === null || $user->role !== 'parent' || !$user->is_active) {
                    continue;
                }

                $this->notificationEventService->sendOnce(
                    barangayId: $announcement->barangay_id,
                    userId: $user->id,
                    type: NotificationEventService::TYPE_ANNOUNCEMENT_ALERT,
                    title: 'New Announcement',
                    body: $this->buildAnnouncementNotificationBody($announcement),
                    data: [
                        'type' => NotificationEventService::TYPE_ANNOUNCEMENT_ALERT,
                        'announcement_id' => (string) $announcement->id,
                        'click_action' => '/parent/dashboard',
                    ],
                    parentId: $parent->id,
                );
            }
        } catch (Throwable $exception) {
            Log::warning('Announcement FCM notification failed without blocking announcement posting.', [
                'announcement_id' => $announcement->id,
                'barangay_id' => $announcement->barangay_id,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function buildAnnouncementNotificationBody(Announcement $announcement): string
    {
        return "{$announcement->title}. Refresh your dashboard to view it.";
    }
}
