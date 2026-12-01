<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseCompatibilityTest extends TestCase
{
    public function test_database_matches_selected_test_configuration(): void
    {
        $connection = DB::connection();

        $this->assertSame(config('database.default'), $connection->getDriverName());

        if ($connection->getDriverName() === 'mysql') {
            $server = $connection->selectOne('SELECT VERSION() AS version, DATABASE() AS db');
            $this->assertStringStartsWith('8.0.', $server->version);
            $this->assertSame('testing', $server->db);
        } else {
            $this->assertSame(':memory:', $connection->getDatabaseName());
        }
    }
}
