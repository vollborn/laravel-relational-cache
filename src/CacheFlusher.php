<?php

declare(strict_types=1);

namespace Vollborn\LaravelRelationalCache;

use Illuminate\Redis\Connections\PhpRedisConnection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Redis;
use RuntimeException;
use Throwable;
use Vollborn\LaravelRelationalCache\Services\DriverService;
use Vollborn\LaravelRelationalCache\Services\KeyService;
use Vollborn\LaravelRelationalCache\Services\ValidationService;
use Vollborn\LaravelRelationalCache\Traits\Dependencies\DependsOnCacheable;
use Vollborn\LaravelRelationalCache\Traits\Dependencies\DependsOnClass;

class CacheFlusher
{
    use DependsOnCacheable;
    use DependsOnClass;

    /**
     * @var string[]
     */
    protected array $dependencyKeys = [];

    protected ?string $cacheName = null;

    public function __construct(private readonly DriverService $driverService) {}

    public function name(?string $cacheName = null): self
    {
        if ($cacheName !== null) {
            app(ValidationService::class)->validateCacheName($cacheName);
        }

        $this->cacheName = $cacheName;

        return $this;
    }

    public function flush(): bool
    {
        if ($this->dependencyKeys === [] && $this->cacheName === null) {
            throw new InvalidArgumentException('No cache name or dependencies provided.');
        }

        $keyService = app(KeyService::class);
        $pattern = $keyService->constructPattern($this->dependencyKeys, $this->cacheName);

        return $this->flushKeysByPattern($pattern);
    }

    private function flushKeysByPattern(string $pattern): bool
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

        $success = true;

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

            $flushKeys = array_map(static fn (string $key) => Str::after($key, $driverPrefix), $keys);
            $hasFlushed = $this->flushKeys($flushKeys);

            if (!$hasFlushed) {
                $success = false;
            }
        } while ($cursor !== '0' && $cursor !== 0);

        return $success;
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
    private function flushKeys(array $keys): bool
    {
        $driver = $this->driverService->getDriver();

        try {
            return Cache::driver($driver)->deleteMultiple($keys);
        } catch (Throwable $throwable) {
            // should not be possible in current implementation
            throw new RuntimeException(message: 'Unexpected error.', previous: $throwable);
        }
    }
}
