<?php

/**
 * DISCLAIMER: AI GENERATED
 */

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Tests\Fixtures\CacheableFixture;
use Tests\Fixtures\CacheFixtureManager;
use Vollborn\LaravelRelationalCache\Facades\RelationalCache;

it('uses the default ttl and builds dependency-order independent keys', function (): void {
    $first = new CacheableFixture('first');
    $second = new CacheableFixture('second');

    $definition = RelationalCache::define('dashboard')
        ->dependsOnCacheable($first)
        ->dependsOnCacheable($second)
        ->dependsOnClass(stdClass::class)
        ->dependsOnClass(ArrayObject::class);

    $reversedDefinition = RelationalCache::define('dashboard')
        ->dependsOnClass(ArrayObject::class)
        ->dependsOnClass(stdClass::class)
        ->dependsOnCacheable($second)
        ->dependsOnCacheable($first);

    expect($definition->getTtl())->toBe(300)
        ->and($definition->remember(45)->getTtl())->toBe(45)
        ->and($definition->getCacheKey())->toBe($reversedDefinition->getCacheKey());
});

it('caches accessor results and flushes an individual manager key', function (): void {
    $manager = new CacheFixtureManager(name: 'direct-flush', value: 'computed');
    $key = RelationalCache::define('direct-flush')->getCacheKey();

    expect($manager->get())->toBe('computed')
        ->and($manager->get())->toBe('computed')
        ->and($manager->getAccessorCalls())->toBe(1)
        ->and(Cache::driver('redis')->get($key))->toBe('computed')
        ->and($manager->flush())->toBeTrue()
        ->and(Cache::driver('redis')->get($key))->toBeNull()
        ->and($manager->get())->toBe('computed')
        ->and($manager->getAccessorCalls())->toBe(2);
});

it('expires Redis-backed values without waiting for wall-clock time', function (): void {
    $manager = new CacheFixtureManager(name: 'expires', value: 'fresh');
    $key = RelationalCache::define('expires')->getCacheKey();
    $store = Cache::driver('redis')->getStore();

    expect($manager->get())->toBe('fresh')
        ->and($manager->getAccessorCalls())->toBe(1);

    $redisKey = $store->getPrefix() . $key;
    $connection = $this->redisConnection();
    $ttl = $connection->command('ttl', [$redisKey]);

    if (!is_int($ttl)) {
        throw new RuntimeException('Redis returned an invalid TTL.');
    }

    expect($ttl)->toBeGreaterThan(0);

    $connection->command('expire', [$redisKey, 0]);

    expect(Cache::driver('redis')->get($key))->toBeNull()
        ->and($manager->get())->toBe('fresh')
        ->and($manager->getAccessorCalls())->toBe(2);
});

it('flushes caches by class while preserving unrelated cache entries', function (): void {
    $matchingManager = new CacheFixtureManager(
        name: 'class-match',
        cacheables: [new CacheableFixture('one')],
        classNames: [stdClass::class],
        value: 'matching',
    );
    $unrelatedManager = new CacheFixtureManager(
        name: 'class-unrelated',
        cacheables: [new CacheableFixture('two')],
        classNames: [ArrayObject::class],
        value: 'unrelated',
    );
    $matchingKey = RelationalCache::define('class-match')
        ->dependsOnCacheable(new CacheableFixture('one'))
        ->dependsOnClass(stdClass::class)
        ->getCacheKey();
    $unrelatedKey = RelationalCache::define('class-unrelated')
        ->dependsOnCacheable(new CacheableFixture('two'))
        ->dependsOnClass(ArrayObject::class)
        ->getCacheKey();

    $matchingManager->get();
    $unrelatedManager->get();

    $flushed = RelationalCache::prepareFlush()
        ->dependsOnClass(stdClass::class)
        ->flush();

    expect($flushed)->toBeTrue()
        ->and(Cache::driver('redis')->get($matchingKey))->toBeNull()
        ->and(Cache::driver('redis')->get($unrelatedKey))->toBe('unrelated');
});

