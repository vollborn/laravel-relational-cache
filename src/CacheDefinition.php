<?php

declare(strict_types=1);

namespace Vollborn\LaravelRelationalCache;

use Illuminate\Support\Facades\Config;
use InvalidArgumentException;
use Vollborn\LaravelRelationalCache\Services\KeyService;
use Vollborn\LaravelRelationalCache\Services\ValidationService;
use Vollborn\LaravelRelationalCache\Traits\Dependencies\DependsOnCacheable;
use Vollborn\LaravelRelationalCache\Traits\Dependencies\DependsOnClass;

class CacheDefinition
{
    use DependsOnCacheable;
    use DependsOnClass;

    /**
     * @var string[]
     */
    protected array $dependencyKeys = [];

    /**
     * @var int<0, max>
     */
    protected int $ttl;

    public function __construct(private readonly string $name)
    {
        app(ValidationService::class)->validateCacheName($this->name);

        $defaultTtl = Config::integer('relational-cache.default_ttl');

        if ($defaultTtl < 0) {
            throw new InvalidArgumentException('The default TTL must be a positive integer.');
        }

        $this->ttl = $defaultTtl;
    }

    public function remember(int $ttl): self
    {
        if ($ttl < 0) {
            throw new InvalidArgumentException('The TTL must be a positive integer.');
        }

        $this->ttl = $ttl;

        return $this;
    }

    /**
     * @return int<0, max>
     */
    public function getTtl(): int
    {
        return $this->ttl;
    }

    public function getCacheKey(): string
    {
        $keyService = app(KeyService::class);

        return $keyService->constructKey($this->name, $this->dependencyKeys);
    }
}
