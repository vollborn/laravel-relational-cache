<?php

/**
 * DISCLAIMER: AI GENERATED
 */

declare(strict_types=1);

namespace Tests\Fixtures;

use Vollborn\LaravelRelationalCache\Contracts\Cacheable;

final readonly class CacheableFixture implements Cacheable
{
    public function __construct(private string|int $cacheKey) {}

    public function getCacheKey(): string|int
    {
        return $this->cacheKey;
    }
}
