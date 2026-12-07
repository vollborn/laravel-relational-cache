<?php

declare(strict_types=1);

namespace Vollborn\LaravelRelationalCache\Facades;

use Illuminate\Support\Facades\Facade;
use Vollborn\LaravelRelationalCache\CacheDefinition;

/**
 * @method static CacheDefinition define(string $name)
 * @method static string[] flush(array<mixed>|null $cacheables = null, array<mixed>|null $classNames = null)
 */
class RelationalCache extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Vollborn\LaravelRelationalCache\RelationalCache::class;
    }
}
