<?php

namespace App\Console\Commands;

use App\Services\FcmService;
use Illuminate\Console\Command;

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
                            {--title=Test Notification : Notification title}
                            {--body=This is a test push from Laravel FCM Service. : Notification body}';

    protected $description = 'Send a test FCM push notification to a specific user ID';

    public function handle(FcmService $fcmService): int
    {
        $userId = (int) $this->argument('user_id');
        $title = $this->option('title');
        $body = $this->option('body');

        $this->info("Sending test notification to user_id: {$userId}");
        $this->info("Title: {$title}");
        $this->info("Body: {$body}");
        $this->newLine();

        try {
            $result = $fcmService->sendToUser($userId, $title, $body, [
                'type' => 'test',
                'timestamp' => now()->toIso8601String(),
            ]);

            if (isset($result['skipped_reason'])) {
                $this->warn("Skipped: {$result['skipped_reason']}");
                $this->warn("No FCM tokens found for user {$userId}. Make sure they have logged in and allowed notifications.");

                return self::FAILURE;
            }

            $this->info("Result: Sent={$result['sent']}, Failed={$result['failed']}");

            if ($result['sent'] > 0) {
                $this->info('✓ Push notification sent successfully! Check the browser.');
            }

            if ($result['failed'] > 0) {
                $this->warn('Some tokens failed. Check storage/logs/laravel.log for details.');
            }

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Error: {$e->getMessage()}");

            return self::FAILURE;
        }
    }
}
