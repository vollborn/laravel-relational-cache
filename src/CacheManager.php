<?php

declare(strict_types=1);

namespace Vollborn\LaravelRelationalCache;

use Illuminate\Support\Facades\Cache;
use Vollborn\LaravelRelationalCache\Services\DriverService;

abstract class CacheManager
{
    private string $driver;

    abstract protected function definition(): CacheDefinition;

    abstract protected function accessor(): mixed;

    public function get(): mixed
    {
        $definition = $this->definition();

        $cacheKey = $definition->getCacheKey();
        $ttl = $definition->getTtl();

        return Cache::driver($this->getDriver())->remember(
            $cacheKey,
            $ttl,
            fn (): mixed => $this->accessor(),
        );
    }

    public function flush(): bool
    {
        $cacheKey = $this->definition()->getCacheKey();

        return Cache::driver($this->getDriver())->forget($cacheKey);
    }

    protected function getDriver(): string
    {
        if (!isset($this->driver)) {
            $this->driver = new DriverService()->getDriver();
        }

        return $this->driver;
    }
}
