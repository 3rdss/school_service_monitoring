<?php

namespace App\Support;

use RuntimeException;
use Symfony\Component\Console\Input\InputInterface;

class ArtisanDatabaseSafetyGuard
{
    private const GUARDED_COMMANDS = [
        'migrate:fresh',
        'migrate:refresh',
        'migrate:reset',
        'migrate:rollback',
        'db:wipe',
        'db:seed',
    ];

    public static function assertCommandIsSafe(string $command, InputInterface $input): void
    {
        $isGuarded = in_array($command, self::GUARDED_COMMANDS, true)
            || ($command === 'migrate' && $input->hasParameterOption('--seed'));

        if (!$isGuarded) {
            return;
        }

        $environment = app()->environment();
        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");
        $testingEnvironmentFile = base_path('.env.testing');
        $hasReadableTestingEnvironment = is_file($testingEnvironmentFile)
            && is_readable($testingEnvironmentFile);

        $isMemorySqlite = $connection === 'sqlite' && $database === ':memory:';
        $hasTestingOnlyName = preg_match('/(?:^|[_-])test(?:ing)?(?:$|[_-])/i', $database) === 1;
        $hasForbiddenName = $database === 'school_service_monitoring'
            || preg_match('/(?:prod(?:uction)?|staging|stage|recovery|development)/i', $database) === 1;

        $isIsolated = $environment === 'testing'
            && $hasReadableTestingEnvironment
            && ($isMemorySqlite || ($hasTestingOnlyName && !$hasForbiddenName));

        if ($isIsolated) {
            return;
        }

        throw new RuntimeException(sprintf(
            'Blocked destructive Artisan command [%s]: environment=%s, connection=%s, database=%s. '
            .'A readable .env.testing and proven isolated SQLite :memory: or dedicated testing-only database are required.',
            $command,
            $environment,
            $connection ?: '(empty)',
            $database ?: '(empty)',
        ));
    }
}
