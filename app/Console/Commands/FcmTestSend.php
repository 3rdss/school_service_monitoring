<?php

namespace App\Console\Commands;

use App\Models\FcmToken;
use App\Models\User;
use App\Services\FcmService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Test command to send a push notification to a specific user.
 *
 * Usage:
 *   php artisan fcm:test-send {user_id}
 *   php artisan fcm:test-send 21 --title="Hello" --body="Test from Laravel"
 */
class FcmTestSend extends Command
{
    protected $signature = 'fcm:test-send
                            {user_id : The user ID to send the notification to}
                            {--title=FCM Test Notification : Notification title}
                            {--body=This is a test notification from Laravel. : Notification body}';

    protected $description = 'Send a test FCM push notification to a specific user ID';

    public function handle(FcmService $fcmService): int
    {
        $userId = (int) $this->argument('user_id');
        $title = (string) $this->option('title');
        $body = (string) $this->option('body');

        $user = User::find($userId);

        if (!$user) {
            $this->error("User {$userId} was not found.");

            return self::FAILURE;
        }

        $tokens = FcmToken::where('user_id', $user->id)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get(['id', 'token']);
        $tokenCount = $tokens->count();
        $clickAction = $this->clickActionForRole((string) $user->role);

        $this->info('FCM test notification');
        $this->line("User ID: {$user->id}");
        $this->line('Name: ' . ($user->name ?: 'N/A'));
        $this->line('Email: ' . ($user->email ?: 'N/A'));
        $this->line('Role: ' . ($user->role ?: 'N/A'));
        $this->line("FCM tokens found: {$tokenCount}");
        $this->line('Token IDs attempted: ' . ($tokens->isEmpty() ? 'none' : $tokens->pluck('id')->implode(', ')));
        $this->line("Click action: {$clickAction}");
        $this->line('Invalid-token cleanup: disabled for this diagnostic send');
        $this->line("Title: {$title}");
        $this->line("Body: {$body}");
        $this->newLine();

        if ($tokenCount === 0) {
            $this->warn('No FCM token found for this user.');

            return self::FAILURE;
        }

        try {
            $result = $fcmService->sendToTokenRecords($tokens, $title, $body, [
                'type' => 'fcm_test',
                'click_action' => $clickAction,
                'user_id' => (string) $user->id,
                'role' => (string) $user->role,
                'timestamp' => now()->toIso8601String(),
            ], $user->id, false);

            if (isset($result['skipped_reason'])) {
                $this->warn("Skipped: {$result['skipped_reason']}");
                $this->warn('No FCM token found for this user.');

                return self::FAILURE;
            }

            $this->info("Result: Sent={$result['sent']}, Failed={$result['failed']}");

            if ($result['sent'] > 0) {
                $this->info('Push notification sent successfully. Check the browser or device.');
            }

            if ($result['failed'] > 0) {
                $this->warn('Some tokens failed. Check storage/logs/laravel.log for details.');
            }

            if (!empty($result['details'])) {
                $this->newLine();
                $this->table(
                    ['Token ID', 'Hash', 'Status', 'Invalid', 'Error Summary'],
                    collect($result['details'])->map(fn (array $detail): array => [
                        $detail['token_id'],
                        $detail['token_hash'],
                        $detail['sent'] ? 'sent' : 'failed',
                        $detail['invalid'] ? 'yes' : 'no',
                        $detail['error_summary'] ?: 'N/A',
                    ])->all()
                );
            }

            return self::SUCCESS;
        } catch (\Throwable $e) {
            Log::error('FCM test send command failed.', [
                'user_id' => $user->id,
                'message' => $e->getMessage(),
            ]);

            $this->error("FCM test send failed: {$e->getMessage()}");

            return self::FAILURE;
        }
    }

    private function clickActionForRole(string $role): string
    {
        return match ($role) {
            'student' => '/student/dashboard',
            'parent' => '/parent/dashboard',
            'driver' => '/driver/dashboard',
            'admin' => '/admin/dashboard',
            'super_admin' => '/superadmin/dashboard',
            default => '/',
        };
    }
}
