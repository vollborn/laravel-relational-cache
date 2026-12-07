<?php

declare(strict_types=1);

namespace Vollborn\LaravelRelationalCache;

use RuntimeException;
use Vollborn\LaravelRelationalCache\Contracts\Cacheable;
use Vollborn\LaravelRelationalCache\Services\DriverService;

readonly class RelationalCache
{
    private DriverService $driverService;

    private CacheFlusher $cacheFlusher;

    public function __construct()
    {
        $this->driverService = new DriverService();
        $this->cacheFlusher = new CacheFlusher($this->driverService);
    }

    public function define(string $name): CacheDefinition
    {
        return new CacheDefinition($name);
    }

    /**
     * @param Cacheable[] $cacheables
     * @param string[] $classNames
     * @return string[]
     */
    public function flush(?array $cacheables = null, ?array $classNames = null): array
    {
        $cacheables ??= [];
        $classNames ??= [];

        if ($cacheables === [] && $classNames === []) {
            throw new RuntimeException('No cacheables or class names provided.');
        }

        return $this->cacheFlusher->flush($cacheables, $classNames);
    }
}
