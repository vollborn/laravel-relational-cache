<?php

declare(strict_types=1);

namespace Vollborn\LaravelRelationalCache\Facades;

use Illuminate\Support\Facades\Facade;

class RelationalCache extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Vollborn\LaravelRelationalCache\RelationalCache::class;
    }
}
