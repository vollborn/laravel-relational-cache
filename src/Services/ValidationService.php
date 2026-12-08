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
    public function validateCacheName(string $name): void
    {
        if ($name === '') {
            throw new InvalidArgumentException('Cache name must not be empty.');
        }

        $result = preg_match('/^[a-zA-Z0-9_-]+\z/', $name) === 1;

        if (!$result) {
            throw new InvalidArgumentException('Cache name must be alphanumeric, underscore or dash.');
        }
    }

    public function validateCacheable(mixed $cacheable): void
    {
        if (!$cacheable instanceof Cacheable) {
            throw new InvalidArgumentException('Passed variable has to be instance of Cacheable.');
        }
    }

    public function validateClassName(mixed $className): void
    {
        if (!is_string($className) || !class_exists($className)) {
            throw new InvalidArgumentException('Class name must be a valid class.');
        }
    }
}
