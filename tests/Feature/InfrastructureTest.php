<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class InfrastructureTest extends TestCase
{
    public function test_mongodb_transactions_commit_and_rollback(): void
    {
        $connection = DB::connection('mongodb');
        $this->assertSame('babyshower_testing', $connection->getDatabaseName());
        $collection = '_infrastructure_'.bin2hex(random_bytes(6));

        try {
            $connection->transaction(function () use ($connection, $collection) {
                $connection->table($collection)->insert(['marker' => 'committed']);
            });

            $this->assertSame(1, $connection->table($collection)->count());

            try {
                $connection->transaction(function () use ($connection, $collection) {
                    $connection->table($collection)->insert(['marker' => 'rolled-back']);
                    throw new RuntimeException('Intentional rollback');
                });
            } catch (RuntimeException $exception) {
                $this->assertSame('Intentional rollback', $exception->getMessage());
            }

            $this->assertSame(1, $connection->table($collection)->count());
            $this->assertFalse($connection->table($collection)->where('marker', 'rolled-back')->exists());
        } finally {
            $connection->getMongoClient()->selectDatabase('babyshower_testing')->dropCollection($collection);
        }
    }

    public function test_redis_is_reachable(): void
    {
        $this->assertNotFalse(app('redis')->connection()->ping());
    }
}
