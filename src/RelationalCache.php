<?php

declare(strict_types=1);

namespace Vollborn\LaravelRelationalCache;

use Vollborn\LaravelRelationalCache\Services\DriverService;

readonly class RelationalCache
{
    private DriverService $driverService;

    public function __construct()
    {
        $this->driverService = new DriverService();
    }

    public function define(string $name): CacheDefinition
    {
        return new CacheDefinition($name);
    }

    public function prepareFlush(): CacheFlusher
    {
        return new CacheFlusher($this->driverService);
    }
}
