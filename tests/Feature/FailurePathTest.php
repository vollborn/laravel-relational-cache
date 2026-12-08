<?php

/**
 * DISCLAIMER: AI GENERATED
 */

declare(strict_types=1);

use Illuminate\Cache\RedisStore;
use Illuminate\Contracts\Redis\Factory as RedisFactory;
use Illuminate\Redis\Connections\PhpRedisConnection;
use Illuminate\Support\Facades\Facade;
use Vollborn\LaravelRelationalCache\CacheFlusher;
use Vollborn\LaravelRelationalCache\Facades\RelationalCache;
use Vollborn\LaravelRelationalCache\Services\DriverService;
use Vollborn\LaravelRelationalCache\Services\KeyService;
use Vollborn\LaravelRelationalCache\Services\ValidationService;

final class FailurePathCacheDriver
{
    /**
     * @var list<list<string>>
     */
    public array $deletedKeys = [];

    public function __construct(
        private readonly ?RedisStore $store = null,
        private readonly string $prefix = '',
        private readonly bool $deleteResult = true,
        private readonly ?LogicException $deleteException = null,
    ) {}

    public function getStore(): ?RedisStore
    {
        return $this->store;
    }

    public function getPrefix(): string
    {
        return $this->prefix;
    }

    /**
     * @param list<string> $keys
     */
    public function deleteMultiple(array $keys): bool
    {
        $this->deletedKeys[] = $keys;

        if ($this->deleteException instanceof LogicException) {
            throw $this->deleteException;
        }

        return $this->deleteResult;
    }
}

final readonly class FailurePathCacheManager
{
    public function __construct(private FailurePathCacheDriver $driver) {}

    public function driver(): FailurePathCacheDriver
    {
        return $this->driver;
    }
}

it('rejects a negative default ttl', function (): void {
    config(['relational-cache.default_ttl' => -1]);

    expect(fn () => RelationalCache::define('negative-default-ttl'))
        ->toThrow(InvalidArgumentException::class, 'The default TTL must be a positive integer.');
});

it('rejects a cacheable value that does not implement the contract', function (): void {
    expect(fn () => app(ValidationService::class)->validateCacheable(new stdClass()))
        ->toThrow(InvalidArgumentException::class, 'Passed variable has to be instance of Cacheable.');
});

it('wraps reflection failures for missing classes', function (): void {
    // @phpstan-ignore argument.type (a non-existent class exercises the reflection failure path)
    expect(fn () => app(KeyService::class)->getKeyForClass('MissingReflectionFixture'))
        ->toThrow(RuntimeException::class, 'Class does not exist: MissingReflectionFixture');
});

it('rejects a Redis store connection that is not a PhpRedis connection', function (): void {
    $redisFactory = $this->createMock(RedisFactory::class);
    $redisFactory->expects($this->once())
        ->method('connection')
        ->with('cache')
        ->willReturn(new stdClass());

    $cacheDriver = new FailurePathCacheDriver(store: new RedisStore($redisFactory, '', 'cache'));
    $this->app->instance('cache', new FailurePathCacheManager($cacheDriver));
    Facade::clearResolvedInstance('cache');

    expect(fn (): PhpRedisConnection => new DriverService()->getConnection())
        ->toThrow(RuntimeException::class, 'Connection should be of PhpRedisConnection.');
});

it('rejects a cache flusher connection with a non-Redis client', function (): void {
    $driverService = $this->createMock(DriverService::class);
    $driverService->expects($this->once())
        ->method('getConnection')
        // @phpstan-ignore argument.type (a non-Redis client exercises the runtime guard)
        ->willReturn(new PhpRedisConnection(new stdClass()));

    expect(fn (): bool => new CacheFlusher($driverService)->name('invalid-client')->flush())
        ->toThrow(RuntimeException::class, 'Redis client is not an instance of Redis.');
});

it('rejects a cache flusher connection with a non-string Redis prefix', function (): void {
    $driverService = $this->createMock(DriverService::class);
    $driverService->expects($this->once())
        ->method('getConnection')
        ->willReturn(new PhpRedisConnection(new Redis()));

    expect(fn (): bool => new CacheFlusher($driverService)->name('invalid-prefix')->flush())
        ->toThrow(RuntimeException::class, 'Redis prefix must be stringable.');
});

it('continues past empty Redis scan pages', function (): void {
    $redisConnection = $this->redisConnection();
    $redisConnection->command('ping');

    $connection = $this->getMockBuilder(PhpRedisConnection::class)
        ->setConstructorArgs([$redisConnection->client()])
        ->onlyMethods(['scan'])
        ->getMock();
    $connection->expects($this->exactly(2))
        ->method('scan')
        ->willReturnOnConsecutiveCalls(['1', []], ['0', []]);

    $driverService = $this->createMock(DriverService::class);
    $driverService->expects($this->once())->method('getConnection')->willReturn($connection);
    $driverService->expects($this->once())->method('getDriver')->willReturn('redis');

    $cacheDriver = new FailurePathCacheDriver(prefix: 'cache-driver:');
    $this->app->instance('cache', new FailurePathCacheManager($cacheDriver));
    Facade::clearResolvedInstance('cache');

    expect(new CacheFlusher($driverService)->name('empty-scan')->flush())->toBeTrue();
});

it('returns false when deleting scanned cache keys fails', function (): void {
    $redisConnection = $this->redisConnection();
    $redisConnection->command('ping');

    $connection = $this->getMockBuilder(PhpRedisConnection::class)
        ->setConstructorArgs([$redisConnection->client()])
        ->onlyMethods(['scan'])
        ->getMock();
    $connection->expects($this->once())
        ->method('scan')
        ->willReturn(['0', ['cache-driver:rc:false-delete:key']]);

    $driverService = $this->createMock(DriverService::class);
    $driverService->expects($this->once())->method('getConnection')->willReturn($connection);
    $driverService->expects($this->exactly(2))->method('getDriver')->willReturn('redis');

    $cacheDriver = new FailurePathCacheDriver(prefix: 'cache-driver:', deleteResult: false);
    $this->app->instance('cache', new FailurePathCacheManager($cacheDriver));
    Facade::clearResolvedInstance('cache');

    expect(new CacheFlusher($driverService)->name('false-delete')->flush())->toBeFalse()
        ->and($cacheDriver->deletedKeys)->toBe([['rc:false-delete:key']]);
});

it('wraps cache deletion exceptions', function (): void {
    $redisConnection = $this->redisConnection();
    $redisConnection->command('ping');

    $connection = $this->getMockBuilder(PhpRedisConnection::class)
        ->setConstructorArgs([$redisConnection->client()])
        ->onlyMethods(['scan'])
        ->getMock();
    $connection->expects($this->once())
        ->method('scan')
        ->willReturn(['0', ['cache-driver:rc:throw-delete:key']]);

    $driverService = $this->createMock(DriverService::class);
    $driverService->expects($this->once())->method('getConnection')->willReturn($connection);
    $driverService->expects($this->exactly(2))->method('getDriver')->willReturn('redis');

    $deleteException = new LogicException('Delete failed.');
    $cacheDriver = new FailurePathCacheDriver(
        prefix: 'cache-driver:',
        deleteException: $deleteException,
    );
    $this->app->instance('cache', new FailurePathCacheManager($cacheDriver));
    Facade::clearResolvedInstance('cache');

    expect(fn (): bool => new CacheFlusher($driverService)->name('throw-delete')->flush())
        ->toThrow(RuntimeException::class, 'Unexpected error.')
        ->and($cacheDriver->deletedKeys)->toBe([['rc:throw-delete:key']]);
});
