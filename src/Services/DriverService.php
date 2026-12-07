<?php

declare(strict_types=1);

namespace Vollborn\LaravelRelationalCache\Services;

use Illuminate\Cache\RedisStore;
use Illuminate\Redis\Connections\PhpRedisConnection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use RuntimeException;

/**
 * @internal
 */
class DriverService
{
    private readonly string $driver;

    private readonly RedisStore $store;

    private PhpRedisConnection $connection;

    public function __construct()
    {
        $this->driver = Config::string('relational-cache.driver', 'redis');

        $store = Cache::driver($this->driver)->getStore();

        if (!$store instanceof RedisStore) {
            throw new RuntimeException('Configured driver needs to be a redis cache.');
        }

        $this->store = $store;
    }

    public function getDriver(): string
    {
        return $this->driver;
    }

    public function getStore(): RedisStore
    {
        return $this->store;
    }

    public function getConnection(): PhpRedisConnection
    {
        if (isset($this->connection)) {
            return $this->connection;
        }

        $connection = $this->getStore()->connection();

        if (!$connection instanceof PhpRedisConnection) {
            throw new RuntimeException('Connection should be of PhpRedisConnection.');
        }

        $this->connection = $connection;

        return $this->connection;
    }
}
