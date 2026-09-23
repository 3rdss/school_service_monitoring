<?php

namespace App\Services;

use App\Models\StudentWaitingState;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class StudentWaitingStateLifecycleService
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_WAITING = 'waiting';
    public const STATUS_ARRIVED = 'arrived';
    public const STATUS_CANNOT_WAIT = 'cannot_wait';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_BOARDED = 'boarded';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_TRIP_ENDED = 'trip_ended';
    public const STATUS_ACCOUNT_DEACTIVATED = 'account_deactivated';

    /**
     * Keep the existing waiting-state workflow operational while the additive
     * Step 4 migration is still pending. The draft lifecycle behavior must not
     * write columns that do not exist in the restored pre-Step-4 schema.
     */
    public function isAvailable(): bool
    {
        return Schema::hasColumns('student_waiting_states', [
            'trip_id',
            'driver_id',
            'lifecycle_status',
            'expires_at',
        ]);
    }

    public function reconcileExpiry(StudentWaitingState $state, ?Carbon $serverNow = null): bool
    {
        if (!$this->isAvailable()) {
            return false;
        }

        $serverNow ??= now();

        if (!$state->is_active || !$state->expires_at || $state->expires_at->isFuture()) {
            return false;
        }

        $expiry = $state->expires_at->copy();
        $updated = StudentWaitingState::query()
            ->whereKey($state->id)
            ->where('is_active', true)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $serverNow)
            ->update([
                'is_active' => false,
                'lifecycle_status' => self::STATUS_EXPIRED,
                'completed_at' => $expiry,
                'updated_at' => $serverNow,
            ]);

        if ($updated === 1) {
            $state->refresh();
        }

        return $updated === 1;
    }

    public function reconcileDueForStudent(int $studentId, ?Carbon $serverNow = null): int
    {
        return $this->reconcileDueQuery(
            StudentWaitingState::query()->where('student_id', $studentId),
            $serverNow
        );
    }

    public function reconcileDueForDriver(int $driverId, ?int $tripId = null, ?Carbon $serverNow = null): int
    {
        $query = StudentWaitingState::query()->where('driver_id', $driverId);
        if ($tripId !== null) {
            $query->where('trip_id', $tripId);
        }

        return $this->reconcileDueQuery($query, $serverNow);
    }

    private function reconcileDueQuery($query, ?Carbon $serverNow = null): int
    {
        if (!$this->isAvailable()) {
            return 0;
        }

        $serverNow ??= now();
        $states = $query->where('is_active', true)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $serverNow)
            ->get();

        $expired = 0;
        foreach ($states as $state) {
            $expired += $this->reconcileExpiry($state, $serverNow) ? 1 : 0;
        }

        return $expired;
    }

    public function close(StudentWaitingState $state, string $status, ?Carbon $closedAt = null): bool
    {
        $closedAt ??= now();

        $updateData = [
            'is_active' => false,
            'completed_at' => $closedAt,
            'updated_at' => $closedAt,
        ];

        if ($this->isAvailable()) {
            $updateData['lifecycle_status'] = $status;
        }

        $updated = StudentWaitingState::query()
            ->whereKey($state->id)
            ->where('is_active', true)
            ->update($updateData);

        if ($updated === 1) {
            $state->refresh();
        }

        return $updated === 1;
    }

    public function applyTimedResponse(StudentWaitingState $state, string $response, Carbon $respondedAt): void
    {
        $minutes = match ($response) {
            'wait_5_minutes' => 5,
            'wait_10_minutes' => 10,
            default => null,
        };

        $updateData = [
            'driver_response' => $response,
            'driver_responded_at' => $respondedAt,
            'is_active' => $minutes !== null,
            'completed_at' => $minutes === null ? $respondedAt : null,
        ];

        if ($this->isAvailable()) {
            $updateData['expires_at'] = $minutes === null
                ? null
                : $respondedAt->copy()->addMinutes($minutes);
            $updateData['lifecycle_status'] = $minutes === null
                ? self::STATUS_CANNOT_WAIT
                : self::STATUS_WAITING;
        }

        $state->update($updateData);
    }

    public function payload(StudentWaitingState $state, ?Carbon $serverNow = null): array
    {
        $serverNow ??= now();
        $lifecycleAvailable = $this->isAvailable();
        $remainingSeconds = $lifecycleAvailable && $state->is_active && $state->expires_at
            ? max(0, $serverNow->diffInSeconds($state->expires_at, false))
            : null;

        return [
            'lifecycle_status' => $lifecycleAvailable ? $state->lifecycle_status : null,
            'expires_at' => $lifecycleAvailable ? $state->expires_at?->toIso8601String() : null,
            'server_time' => $serverNow->toIso8601String(),
            'remaining_seconds' => $remainingSeconds,
            'is_writable' => $state->action_type === 'wait_request' && $state->is_active,
        ];
    }
}
