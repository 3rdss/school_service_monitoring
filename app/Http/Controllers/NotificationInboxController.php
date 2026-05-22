<?php

namespace App\Http\Controllers;

use App\Models\NotificationEvent;
use App\Models\NotificationEventDismissal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationInboxController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $notifications = NotificationEvent::where('user_id', $user->id)
            ->whereDoesntHave('dismissals', function ($query) use ($user): void {
                $query->where('user_id', $user->id);
            })
            ->latest('created_at')
            ->latest('id')
            ->paginate(20);

        return view('notifications.index', compact('notifications'));
    }

    public function dismiss(Request $request, NotificationEvent $notification): RedirectResponse
    {
        $user = $request->user();

        if ((int) $notification->user_id !== (int) $user->id) {
            abort(403, 'You can only remove your own notifications from your inbox.');
        }

        NotificationEventDismissal::updateOrCreate(
            [
                'user_id' => $user->id,
                'notification_event_id' => $notification->id,
            ],
            [
                'dismissed_at' => now(),
            ]
        );

        return redirect()
            ->route('notifications.index')
            ->with('success', 'Notification removed from your inbox.');
    }
}
