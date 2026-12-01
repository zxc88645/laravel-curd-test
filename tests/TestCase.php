<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $driver = $app['config']->get('database.default');
        if (! $app->environment('testing') || $app->configurationIsCached()) {
            throw new RuntimeException('Tests require the testing environment and uncached configuration.');
        }

        if (! in_array($driver, ['sqlite', 'mysql'], true)) {
            throw new RuntimeException('Unsupported test database driver.');
        }

        $connection = $app['db']->connection();

        $safe = $driver === 'sqlite'
            && $connection->getDriverName() === 'sqlite'
            && $connection->getDatabaseName() === ':memory:';

        if ($driver === 'mysql') {
            $safe = $connection->getDriverName() === 'mysql'
                && in_array($connection->getConfig('host'), ['mysql', '127.0.0.1'], true)
                && $connection->getDatabaseName() === 'testing'
                && $connection->getConfig('username') === 'testing'
                && empty($connection->getConfig('unix_socket'));
        }

        if (! $safe) {
            throw new RuntimeException('Unsafe test database: use in-memory SQLite or the dedicated MySQL testing account.');
        }

        return $app;
    }
}
