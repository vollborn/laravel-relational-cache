<?php

declare(strict_types=1);

namespace Vollborn\LaravelRelationalCache;

use Illuminate\Support\Facades\Config;
use InvalidArgumentException;
use Vollborn\LaravelRelationalCache\Contracts\Cacheable;
use Vollborn\LaravelRelationalCache\Services\KeyService;
use Vollborn\LaravelRelationalCache\Services\ValidationService;

class CacheDefinition
{
    /**
     * @var Cacheable[]
     */
    protected array $dependsOnCacheables = [];

    /**
     * @var string[]
     */
    protected array $dependsOnClasses = [];

    /**
     * @var int<0, max>
     */
    protected int $ttl;

    public function __construct(private readonly string $name)
    {
        if (empty($this->name)) {
            throw new InvalidArgumentException('The cache name must not be empty.');
        }

        $defaultTtl = Config::integer('relational-cache.default_ttl');

        if ($defaultTtl < 0) {
            throw new InvalidArgumentException('The default TTL must be a positive integer.');
        }

        $this->ttl = $defaultTtl;
    }

    public function dependsOnCacheable(Cacheable $cacheable): self
    {
        app(ValidationService::class)->validateCacheable($cacheable);
        $this->dependsOnCacheables[] = $cacheable;

        return $this;
    }

    public function dependsOnClass(string $className): self
    {
        app(ValidationService::class)->validateClassName($className);
        $this->dependsOnClasses[] = $className;

        return $this;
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

        $keyParts = [
            ...$keyService->mapKeys($this->dependsOnCacheables, $this->dependsOnClasses),
            $this->name,
        ];

        return $keyService->constructKey($keyParts);
    }
}
