<?php

namespace App\Console\Commands;

use App\Models\FcmToken;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FcmTokensCommand extends Command
{
    protected $signature = 'fcm:tokens {user_id? : Optional user ID to inspect}';

    protected $description = 'List FCM token diagnostics without exposing full tokens or modifying records';

    public function handle(): int
    {
        $userId = $this->argument('user_id');

        if ($userId !== null) {
            return $this->showUserTokens((int) $userId);
        }

        return $this->showTokenSummary();
    }

    private function showUserTokens(int $userId): int
    {
        $user = User::find($userId);

        if (!$user) {
            $this->error("User {$userId} was not found.");

            return self::FAILURE;
        }

        $tokens = FcmToken::where('user_id', $user->id)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $this->info('FCM token diagnostics');
        $this->line("User ID: {$user->id}");
        $this->line('Name: ' . ($user->name ?: 'N/A'));
        $this->line('Email: ' . ($user->email ?: 'N/A'));
        $this->line('Role: ' . ($user->role ?: 'N/A'));
        $this->line('Token count: ' . $tokens->count());
        $this->newLine();

        if ($tokens->isEmpty()) {
            $this->warn('No FCM tokens found for this user.');

            return self::SUCCESS;
        }

        $this->table(
            ['Token ID', 'Device Type', 'Token Preview', 'Token Hash', 'Created At', 'Updated At', 'Last Used At'],
            $tokens->map(fn (FcmToken $token): array => [
                $token->id,
                $token->device_type ?: 'N/A',
                $this->tokenPreview((string) $token->token),
                $this->tokenHash((string) $token->token),
                $this->formatDate($token->created_at),
                $this->formatDate($token->updated_at),
                $this->formatDate($token->last_used_at),
            ])->all()
        );

        return self::SUCCESS;
    }

    private function showTokenSummary(): int
    {
        $summaries = FcmToken::query()
            ->select([
                'user_id',
                DB::raw('COUNT(*) as token_count'),
                DB::raw('MAX(updated_at) as newest_updated_at'),
                DB::raw('MAX(last_used_at) as newest_last_used_at'),
            ])
            ->with('user')
            ->groupBy('user_id')
            ->orderByDesc('newest_updated_at')
            ->get();

        $this->info('FCM token summary');
        $this->line('Read-only diagnostics. Full FCM tokens are never printed.');
        $this->newLine();

        if ($summaries->isEmpty()) {
            $this->warn('No FCM tokens found.');

            return self::SUCCESS;
        }

        $this->table(
            ['User ID', 'Name/Email', 'Role', 'Token Count', 'Newest Updated At', 'Newest Last Used At'],
            $summaries->map(function (FcmToken $summary): array {
                $user = $summary->user;

                return [
                    $summary->user_id,
                    $user ? ($user->name ?: $user->email ?: 'N/A') : 'Missing user',
                    $user?->role ?: 'N/A',
                    $summary->token_count,
                    $this->formatDate($summary->newest_updated_at),
                    $this->formatDate($summary->newest_last_used_at),
                ];
            })->all()
        );

        return self::SUCCESS;
    }

    private function tokenPreview(string $token): string
    {
        if ($token === '') {
            return 'empty';
        }

        $visibleLength = strlen($token) > 20 ? 20 : min(8, strlen($token));

        return substr($token, 0, $visibleLength) . '...';
    }

    private function tokenHash(string $token): string
    {
        if ($token === '') {
            return 'empty';
        }

        return substr(hash('sha256', $token), 0, 12);
    }

    private function formatDate(mixed $value): string
    {
        if ($value === null || $value === '') {
            return 'N/A';
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        return (string) $value;
    }
}
