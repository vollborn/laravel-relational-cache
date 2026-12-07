<?php

declare(strict_types=1);

namespace Vollborn\LaravelRelationalCache\Traits;

use InvalidArgumentException;

trait ModelHasCacheKey
{
    public function getCacheKey(): string|int
    {
        $key = $this->getKey();

        if (!is_string($key) && !is_int($key)) {
            throw new InvalidArgumentException('Cacheable key must be a string or integer value.');
        }

        return $key;
    }
}
