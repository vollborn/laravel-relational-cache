<?php

declare(strict_types=1);

namespace Vollborn\LaravelRelationalCache\Traits;

trait ModelHasCacheKey
{
    public function getCacheKey(): string|int
    {
        return $this->getKey();
    }
}