it('flushes caches by cacheable dependency without affecting other dependencies', function (): void {
    $sharedDependency = new CacheableFixture('shared-user');
    $matchingManager = new CacheFixtureManager(
        name: 'cacheable-match',
        cacheables: [$sharedDependency],
        value: 'matching',
    );
    $secondMatchingManager = new CacheFixtureManager(
        name: 'cacheable-second-match',
        cacheables: [$sharedDependency],
        value: 'second matching',
    );
    $unrelatedManager = new CacheFixtureManager(
        name: 'cacheable-unrelated',
        cacheables: [new CacheableFixture('another-user')],
        value: 'unrelated',
    );

    $matchingManager->get();
    $secondMatchingManager->get();
    $unrelatedManager->get();

    $flushed = RelationalCache::prepareFlush()
        ->dependsOnCacheable($sharedDependency)
        ->flush();

    expect($flushed)->toBeTrue()
        ->and($matchingManager->get())->toBe('matching')
        ->and($matchingManager->getAccessorCalls())->toBe(2)
        ->and($secondMatchingManager->get())->toBe('second matching')
        ->and($secondMatchingManager->getAccessorCalls())->toBe(2)
        ->and($unrelatedManager->get())->toBe('unrelated')
        ->and($unrelatedManager->getAccessorCalls())->toBe(1);
});

it('flushes only the intersection of cacheable and class dependencies', function (): void {
    $firstDependency = new CacheableFixture('first');
    $secondDependency = new CacheableFixture('second');

    $matchingManager = new CacheFixtureManager(
        name: 'intersection-match',
        cacheables: [$firstDependency, $secondDependency],
        classNames: [stdClass::class, ArrayObject::class],
        value: 'matching',
    );
    $cacheableOnlyManager = new CacheFixtureManager(
        name: 'intersection-cacheable-only',
        cacheables: [$firstDependency, $secondDependency],
        classNames: [DateTime::class],
        value: 'cacheable only',
    );
    $classOnlyManager = new CacheFixtureManager(
        name: 'intersection-class-only',
        cacheables: [new CacheableFixture('third')],
        classNames: [stdClass::class, ArrayObject::class],
        value: 'class only',
    );
    $matchingKey = RelationalCache::define('intersection-match')
        ->dependsOnCacheable($firstDependency)
        ->dependsOnCacheable($secondDependency)
        ->dependsOnClass(stdClass::class)
        ->dependsOnClass(ArrayObject::class)
        ->getCacheKey();

    $matchingManager->get();
    $cacheableOnlyManager->get();
    $classOnlyManager->get();

    $flushed = RelationalCache::prepareFlush()
        ->dependsOnCacheable($secondDependency)
        ->dependsOnCacheable($firstDependency)
        ->dependsOnClass(ArrayObject::class)
        ->dependsOnClass(stdClass::class)
        ->flush();

    expect($flushed)->toBeTrue()
        ->and(Cache::driver('redis')->get($matchingKey))->toBeNull()
        ->and($matchingManager->get())->toBe('matching')
        ->and($matchingManager->getAccessorCalls())->toBe(2)
        ->and($cacheableOnlyManager->get())->toBe('cacheable only')
        ->and($cacheableOnlyManager->getAccessorCalls())->toBe(1)
        ->and($classOnlyManager->get())->toBe('class only')
        ->and($classOnlyManager->getAccessorCalls())->toBe(1);
});

