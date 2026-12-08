<?php

declare(strict_types=1);

namespace Vollborn\LaravelRelationalCache\Facades;

use Illuminate\Support\Facades\Facade;
use Vollborn\LaravelRelationalCache\CacheDefinition;
use Vollborn\LaravelRelationalCache\CacheFlusher;

/**
 * @method static CacheDefinition define(string $name)
 * @method static CacheFlusher prepareFlush()
 */
class RelationalCache extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Vollborn\LaravelRelationalCache\RelationalCache::class;
    }
}
