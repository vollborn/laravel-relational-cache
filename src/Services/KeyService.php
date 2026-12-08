<?php

declare(strict_types=1);

namespace Vollborn\LaravelRelationalCache\Services;

use Illuminate\Support\Facades\Config;

/**
 * @internal
 */
class KeyService
{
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

    private function prepareClassName(string $className): string
    {
        return strtolower(preg_replace('/[^a-zA-Z0-9]/', '-', $className));
    }
}
