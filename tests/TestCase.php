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

        if (! $app->environment('testing') || ! $safe || $app->configurationIsCached()) {
            throw new RuntimeException('Unsafe test database or cached configuration.');
        }

        return $app;
    }
}
