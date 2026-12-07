<?php

declare(strict_types=1);

namespace Vollborn\LaravelRelationalCache\Services;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use Vollborn\LaravelRelationalCache\Contracts\Cacheable;

/**
 * @internal
 */
class KeyService
{
    private const string DELIMITER = '_';

    /**
     * @param Cacheable[] $cacheables
     * @param string[] $classNames
     * @return string[]
     */
    public function mapKeys(array $cacheables, array $classNames): array
    {
        $cacheableKeys = array_map($this->getKeyForCacheable(...), $cacheables);
        $classNameKeys = array_map($this->getKeyForClass(...), $classNames);

        sort($cacheableKeys);
        sort($classNameKeys);

        return [
            ...$cacheableKeys,
            ...$classNameKeys,
        ];
    }

    /**
     * @param string[] $keyParts
     */
    public function constructKey(array $keyParts): string
    {
        return $this->getPrefix() . implode('', $keyParts);
    }

    /**
     * @param string[] $keyParts
     */
    public function constructPattern(array $keyParts): string
    {
        return $this->getPrefix()
            . '*'
            . implode('*', $keyParts)
            . '*';
    }

    private function getPrefix(): string
    {
        return Config::string('relational-cache.cache_prefix', 'rc');
    }

    private function getKeyForCacheable(Cacheable $cacheable): string
    {
        /** @var string|numeric $cacheableKey */
        $cacheableKey = $cacheable->getKey();

        return $this->convertClassToCacheKey($cacheable::class, (string) $cacheableKey);
    }

    private function getKeyForClass(string $className): string
    {
        return $this->convertClassToCacheKey($className);
    }

    private function convertClassToCacheKey(string $className, string $modelKey = '.'): string
    {
        return self::DELIMITER . Str::slug($className) . ':' . $modelKey . self::DELIMITER;
    }
}
