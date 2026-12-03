<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseConnectionTest extends TestCase
{
    public function test_uses_the_isolated_postgresql_test_database(): void
    {
        $connection = DB::connection();

        $connection->getPdo();

        $this->assertSame('pgsql', $connection->getDriverName());

        $this->assertSame(
            'pulsewatch_test',
            $connection->getDatabaseName()
        );

        $this->assertSame('testing', app()->environment());
    }
}
