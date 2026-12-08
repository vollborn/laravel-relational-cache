<?php

declare(strict_types=1);

namespace Vollborn\LaravelRelationalCache\Services;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;

/**
 * @internal
 */
class KeyService
{
    public function getKeyForClass(string $className, ?string $classKey = null): string
    {
        if (!empty($classKey)) {
            $classKey = bin2hex($classKey);
        } else {
            $classKey = '.';
        }

        return '_' . Str::slug($className) . '-' . $classKey . '_';
    }

    /**
     * @param string[] $keyParts
     */
    public function constructKey(string $cacheName, array $keyParts): string
    {
        return $this->getPrefix() . Str::slug($cacheName) . ':' . implode('', $keyParts);
    }

    /**
     * @param string[] $keyParts
     */
    public function constructPattern(array $keyParts, ?string $cacheName = null): string
    {
        $pattern = $this->getPrefix();

        if ($cacheName) {
            $pattern .= Str::slug($cacheName) . ':';
        }

        $pattern .= '*' . implode('*', $keyParts) . '*';

        return $pattern;
    }

    private function getPrefix(): string
    {
        return Config::string('relational-cache.cache_prefix', 'rc:');
    }
}
