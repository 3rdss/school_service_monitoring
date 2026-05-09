<?php

namespace App\Console\Commands;

use App\Models\FcmToken;
use App\Models\User;
use App\Services\FcmService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class FcmPruneInvalidCommand extends Command
{
    protected $signature = 'fcm:prune-invalid
                            {user_id? : Optional user ID to inspect}
                            {--dry-run : Report invalid tokens without deleting them}
                            {--delete : Delete Firebase-invalid tokens}';

    protected $description = 'Detect Firebase-invalid FCM tokens and optionally delete them';

    public function handle(FcmService $fcmService): int
    {
        $delete = (bool) $this->option('delete');
        $userId = $this->argument('user_id');

        if ((bool) $this->option('dry-run') && $delete) {
            $this->error('Use either --dry-run or --delete, not both.');

            return self::FAILURE;
        }

        $tokens = $this->tokensForUser($userId);

        if ($tokens === null) {
            return self::FAILURE;
        }

        $this->info('FCM invalid-token diagnostics');
        $this->line('Mode: ' . ($delete ? 'DELETE invalid tokens' : 'DRY RUN only'));
        $this->line('Token count checked: ' . $tokens->count());
        $this->line('Full FCM tokens are never printed.');
        $this->newLine();

        if ($tokens->isEmpty()) {
            $this->warn('No FCM tokens found.');

            return self::SUCCESS;
        }

        try {
            $result = $fcmService->sendToTokenRecords(
                $tokens,
                'FCM Token Validation',
                'This is a token validation notification from Laravel.',
                [
                    'type' => 'fcm_token_validation',
                    'click_action' => '/',
                    'timestamp' => now()->toIso8601String(),
                ],
                $userId !== null ? (int) $userId : null,
                $delete
            );
        } catch (\Throwable $e) {
            Log::error('FCM prune-invalid command failed.', [
                'user_id' => $userId,
                'message' => $e->getMessage(),
            ]);

            $this->error("FCM prune-invalid failed: {$e->getMessage()}");

            return self::FAILURE;
        }

        $invalidCount = collect($result['details'])
            ->where('invalid', true)
            ->count();

        $this->table(
            ['Token ID', 'Hash', 'Status', 'Invalid', 'Action', 'Error Summary'],
            collect($result['details'])->map(fn (array $detail): array => [
                $detail['token_id'],
                $detail['token_hash'],
                $detail['sent'] ? 'sent' : 'failed',
                $detail['invalid'] ? 'yes' : 'no',
                $this->actionForDetail($detail, $delete),
                $detail['error_summary'] ?: 'N/A',
            ])->all()
        );

        $this->newLine();
        $this->info("Result: Sent={$result['sent']}, Failed={$result['failed']}, Invalid={$invalidCount}");

        if (!$delete && $invalidCount > 0) {
            $this->warn('Dry run only. No tokens were deleted.');
            $this->line('To delete invalid tokens, run the same command with --delete.');
        }

        if ($delete) {
            $this->info("Deleted invalid tokens: {$invalidCount}");
        }

        return self::SUCCESS;
    }

    private function tokensForUser(mixed $userId): ?Collection
    {
        if ($userId === null) {
            return FcmToken::query()
                ->orderBy('user_id')
                ->orderBy('id')
                ->get();
        }

        $user = User::find((int) $userId);

        if (!$user) {
            $this->error("User {$userId} was not found.");

            return null;
        }

        $this->line("User ID: {$user->id}");
        $this->line('Name: ' . ($user->name ?: 'N/A'));
        $this->line('Email: ' . ($user->email ?: 'N/A'));
        $this->line('Role: ' . ($user->role ?: 'N/A'));
        $this->newLine();

        return FcmToken::where('user_id', $user->id)
            ->orderBy('id')
            ->get();
    }

    private function actionForDetail(array $detail, bool $delete): string
    {
        if (!$detail['invalid']) {
            return 'kept';
        }

        return $delete ? 'deleted' : 'would delete';
    }
}
