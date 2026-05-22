<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NotificationEvent;
use App\Models\NotificationEventDismissal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $notifications = NotificationEvent::where('user_id', $user->id)
            ->whereDoesntHave('dismissals', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->latest('created_at')
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(fn (NotificationEvent $event): array => [
                'id' => $event->id,
                'type' => $event->type,
                'type_label' => str($event->type)->replace('_', ' ')->title()->toString(),
                'title' => $event->title,
                'body' => $event->body,
                'data' => $event->data ?? [],
                'created_at' => optional($event->created_at)?->toIso8601String(),
                'created_at_label' => optional($event->created_at)?->format('M d, Y h:i A'),
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'notifications' => $notifications,
            ],
        ]);
    }

    public function dismiss(Request $request, NotificationEvent $notification): JsonResponse
    {
        $user = $request->user();

        if ((int) $notification->user_id !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'You can only remove your own notifications from your inbox.',
            ], 403);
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

        return response()->json([
            'success' => true,
            'message' => 'Notification removed from your inbox.',
        ]);
    }
}
