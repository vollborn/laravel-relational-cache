<?php

/**
 * DISCLAIMER: AI GENERATED
 */

declare(strict_types=1);

namespace Tests\Fixtures;

use Vollborn\LaravelRelationalCache\CacheDefinition;
use Vollborn\LaravelRelationalCache\CacheManager;
use Vollborn\LaravelRelationalCache\Facades\RelationalCache;

final class CacheFixtureManager extends CacheManager
{
    private int $accessorCalls = 0;

    /**
     * @param list<CacheableFixture> $cacheables
     * @param list<class-string> $classNames
     */
    public function __construct(
        private readonly string $name = 'fixture',
        private readonly array $cacheables = [],
        private readonly array $classNames = [],
        private readonly string $value = 'cached value',
        private readonly int $ttl = 60,
    ) {}

    protected function definition(): CacheDefinition
    {
        $definition = RelationalCache::define($this->name);

        foreach ($this->cacheables as $cacheable) {
            $definition->dependsOnCacheable($cacheable);
        }

        foreach ($this->classNames as $className) {
            $definition->dependsOnClass($className);
        }

        return $definition->remember($this->ttl);
    }

    protected function accessor(): mixed
    {
        $this->accessorCalls++;

        return $this->value;
    }

    public function getAccessorCalls(): int
    {
        return $this->accessorCalls;
    }
}
