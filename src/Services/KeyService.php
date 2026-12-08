<?php

declare(strict_types=1);

namespace Vollborn\LaravelRelationalCache\Services;

use Illuminate\Support\Facades\Config;
use ReflectionClass;
use ReflectionException;
use RuntimeException;

/**
 * @internal
 */
class KeyService
{
    /**
     * @param class-string $className
     */
    public function getKeyForClass(string $className, ?string $classKey = null): string
    {
        if ($classKey !== null) {
            $classKey = bin2hex($classKey);
        } else {
            $classKey = '.';
        }

        return '_' . $this->prepareClassName($className) . '-' . $classKey . '_';
    }

    /**
     * @param string[] $keyParts
     */
    public function constructKey(string $cacheName, array $keyParts): string
    {
        app(ValidationService::class)->validateCacheName($cacheName);
        sort($keyParts);

        return $this->getPrefix() . $cacheName . ':' . implode('', $keyParts);
    }

    /**
     * @param string[] $keyParts
     */
    public function constructPattern(array $keyParts, ?string $cacheName = null): string
    {
        $pattern = $this->getPrefix();

        if ($cacheName !== null) {
            app(ValidationService::class)->validateCacheName($cacheName);

            $pattern .= $cacheName . ':';
        }

        sort($keyParts);
        $pattern .= '*' . implode('*', $keyParts) . '*';

        return $pattern;
    }

    private function getPrefix(): string
    {
        return Config::string('relational-cache.cache_prefix', 'rc:');
    }

    /**
     * @param class-string $className
     */
    private function prepareClassName(string $className): string
    {
        try {
            $unaliased = new ReflectionClass($className)->getName();
        } catch (ReflectionException $reflectionException) {
            // class should always exist, since it is validated before
            throw new RuntimeException('Class does not exist: ' . $className, previous: $reflectionException);
        }

        $loweredUnaliased = strtolower($unaliased);
        $encoded = '';

        foreach (str_split($loweredUnaliased) as $char) {
            if ($char === '\\') {
                $encoded .= '.';

                continue;
            }

            $isSpecialChar = !preg_match('/[a-zA-Z0-9]/', $char);

            if ($isSpecialChar) {
                $encoded .= '~' . bin2hex($char);

                continue;
            }

            $encoded .= $char;
        }

        return $encoded;
    }
}
