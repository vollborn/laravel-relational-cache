<?php

/**
 * DISCLAIMER: AI GENERATED
 */

declare(strict_types=1);

namespace Tests;

use Illuminate\Cache\CacheServiceProvider;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Foundation\Application;
use Illuminate\Redis\Connections\PhpRedisConnection;
use Illuminate\Redis\RedisManager;
use Illuminate\Redis\RedisServiceProvider;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase as BaseTestCase;
use RuntimeException;
use Vollborn\LaravelRelationalCache\Providers\ServiceProvider;

abstract class TestCase extends BaseTestCase
{
    protected Application $app;

    private string $redisPrefix;

    protected function setUp(): void
    {
        parent::setUp();

        $this->redisPrefix = 'relational-cache-test-' . bin2hex(random_bytes(8)) . ':';
        $cachePrefix = 'relational-cache-test-' . bin2hex(random_bytes(8)) . ':';

        $this->app = new Application(dirname(__DIR__));
        Container::setInstance($this->app);

        $this->app->instance('config', new Repository([
            'app'              => [
                'debug'  => true,
                'env'    => 'testing',
                'key'    => 'base64:' . base64_encode(random_bytes(32)),
                'cipher' => 'AES-256-CBC',
            ],
            'cache'            => [
                'default' => 'redis',
                'prefix'  => $cachePrefix,
                'stores'  => [
                    'redis' => [
                        'driver'          => 'redis',
                        'connection'      => 'cache',
                        'lock_connection' => 'cache',
                    ],
                    'array' => [
                        'driver'    => 'array',
                        'serialize' => false,
                    ],
                ],
            ],
            'database'         => [
                'redis' => [
                    'client'  => 'phpredis',
                    'options' => [
                        'prefix' => $this->redisPrefix,
                    ],
                    'default' => $this->redisConnectionConfig('REDIS_DB'),
                    'cache'   => $this->redisConnectionConfig('REDIS_CACHE_DB', 'REDIS_DB'),
                ],
            ],
            'relational-cache' => [
                'driver'       => 'redis',
                'cache_prefix' => 'rc:',
                'default_ttl'  => 300,
            ],
        ]));

        Facade::setFacadeApplication($this->app);

        $this->app->register(RedisServiceProvider::class);
        $this->app->register(CacheServiceProvider::class);
        $this->app->register(ServiceProvider::class);
        $this->app->boot();
    }

    protected function tearDown(): void
    {
        try {
            $this->deleteTestRedisKeys();
        } finally {
            Facade::clearResolvedInstances();
            Facade::setFacadeApplication(null);
            Container::setInstance();
            $this->app->flush();

            parent::tearDown();
        }
    }

    /**
     * @return array{host: string, password: string|null, port: int, database: int}
     */
    private function redisConnectionConfig(string $databaseVariable, ?string $fallbackDatabaseVariable = null): array
    {
        $database = getenv($databaseVariable);

        if ($database === false && $fallbackDatabaseVariable !== null) {
            $database = getenv($fallbackDatabaseVariable);
        }

        return [
            'host'     => getenv('REDIS_HOST') ?: 'redis',
            'password' => getenv('REDIS_PASSWORD') ?: null,
            'port'     => (int) (getenv('REDIS_PORT') ?: '6379'),
            'database' => (int) ($database ?: '0'),
        ];
    }

    private function deleteTestRedisKeys(): void
    {
        $connection = $this->redisConnection();
        $cursor = null;

        do {
            /** @var array{0: int|string, 1: array<string>}|false $result */
            $result = $connection->scan($cursor, [
                'match' => $this->redisPrefix . '*',
                'count' => 1000,
            ]);

            if (!$result) {
                break;
            }

            [$cursor, $keys] = $result;

            if (empty($keys)) {
                continue;
            }

            $keysWithoutRedisPrefix = array_map(
                fn (string $key): string => substr($key, strlen($this->redisPrefix)),
                $keys,
            );

            $connection->command('del', $keysWithoutRedisPrefix);
        } while ($cursor !== '0' && $cursor !== 0);
    }

    protected function redisConnection(): PhpRedisConnection
    {
        /** @var RedisManager $redisManager */
        $redisManager = $this->app->make('redis');
        $connection = $redisManager->connection('cache');

        if (!$connection instanceof PhpRedisConnection) {
            throw new RuntimeException('The feature tests require the phpredis client.');
        }

        return $connection;
    }
}
