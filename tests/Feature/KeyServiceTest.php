<?php

/**
 * DISCLAIMER: AI GENERATED
 */

declare(strict_types=1);

use Vollborn\LaravelRelationalCache\Facades\RelationalCache;
use Vollborn\LaravelRelationalCache\Services\KeyService;

final class KeyServiceSpecial_Class {}

it('sorts key parts before constructing cache keys', function (): void {
    $keyService = app(KeyService::class);

    expect($keyService->constructKey('ordered', ['z', 'a']))->toBe('rc:ordered:az')
        ->and($keyService->constructKey('ordered', ['z', 'a']))
        ->toBe($keyService->constructKey('ordered', ['a', 'z']));
});

it('normalizes aliases and case and escapes class and class-key characters', function (): void {
    $keyService = app(KeyService::class);
    $alias = 'KeyServiceSpecialClassAlias';

    class_alias(KeyServiceSpecial_Class::class, $alias);

    if (!class_exists($alias)) {
        throw new RuntimeException('Failed to register class alias.');
    }

    expect($keyService->getKeyForClass(KeyServiceSpecial_Class::class, 'a*?[]\\'))
        ->toBe('_keyservicespecial~5fclass-612a3f5b5d5c_')
        // @phpstan-ignore argument.type (PHPStan cannot infer the type of this dynamically registered alias)
        ->and($keyService->getKeyForClass($alias))
        ->toBe($keyService->getKeyForClass(KeyServiceSpecial_Class::class))
        ->and($keyService->getKeyForClass(strtolower(KeyServiceSpecial_Class::class)))
        ->toBe($keyService->getKeyForClass(KeyServiceSpecial_Class::class));
});

it('validates cache names for definitions and name-based flushes', function (): void {
    expect(fn () => RelationalCache::define(''))->toThrow(InvalidArgumentException::class, 'Cache name must not be empty.')
        ->and(fn () => RelationalCache::define('cache_name'))->toThrow(InvalidArgumentException::class, 'Cache name must be alphanumeric or dash.')
        ->and(fn () => RelationalCache::define('cache.name'))->toThrow(InvalidArgumentException::class, 'Cache name must be alphanumeric or dash.')
        ->and(fn () => RelationalCache::prepareFlush()->name('cache_name'))->toThrow(InvalidArgumentException::class, 'Cache name must be alphanumeric or dash.');
});