it('flushes by exact cache name and leaves similar and unmatched names intact', function (): void {
    $matchingManager = new CacheFixtureManager(name: 'dashboard', value: 'matching');
    $similarManager = new CacheFixtureManager(name: 'dashboard-summary', value: 'similar');
    $matchingKey = RelationalCache::define('dashboard')->getCacheKey();
    $similarKey = RelationalCache::define('dashboard-summary')->getCacheKey();

    $matchingManager->get();
    $similarManager->get();

    expect(RelationalCache::prepareFlush()->name('dashboard')->flush())->toBeTrue()
        ->and(Cache::driver('redis')->get($matchingKey))->toBeNull()
        ->and(Cache::driver('redis')->get($similarKey))->toBe('similar')
        ->and(RelationalCache::prepareFlush()->name('missing-cache')->flush())->toBeTrue()
        ->and(Cache::driver('redis')->get($similarKey))->toBe('similar');
});

it('flushes a class dependency with only the matching class key', function (): void {
    $matchingKey = RelationalCache::define('keyed-class')
        ->dependsOnClass(stdClass::class, 'selected')
        ->getCacheKey();
    $unrelatedKey = RelationalCache::define('keyed-class')
        ->dependsOnClass(stdClass::class, 'unselected')
        ->getCacheKey();

    Cache::driver('redis')->put($matchingKey, 'matching', 300);
    Cache::driver('redis')->put($unrelatedKey, 'unrelated', 300);

    $flushed = RelationalCache::prepareFlush()
        ->dependsOnClass(stdClass::class, 'selected')
        ->flush();

    expect($flushed)->toBeTrue()
        ->and(Cache::driver('redis')->get($matchingKey))->toBeNull()
        ->and(Cache::driver('redis')->get($unrelatedKey))->toBe('unrelated');
});

it('escapes special cacheable keys when matching dependencies', function (): void {
    $specialDependency = new CacheableFixture('user*');
    $similarDependency = new CacheableFixture('user42');
    $matchingManager = new CacheFixtureManager(
        name: 'escaped-dependency-match',
        cacheables: [$specialDependency],
        value: 'matching',
    );
    $unrelatedManager = new CacheFixtureManager(
        name: 'escaped-dependency-unrelated',
        cacheables: [$similarDependency],
        value: 'unrelated',
    );
    $matchingKey = RelationalCache::define('escaped-dependency-match')
        ->dependsOnCacheable($specialDependency)
        ->getCacheKey();
    $unrelatedKey = RelationalCache::define('escaped-dependency-unrelated')
        ->dependsOnCacheable($similarDependency)
        ->getCacheKey();

    $matchingManager->get();
    $unrelatedManager->get();

    $flushed = RelationalCache::prepareFlush()
        ->dependsOnCacheable($specialDependency)
        ->flush();

    expect($flushed)->toBeTrue()
        ->and(Cache::driver('redis')->get($matchingKey))->toBeNull()
        ->and(Cache::driver('redis')->get($unrelatedKey))->toBe('unrelated');
});

it('rejects invalid cache definitions and flush arguments', function (): void {
    expect(fn () => RelationalCache::define(''))->toThrow(InvalidArgumentException::class)
        ->and(fn () => RelationalCache::define('negative-ttl')->remember(-1))->toThrow(InvalidArgumentException::class)
        // @phpstan-ignore argument.type (intentionally invalid class name verifies runtime validation)
        ->and(fn () => RelationalCache::define('invalid-class')->dependsOnClass('MissingFixtureClass'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => RelationalCache::define('invalid_name'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => RelationalCache::prepareFlush()->name('invalid_name'))->toThrow(InvalidArgumentException::class)
        // @phpstan-ignore argument.type (intentionally invalid class name verifies runtime validation)
        ->and(fn () => RelationalCache::prepareFlush()->dependsOnClass('MissingFixtureClass'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => RelationalCache::prepareFlush()->flush())->toThrow(InvalidArgumentException::class);
});

it('requires a Redis cache driver', function (): void {
    config(['relational-cache.driver' => 'array']);

    $manager = new CacheFixtureManager(name: 'wrong-driver');

    expect(fn (): mixed => $manager->get())->toThrow(RuntimeException::class, 'Configured driver needs to be a redis cache.');
});
