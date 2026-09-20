<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\StudentWaitingStateMessage;
use App\Models\Trip;
use App\Services\NotificationEventService;
use App\Services\StudentWaitingStateLifecycleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WaitingStateMessageController extends Controller
{
    public function index(Request $request, StudentWaitingState $studentWaitingState): JsonResponse
    {
        $participant = $this->participant($request, $studentWaitingState);
        $lifecycle = app(StudentWaitingStateLifecycleService::class);
        $lifecycle->reconcileExpiry($studentWaitingState);

        StudentWaitingStateMessage::query()
            ->where('student_waiting_state_id', $studentWaitingState->id)
            ->where('sender_user_id', '!=', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now(), 'updated_at' => now()]);

        $studentWaitingState->refresh();
        $messages = $studentWaitingState->messages()->with('sender:id,name,first_name,middle_name,last_name')->get();

        return response()->json([
            'success' => true,
            'request' => [
                'id' => $studentWaitingState->id,
                'participant_role' => $participant['role'],
                ...$lifecycle->payload($studentWaitingState),
                'is_writable' => $this->conversationIsWritable($studentWaitingState, $participant),
            ],
            'messages' => $messages->map(fn (StudentWaitingStateMessage $message): array => [
                'id' => $message->id,
                'sender_role' => $message->sender_role,
                'sender_name' => $message->sender?->display_name ?? ucfirst($message->sender_role),
                'message' => $message->message,
                'sent_at' => $message->sent_at?->toIso8601String(),
                'read_at' => $message->read_at?->toIso8601String(),
                'is_mine' => $message->sender_user_id === $request->user()->id,
            ])->values(),
            'unread_count' => 0,
        ]);
    }

    public function store(Request $request, StudentWaitingState $studentWaitingState): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
        ]);
        $plainText = trim($validated['message']);

        if ($plainText === '') {
            return response()->json(['message' => 'Please enter a message.'], 422);
        }

        $participant = $this->participant($request, $studentWaitingState);
        $message = DB::transaction(function () use ($request, $studentWaitingState, $participant, $plainText): ?StudentWaitingStateMessage {
            $lockedState = StudentWaitingState::query()->whereKey($studentWaitingState->id)->lockForUpdate()->firstOrFail();
            $lifecycle = app(StudentWaitingStateLifecycleService::class);
            $lifecycle->reconcileExpiry($lockedState);
            $lockedState->refresh();

            if (!$this->conversationIsWritable($lockedState, $participant)) {
                return null;
            }

            return StudentWaitingStateMessage::create([
                'student_waiting_state_id' => $lockedState->id,
                'sender_user_id' => $request->user()->id,
                'sender_role' => $participant['role'],
                'message' => $plainText,
                'sent_at' => now(),
            ]);
        }, 3);

        if (!$message) {
            return response()->json([
                'message' => 'This conversation is closed and is now read-only.',
            ], 409);
        }

        $this->notifyRecipient($studentWaitingState->fresh(), $message, $participant);

        return response()->json([
            'success' => true,
            'message' => 'Message sent.',
            'data' => [
                'id' => $message->id,
                'sender_role' => $message->sender_role,
                'message' => $message->message,
                'sent_at' => $message->sent_at?->toIso8601String(),
                'read_at' => null,
                'is_mine' => true,
            ],
        ], 201);
    }

    private function participant(Request $request, StudentWaitingState $state): array
    {
        $user = $request->user();
        $state->loadMissing(['student', 'driver']);

        if ($user->role === 'student') {
            $student = Student::where('user_id', $user->id)->firstOrFail();
            abort_unless($student->id === $state->student_id && $student->barangay_id === $state->barangay_id, 403);

            return ['role' => 'student', 'student' => $student, 'driver' => null];
        }

        if ($user->role === 'driver') {
            $driver = Driver::where('user_id', $user->id)->firstOrFail();
            abort_unless($state->driver_id !== null && $state->driver_id === $driver->id, 403);

            return ['role' => 'driver', 'student' => null, 'driver' => $driver];
        }

        abort(403, 'Unauthorized action.');
    }

    private function conversationIsWritable(StudentWaitingState $state, array $participant): bool
    {
        if (!$state->is_active || $state->action_type !== 'wait_request') {
            return false;
        }

        $student = $state->student()->with('user')->first();
        if (!$student || !$student->is_approved || $student->status !== 'approved' || !$student->user?->is_active) {
            return false;
        }

        $trip = Trip::query()
            ->whereKey($state->trip_id)
            ->where('barangay_id', $state->barangay_id)
            ->where('bus_id', $state->bus_id)
            ->where('driver_id', $state->driver_id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->first();

        if (!$trip) {
            return false;
        }

        if ($participant['role'] === 'driver') {
            $driver = $participant['driver'];
            return $driver->is_active
                && $driver->barangay_id === $state->barangay_id
                && $driver->id === $state->driver_id
                && $driver->bus_id === $state->bus_id
                && (bool) $driver->user?->is_active;
        }

        return true;
    }

    private function notifyRecipient(StudentWaitingState $state, StudentWaitingStateMessage $message, array $participant): void
    {
        $state->loadMissing(['student.user', 'driver.user']);
        $recipient = $participant['role'] === 'student' ? $state->driver?->user : $state->student?->user;

        if (!$recipient) {
            return;
        }

        try {
            app(NotificationEventService::class)->sendOnce(
                barangayId: (int) $state->barangay_id,
                userId: (int) $recipient->id,
                type: NotificationEventService::TYPE_WAITING_STATE_MESSAGE,
                title: 'New Wait Request Message',
                body: 'You have a new message about an active Wait Request.',
                data: [
                    'waiting_state_id' => (string) $state->id,
                    'message_id' => (string) $message->id,
                    'sender_role' => $message->sender_role,
                    'click_action' => $recipient->role === 'driver' ? '/driver/dashboard' : '/student/dashboard',
                ],
                tripId: $state->trip_id,
                pickupPointId: $state->pickup_point_id,
                studentId: $state->student_id,
            );
        } catch (\Throwable $exception) {
            Log::error('Failed to notify Wait Request message recipient.', [
                'waiting_state_id' => $state->id,
                'message_id' => $message->id,
                'user_id' => $recipient->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
