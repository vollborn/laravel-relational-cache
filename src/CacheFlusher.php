<?php

declare(strict_types=1);

namespace Vollborn\LaravelRelationalCache;

use Illuminate\Redis\Connections\PhpRedisConnection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Psr\SimpleCache\InvalidArgumentException;
use Redis;
use RuntimeException;
use Vollborn\LaravelRelationalCache\Contracts\Cacheable;
use Vollborn\LaravelRelationalCache\Services\DriverService;
use Vollborn\LaravelRelationalCache\Services\KeyService;
use Vollborn\LaravelRelationalCache\Services\ValidationService;

/**
 * @internal
 */
readonly class CacheFlusher
{
    public function __construct(private DriverService $driverService) {}

    /**
     * @param Cacheable[] $cacheables
     * @param string[] $classNames
     * @return string[]
     */
    public function flush(array $cacheables, array $classNames): array
    {
        $this->validateParameters($cacheables, $classNames);

        $pattern = $this->getFlushPattern($cacheables, $classNames);
        $keys = $this->getFlushKeys($pattern);

        $this->forgetKeys($keys);

        return $keys;
    }

    /**
     * @param Cacheable[] $cacheables
     * @param string[] $classNames
     */
    private function validateParameters(array $cacheables, array $classNames): void
    {
        $validationService = app(ValidationService::class);

        foreach ($cacheables as $cacheable) {
            $validationService->validateCacheable($cacheable);
        }

        foreach ($classNames as $className) {
            $validationService->validateClassName($className);
        }
    }

    /**
     * @param Cacheable[] $cacheables
     * @param string[] $classNames
     */
    private function getFlushPattern(array $cacheables, array $classNames): string
    {
        $cacheKeyService = app(KeyService::class);
        $keyParts = $cacheKeyService->mapKeys($cacheables, $classNames);

        return $cacheKeyService->constructPattern($keyParts);
    }

    /**
     * @return string[]
     */
    private function getFlushKeys(string $pattern): array
    {
        $connection = $this->driverService->getConnection();
        $redisPrefix = $this->getRedisPrefix($connection);

        $driver = $this->driverService->getDriver();

        /**
         * @var string $driverPrefix
         *
         * @phpstan-ignore-next-line
         */
        $driverPrefix = Cache::driver($driver)->getPrefix();

        $driverPattern = $redisPrefix . $driverPrefix . $pattern;

        $cursor = null;
        $removeKeys = [];

        do {
            /** @var array{0: int|string, 1: array<string>}|false $result */
            $result = $connection->scan($cursor, [
                'match' => $driverPattern,
                'count' => 1000,
            ]);

            if (!$result) {
                break;
            }

            [$cursor, $keys] = $result;

            if (empty($keys)) {
                continue;
            }

            $currentKeys = array_map(static fn (string $key) => Str::after($key, $driverPrefix), $keys);

            array_push($removeKeys, ...$currentKeys);
        } while ($cursor !== '0' && $cursor !== 0);

        return $removeKeys;
    }

    private function getRedisPrefix(PhpRedisConnection $connection): string
    {
        $redisClient = $connection->client();

        if (!$redisClient instanceof Redis) {
            throw new RuntimeException('Redis client is not an instance of Redis.');
        }

        $redisPrefix = $redisClient->getOption(Redis::OPT_PREFIX);

        if (!is_string($redisPrefix) && !is_int($redisPrefix)) {
            throw new RuntimeException('Redis prefix must be stringable.');
        }

        return (string) $redisPrefix;
    }

    /**
     * @param string[] $keys
     */
    private function forgetKeys(array $keys): void
    {
        $driver = $this->driverService->getDriver();

        try {
            Cache::driver($driver)->deleteMultiple($keys);
        } catch (InvalidArgumentException $invalidArgumentException) {
            // should not be possible in current implementation
            throw new RuntimeException(message: 'Unexpected error.', previous: $invalidArgumentException);
        }
    }
}
