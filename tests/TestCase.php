<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Create the application and stop before database-refresh traits run if
     * the test process is not isolated from the real MySQL database.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $environment = $app->environment();
        $connection = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.{$connection}.database");

        if ($environment !== 'testing' || $connection !== 'sqlite' || $database !== ':memory:') {
            throw new RuntimeException(sprintf(
                'Unsafe test database blocked before RefreshDatabase: environment=%s, connection=%s, database=%s. Clear Laravel config cache and use the phpunit.xml testing SQLite configuration.',
                $environment,
                $connection,
                $database ?: '(empty)',
            ));
        }

        return $app;
    }
}
