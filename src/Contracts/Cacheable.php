<?php

declare(strict_types=1);

namespace Vollborn\LaravelRelationalCache\Contracts;

interface Cacheable
{
    public function getCacheKey(): string|int;
}
