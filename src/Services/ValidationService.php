<?php

declare(strict_types=1);

namespace Vollborn\LaravelRelationalCache\Services;

use InvalidArgumentException;
use Vollborn\LaravelRelationalCache\Contracts\Cacheable;

/**
 * @internal
 */
class ValidationService
{
    public function validateCacheable(mixed $cacheable): void
    {
        if (!$cacheable instanceof Cacheable) {
            throw new InvalidArgumentException('Passed variable has to be instance of Cacheable.');
        }

        $cacheableKey = $cacheable->getCacheKey();

        if (!is_string($cacheableKey) && !is_numeric($cacheableKey)) {
            throw new InvalidArgumentException('Cacheable key must be a string or numeric value.');
        }
    }

    public function validateClassName(mixed $className): void
    {
        if (!is_string($className) || !class_exists($className)) {
            throw new InvalidArgumentException('Class name must be a valid class.');
        }
    }
}
